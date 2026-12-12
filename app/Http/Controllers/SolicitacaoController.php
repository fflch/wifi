<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitacaoRequest;
use App\Mail\SegundaAvaliacaoMail;
use App\Models\Convite;
use App\Models\Solicitacao;
use App\Models\Visitante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Telas do visitante (captive portal). Não exige login.
 */
class SolicitacaoController extends Controller
{
    /**
     * A controladora Wi-Fi redireciona o visitante para cá com
     * ?client_mac=...&nbiIP=...&ssid=...
     * (a Ruckus manda "nbiIP"; o nome é aceito sem diferenciar maiúsculas)
     */
    public function create(Request $request)
    {
        if (! filter_var($request->client_mac, FILTER_VALIDATE_MAC)) {
            abort(403, 'Acesso negado. Parâmetros obrigatórios ausentes ou inválidos.');
        }
        if ($request->ssid != config('wifi.ssid')) {
            abort(403, 'SSID inválido.');
        }
        // Nome do parâmetro sem diferenciar maiúsculas (nbiIP, NbiIP, nbiip...)
        $nbiIp = collect($request->query())
            ->first(fn ($valor, $chave) => strcasecmp($chave, 'nbiIP') === 0);
        if ($nbiIp != config('wifi.nbi_ip')) {
            abort(403, 'IP da controladora inválido.');
        }

        $mac = Visitante::normalizaMac($request->client_mac);
        $visitante = Visitante::where('mac', $mac)->first();

        $anterior = $visitante?->ultimaSolicitacao();

        // Pendente ou aprovada: vai direto para a tela de status
        if ($anterior && ! $anterior->encerrada()) {
            return redirect("/solicitar/{$anterior->id}");
        }

        // Rejeitada ou bloqueada (prazo, código excluído...): pode pedir de novo, com outro motivo,
        // outro código de convite ou sem código. Rejeitada por alguém: também pode pedir segunda avaliação
        return view('solicitacoes.create', [
            'mac' => $mac,
            'visitante' => $visitante,
            'anterior' => $anterior,
        ]);
    }

    public function store(SolicitacaoRequest $request)
    {
        $visitante = Visitante::firstOrNew(['mac' => $request->mac]);

        // Já tem solicitação pendente ou aprovada: não cria outra, mostra a existente
        $existente = $visitante->exists ? $visitante->ultimaSolicitacao() : null;
        if ($existente && ! $existente->encerrada()) {
            return redirect("/solicitar/{$existente->id}");
        }

        // Código informado tem que ser válido (existe, não excluído, dentro da validade)
        $convite = null;
        if ($request->filled('codigo')) {
            $convite = Convite::valido($request->codigo);
            if (! $convite) {
                return back()->withInput()->withErrors(['codigo' => 'Código de convite inválido ou expirado. Confira o código ou deixe o campo em branco para pedir a aprovação de um docente ou funcionário.']);
            }
        }

        $visitante->nome = $request->nome;
        $visitante->email = $request->email;
        $visitante->documento = $request->documento;
        $visitante->telefone = $request->telefone;
        $visitante->save();

        $solicitacao = new Solicitacao;
        $solicitacao->visitante_id = $visitante->id;
        $solicitacao->motivo = $request->motivo;

        // Com código válido não passa por autorização: já entra aprovada em nome de quem criou o código,
        // até a validade do código
        if ($convite) {
            $solicitacao->convite_id = $convite->id;
            $solicitacao->user_id = $convite->user_id;
            $solicitacao->expira_em = $convite->valido_ate;
            $solicitacao->save();
            $solicitacao->setStatus('aprovado', Solicitacao::APROVADA_POR_CONVITE.$convite->codigo);

            return redirect("/solicitar/{$solicitacao->id}");
        }

        $solicitacao->save();
        $solicitacao->setStatus('pendente');

        return redirect("/solicitar/{$solicitacao->id}");
    }

    /**
     * Página de acompanhamento. O ULID no endereço funciona como protocolo.
     */
    public function show(Solicitacao $solicitacao)
    {
        return view('solicitacoes.show', [
            'solicitacao' => $solicitacao,
        ]);
    }

    /**
     * Formulário de segunda avaliação. Só abre pelo link assinado enviado no e-mail de rejeição
     * (middleware 'signed'). O link vale para uma única rejeição: o parâmetro "rejeicao"
     * precisa ser o status atual; depois de usado (ou de outra decisão) deixa de valer.
     */
    public function reavaliacao(Request $request, Solicitacao $solicitacao)
    {
        return view('solicitacoes.reavaliacao', [
            'solicitacao' => $solicitacao,
            'valido' => $this->linkValido($request, $solicitacao),
        ]);
    }

    public function pedirReavaliacao(Request $request, Solicitacao $solicitacao)
    {
        if (! $this->linkValido($request, $solicitacao)) {
            return redirect("/solicitar/{$solicitacao->id}");
        }

        // Ninguém avaliou em 1 hora: o visitante reabre com um motivo mais específico
        // e a solicitação volta para a fila por mais 1 hora
        if ($solicitacao->rejeitadaAutomaticamente()) {
            $request->validate([
                'motivo' => 'required|min:10|max:500',
            ], [
                'motivo.required' => 'Descreva o motivo da sua visita.',
                'motivo.min' => 'O motivo deve ter pelo menos 10 caracteres.',
            ]);

            $solicitacao->motivo = $request->motivo;
            $solicitacao->save();
            $solicitacao->setStatus('pendente', Solicitacao::REABERTA_NOVO_MOTIVO);

            return redirect("/solicitar/{$solicitacao->id}");
        }

        $request->validate([
            'justificativa' => 'required|min:10|max:1000',
        ], [
            'justificativa.required' => 'Explique por que você pede uma segunda avaliação.',
            'justificativa.min' => 'A justificativa deve ter pelo menos 10 caracteres.',
        ]);

        // Quem rejeitou continua em user_id e recebe o pedido por e-mail
        $solicitacao->setStatus('pendente', $request->justificativa);

        if ($solicitacao->user?->email) {
            Mail::to($solicitacao->user->email)->queue(new SegundaAvaliacaoMail($solicitacao, $request->justificativa));
        }

        return redirect("/solicitar/{$solicitacao->id}");
    }

    private function linkValido(Request $request, Solicitacao $solicitacao)
    {
        // Só a solicitação mais recente: se o visitante já fez um novo pedido, o link antigo não vale
        return $solicitacao->status == 'rejeitado'
            && $solicitacao->latestStatus()->id == $request->query('rejeicao')
            && $solicitacao->visitante->ultimaSolicitacao()->is($solicitacao);
    }
}
