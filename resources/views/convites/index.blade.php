@extends('laravel-usp-theme::master')

@section('title', 'Códigos de Convite')

@section('content')
<h3>Códigos de Convite</h3>
<p class="text-muted">
    Quem informar um destes códigos no portal Wi-Fi tem o acesso liberado na hora, em seu nome, sem passar pela lista de aprovações.
    Quando a validade passar ou o código for excluído, todos que entraram por ele são bloqueados.
</p>

@include('aprovacoes._erros')

<div class="card mb-4" style="max-width: 700px;">
    <div class="card-header"><strong>Novo código</strong></div>
    <div class="card-body">
        <form method="POST" action="/convites">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="codigo">Código</label>
                    <input type="text" name="codigo" id="codigo" value="{{ old('codigo') }}" class="form-control text-uppercase"
                        required minlength="6" maxlength="32" pattern="[A-Za-z0-9]{6,32}" autocomplete="off" placeholder="Ex.: SEMINARIO2026">
                    <small class="form-text text-muted">Letras e números, mínimo de 6 caracteres. Maiúsculas e minúsculas não fazem diferença.</small>
                </div>
                <div class="form-group col-md-6">
                    <label for="descricao">Descrição <span class="text-muted">(opcional)</span></label>
                    <input type="text" name="descricao" id="descricao" value="{{ old('descricao') }}" class="form-control" maxlength="255" placeholder="Ex.: Seminário de Linguística">
                </div>
            </div>
            <div class="form-row align-items-end">
                <div class="form-group col-md-6">
                    <label for="validade">Válido até</label>
                    <input type="date" name="validade" id="validade" value="{{ old('validade') }}" class="form-control" min="{{ now()->format('Y-m-d') }}">
                    <small class="form-text text-muted">Vale até o fim do dia escolhido.</small>
                </div>
                <div class="form-group col-md-6">
                    <div class="form-check">
                        <input type="checkbox" name="indeterminada" value="1" id="indeterminada" class="form-check-input" @checked(old('indeterminada'))>
                        <label class="form-check-label" for="indeterminada">Validade indeterminada</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Criar código</button>
        </form>
    </div>
</div>

<table class="table table-hover">
    <thead class="thead-light">
        <tr>
            <th>Código</th>
            <th>Descrição</th>
            <th>Validade</th>
            <th>Pessoas</th>
            <th>Criado em</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        @forelse($convites as $convite)
            <tr>
                <td><code class="h5">{{ $convite->codigo }}</code></td>
                <td>{{ $convite->descricao }}</td>
                <td>
                    @if(! $convite->valido_ate)
                        <span class="badge badge-success">indeterminada</span>
                    @elseif($convite->expirado())
                        <span class="badge badge-secondary">expirou em {{ $convite->valido_ate->format('d/m/Y') }}</span>
                    @else
                        <span class="badge badge-success">até {{ $convite->valido_ate->format('d/m/Y') }}</span>
                    @endif
                </td>
                <td>{{ $convite->ativos_count }} com acesso / {{ $convite->solicitacoes_count }} no total</td>
                <td>{{ $convite->created_at->format('d/m/Y H:i') }}</td>
                <td class="text-nowrap">
                    <a href="/convites/{{ $convite->id }}" class="btn btn-outline-primary btn-sm">Ver pessoas</a>
                    @include('convites._excluir')
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Você ainda não criou nenhum código.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $convites->links() }}
@endsection

@section('javascripts_bottom')
<script>
    // Validade indeterminada desabilita a data
    (function () {
        var check = document.getElementById('indeterminada');
        var data = document.getElementById('validade');
        function atualiza() { data.disabled = check.checked; if (check.checked) data.value = ''; }
        check.addEventListener('change', atualiza);
        atualiza();
    })();
</script>
@endsection
