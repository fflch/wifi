<?php

namespace App\Http\Controllers;

use App\Models\Solicitacao;
use App\Models\Visitante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin libera um MAC direto, sem o visitante passar pelo formulário do portal
 * (impressoras, equipamentos, convidados sem acesso ao captive portal...).
 *
 * Cria uma solicitação já aprovada: o evento de status coloca o MAC na radcheck,
 * e o comando de sincronização da radcheck mantém o MAC (ele refaz a tabela
 * a partir das solicitações aprovadas).
 */
class MacController extends Controller
{
    public function create()
    {
        Gate::authorize('admin');

        return view('macs.create');
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        $request->validate([
            'mac' => 'required|mac_address',
            'nome' => 'required|max:255',
            'motivo' => 'nullable|max:500',
        ], [
            'mac.required' => 'Informe o endereço MAC.',
            'mac.mac_address' => 'Endereço MAC inválido. Use o formato AA:BB:CC:DD:EE:FF.',
            'nome.required' => 'Informe uma identificação (pessoa ou equipamento).',
        ]);

        $mac = Visitante::normalizaMac($request->mac);
        $visitante = Visitante::firstOrNew(['mac' => $mac]);

        if ($visitante->exists && $visitante->solicitacoes()->currentStatus('aprovado')->exists()) {
            return back()->withInput()->with('alert-info', "O MAC {$mac} já está liberado.");
        }

        // Sem cadastro do visitante: os e-mails de decisão (ex.: revogação) vão para o admin
        if (! $visitante->exists) {
            $visitante->nome = $request->nome;
            $visitante->email = auth()->user()->email ?? '';
            $visitante->documento = '-';
            $visitante->save();
        }

        $solicitacao = new Solicitacao;
        $solicitacao->visitante_id = $visitante->id;
        $solicitacao->motivo = $request->motivo ?: 'MAC inserido diretamente pelo administrador.';
        $solicitacao->user_id = auth()->user()->id;
        $solicitacao->save();
        $solicitacao->setStatus('aprovado', 'Inserido diretamente pelo administrador');

        return redirect("/aprovacoes/{$solicitacao->id}")
            ->with('alert-success', "MAC {$mac} liberado na rede Wi-Fi.");
    }
}
