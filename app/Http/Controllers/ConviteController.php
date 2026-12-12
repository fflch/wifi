<?php

namespace App\Http\Controllers;

use App\Models\Convite;
use App\Models\Solicitacao;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Códigos de convite do autorizador (servidor ou docente).
 * O visitante que informa um código válido no portal já entra aprovado em nome de quem criou o código.
 * Validade vencida ou código excluído: todos que entraram por ele são bloqueados.
 */
class ConviteController extends Controller
{
    public function index()
    {
        Gate::authorize('autorizador');

        return view('convites.index', [
            'convites' => Convite::where('user_id', auth()->user()->id)
                ->withCount([
                    'solicitacoes',
                    'solicitacoes as ativos_count' => fn ($q) => $q->currentStatus('aprovado'),
                ])
                ->latest()->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('autorizador');

        $request->merge(['codigo' => Convite::normalizaCodigo($request->codigo)]);

        $request->validate([
            'codigo' => 'required|alpha_num:ascii|min:6|max:32|unique:convites,codigo',
            'descricao' => 'nullable|max:255',
            'validade' => 'required_unless:indeterminada,1|nullable|date|after_or_equal:today',
        ], [
            'codigo.required' => 'Informe o código.',
            'codigo.alpha_num' => 'O código deve ter só letras (sem acento) e números.',
            'codigo.min' => 'O código deve ter pelo menos 6 caracteres.',
            'codigo.max' => 'O código deve ter no máximo 32 caracteres.',
            'codigo.unique' => 'Este código já existe (ou já foi usado). Escolha outro.',
            'validade.required_unless' => 'Informe a data de validade ou marque validade indeterminada.',
            'validade.after_or_equal' => 'A validade não pode ser no passado.',
        ]);

        $convite = new Convite;
        $convite->user_id = auth()->user()->id;
        $convite->codigo = $request->codigo;
        $convite->descricao = $request->descricao;
        $convite->valido_ate = $request->indeterminada ? null : Carbon::parse($request->validade)->endOfDay();
        $convite->save();

        return redirect("/convites/{$convite->id}")->with('alert-success', "Código {$convite->codigo} criado.");
    }

    /**
     * Pessoas que entraram com o código. O dono pode recusar (rejeitar) qualquer uma.
     */
    public function show(Request $request, $id)
    {
        $convite = Convite::withTrashed()->findOrFail($id);
        $this->autorizaDono($convite);

        $query = $convite->solicitacoes()->with('visitante', 'statuses', 'user');
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('visitante', fn ($q) => $q->where('nome', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('documento', 'like', "%{$search}%")
                ->orWhere('mac', 'like', "%{$search}%"));
        }

        return view('convites.show', [
            'convite' => $convite,
            'solicitacoes' => $query->latest()->paginate(30)->withQueryString(),
        ]);
    }

    /**
     * Exclui o código: ninguém mais entra com ele e todos que entraram são bloqueados
     */
    public function destroy(Convite $convite)
    {
        $this->autorizaDono($convite);

        $convite->bloquearConvidados(Solicitacao::BLOQUEIO_CONVITE_EXCLUIDO.' por '.auth()->user()->name);
        $convite->delete();

        return redirect('/convites')->with('alert-info', "Código {$convite->codigo} excluído. Quem entrou por ele foi bloqueado.");
    }

    private function autorizaDono(Convite $convite)
    {
        if ($convite->user_id != auth()->user()?->id && Gate::denies('admin')) {
            abort(403);
        }
    }
}
