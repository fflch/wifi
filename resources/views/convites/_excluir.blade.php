@unless($convite->trashed())
    <form method="POST" action="/convites/{{ $convite->id }}" class="d-inline">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger btn-sm"
            onclick="return confirm('Excluir o código {{ $convite->codigo }}? Todas as pessoas que entraram por ele perderão o acesso.');">Excluir</button>
    </form>
@endunless
