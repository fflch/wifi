@extends('laravel-usp-theme::master')

@section('title', 'Inserir MAC')

@section('content')
<h3>Inserir MAC</h3>
<p class="text-muted">
    Libera um dispositivo direto na rede Wi-Fi, sem o cadastro pelo portal.
    O MAC já entra aprovado no FreeRADIUS. Visível só para administradores.
</p>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $erro)
                <li>{{ $erro }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="/macs" style="max-width: 600px">
    @csrf
    <div class="form-group">
        <label for="mac">Endereço MAC</label>
        <input type="text" name="mac" id="mac" value="{{ old('mac') }}" class="form-control" placeholder="AA:BB:CC:DD:EE:FF" required>
        <small class="form-text text-muted">Aceita AA:BB:CC:DD:EE:FF, AA-BB-CC-DD-EE-FF ou AABB.CCDD.EEFF.</small>
    </div>
    <div class="form-group">
        <label for="nome">Identificação</label>
        <input type="text" name="nome" id="nome" value="{{ old('nome') }}" class="form-control" placeholder="Nome da pessoa ou do equipamento" required maxlength="255">
    </div>
    <div class="form-group">
        <label for="motivo">Observação <span class="text-muted">(opcional)</span></label>
        <textarea name="motivo" id="motivo" class="form-control" rows="3" maxlength="500">{{ old('motivo') }}</textarea>
    </div>
    <button type="submit" class="btn btn-primary" onclick="return confirm('Liberar este MAC na rede Wi-Fi?');">Liberar MAC</button>
</form>
@endsection
