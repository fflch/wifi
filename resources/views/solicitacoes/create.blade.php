@extends('layouts.portal')

@section('title', 'Solicitar Acesso')

@section('content')
<h1>Acesso à Rede Wi-Fi Visitante</h1>
<p class="muted">Preencha os dados abaixo para solicitar acesso à rede sem fio para visitantes da FFLCH-USP.</p>
<p class="muted small">
    <strong>Tem vínculo com a USP</strong> (aluno, docente, funcionário, estagiário, pós-doc)? Não preencha:
    conecte-se à rede <strong>eduroam</strong> com seu e-mail USP.
</p>

@if($anterior)
    <div class="alert alert-info">
        @if($anterior->status == 'bloqueado')
            O acesso deste dispositivo foi <strong>encerrado</strong>{{ $anterior->mensagem() ? ' ('.$anterior->mensagem().')' : '' }}.
        @elseif($anterior->rejeitadaAutomaticamente())
            Sua solicitação anterior foi encerrada porque <strong>ninguém a avaliou em 1 hora</strong>.
        @else
            Sua solicitação anterior foi <strong>rejeitada</strong>{{ $anterior->user ? ' por '.$anterior->user->name : '' }}{{ $anterior->mensagem() ? ' (motivo: '.$anterior->mensagem().')' : '' }}.
        @endif
        Você pode fazer um novo pedido abaixo, com outro motivo ou com um código de convite.
        @if($anterior->status == 'rejeitado' && ! $anterior->rejeitadaAutomaticamente())
            <br>Se discordar da rejeição, você também pode <a href="{{ $anterior->linkReavaliacao(absoluto: false) }}">pedir uma segunda avaliação</a>.
        @endif
    </div>
@endif

@if($errors->any())
    <div class="alert">
        <strong>Verifique os campos abaixo:</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="/solicitar" id="form">
    @csrf
    <input type="hidden" name="mac" value="{{ old('mac', $mac) }}">

    <div class="card">
        <div class="card-body">
            <h2><span class="step">01</span>Dados pessoais</h2>

            <div class="field">
                <label for="nome">NOME COMPLETO <span class="req">*</span></label>
                <input type="text" name="nome" id="nome" value="{{ old('nome', $visitante?->nome) }}" placeholder="Seu nome completo" required autofocus>
            </div>

            <div class="row">
                <div class="field">
                    <label for="email">E-MAIL <span class="req">*</span></label>
                    <input type="email" name="email" id="email" value="{{ old('email', $visitante?->email) }}" placeholder="seu@email.com" required>
                </div>
                <div class="field">
                    <label for="documento">CPF OU PASSAPORTE <span class="req">*</span></label>
                    <input type="text" name="documento" id="documento" value="{{ old('documento', $visitante?->documento) }}" placeholder="123.456.789-00 ou AB1234" required>
                    <span class="hint">Formato brasileiro ou passaporte estrangeiro</span>
                </div>
            </div>

            <div class="field">
                <label for="telefone">TELEFONE <span class="muted">(opcional)</span></label>
                <input type="text" name="telefone" id="telefone" value="{{ old('telefone', $visitante?->telefone) }}" placeholder="(11) 99999-9999">
            </div>
        </div>

        <div class="card-body">
            <h2><span class="step">02</span>Dados da solicitação</h2>

            <div class="field">
                <label for="motivo">MOTIVO DA VISITA / ATIVIDADE <span class="req">*</span></label>
                <textarea name="motivo" id="motivo" rows="3" placeholder="Descreva o motivo da sua visita ou atividade que realizará na FFLCH..." required>{{ old('motivo') }}</textarea>
                <span class="hint">Seja específico: com quem vai se encontrar, departamento, evento ou atividade. Sem aprovação em 1 hora, a solicitação é encerrada.</span>
            </div>

            <div class="field">
                <label for="codigo">CÓDIGO DE CONVITE <span class="muted">(opcional)</span></label>
                <input type="text" name="codigo" id="codigo" value="{{ old('codigo') }}" placeholder="Ex.: EVENTO2026"
                    maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false">
                <span class="hint">Recebeu um código de um docente ou funcionário da FFLCH? Informe aqui e o acesso é liberado na hora. Sem código, a solicitação vai para aprovação.</span>
            </div>
        </div>

        <div class="card-footer footer-flex">
            <small class="muted">
                Seus dados são processados de acordo com a LGPD e utilizados apenas para fins de controle de acesso à rede.
            </small>
            <button type="submit" class="btn" id="enviar">Enviar Solicitação</button>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
    // Máscara de CPF: só formata quando são exatamente 11 dígitos (passaporte fica livre)
    var documento = document.getElementById('documento');
    documento.addEventListener('input', function () {
        var digitos = documento.value.replace(/\D/g, '');
        if (/^[\d.\-]+$/.test(documento.value) && digitos.length == 11) {
            documento.value = digitos.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        }
    });

    // Máscara de telefone: (11) 99999-9999
    var telefone = document.getElementById('telefone');
    telefone.addEventListener('input', function () {
        var v = telefone.value.replace(/\D/g, '').substring(0, 11);
        if (v.length > 7) v = '(' + v.substring(0, 2) + ') ' + v.substring(2, 7) + '-' + v.substring(7);
        else if (v.length > 2) v = '(' + v.substring(0, 2) + ') ' + v.substring(2);
        else if (v.length > 0) v = '(' + v;
        telefone.value = v;
    });

    // Evita clique duplo no envio
    document.getElementById('form').addEventListener('submit', function () {
        var botao = document.getElementById('enviar');
        botao.disabled = true;
        botao.textContent = 'Processando...';
    });
</script>
@endsection
