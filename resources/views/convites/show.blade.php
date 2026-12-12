@extends('laravel-usp-theme::master')

@section('title', 'Código de Convite')

@section('content')
<h3>
    Código <code>{{ $convite->codigo }}</code>
    @if($convite->trashed())
        <span class="badge badge-secondary">excluído</span>
    @elseif($convite->expirado())
        <span class="badge badge-secondary">expirado</span>
    @else
        <span class="badge badge-success">ativo</span>
    @endif
</h3>

<p>
    @if($convite->descricao) {{ $convite->descricao }} <br> @endif
    Criado por {{ $convite->user?->name }} em {{ $convite->created_at->format('d/m/Y H:i') }} <br>
    Validade: {{ $convite->valido_ate ? 'até '.$convite->valido_ate->format('d/m/Y H:i') : 'indeterminada' }}
    @if($convite->trashed()) <br> Excluído em {{ $convite->deleted_at->format('d/m/Y H:i') }} @endif
</p>

<p class="text-muted">
    Pessoas que entraram com este código. Para tirar o acesso de alguém, informe o motivo e clique em <b>Recusar</b>.
</p>

@include('aprovacoes._erros')
@include('aprovacoes._busca')

<table class="table table-hover">
    <thead class="thead-light">
        <tr>
            <th>Data</th>
            <th>Visitante</th>
            <th>MAC</th>
            <th>Documento</th>
            <th>Motivo</th>
            <th>Status</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        @forelse($solicitacoes as $solicitacao)
            <tr>
                <td>{{ $solicitacao->created_at->format('d/m/Y H:i') }}</td>
                <td>
                    <a href="/aprovacoes/{{ $solicitacao->id }}">{{ $solicitacao->visitante->nome }}</a><br>
                    <small class="text-muted">{{ $solicitacao->visitante->email }}</small>
                </td>
                <td><code>{{ $solicitacao->visitante->mac }}</code></td>
                <td>{{ $solicitacao->visitante->documento }}</td>
                <td>{{ Str::limit($solicitacao->motivo, 80) }}</td>
                <td>
                    <span class="badge badge-{{ $solicitacao->cor() }}">{{ $solicitacao->status }}</span>
                    @if($solicitacao->status != 'aprovado' && $solicitacao->mensagem())
                        <br><small class="text-muted">{{ Str::limit($solicitacao->mensagem(), 60) }}</small>
                    @endif
                </td>
                <td style="min-width: 260px;">
                    @can('rejeitar', $solicitacao)
                        @if($solicitacao->status == 'aprovado')
                            <form method="POST" action="/aprovacoes/{{ $solicitacao->id }}/rejeitar" class="form-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="solicitacao" value="{{ $solicitacao->id }}">
                                <input type="text" name="mensagem" class="form-control form-control-sm mr-1 mb-1" placeholder="Motivo" required minlength="5" maxlength="1000"
                                    value="{{ old('solicitacao') == $solicitacao->id ? old('mensagem') : '' }}">
                                <button type="submit" class="btn btn-outline-danger btn-sm mb-1"
                                    onclick="return confirm('Recusar {{ $solicitacao->visitante->nome }}? O acesso será cortado.');">Recusar</button>
                            </form>
                        @endif
                    @endcan
                    <a href="/aprovacoes/{{ $solicitacao->id }}" class="btn btn-link btn-sm p-0">Abrir</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Ninguém entrou com este código ainda.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $solicitacoes->links() }}

@include('convites._excluir')
<a href="/convites" class="ml-2">Voltar</a>
@endsection
