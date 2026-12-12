@extends('layouts.portal')

@section('title', 'Status da Solicitação')

@section('content')
<div class="card center">
    <div class="card-body">

        @if($solicitacao->status == 'aprovado')
            <div class="icon bg-success">&#10003;</div>
            <h1 class="text-success">Acesso Liberado!</h1>
            <p class="muted">Seu acesso à rede Wi-Fi de visitantes da FFLCH-USP foi autorizado.</p>
            @if($solicitacao->convite_id && $solicitacao->user)
                <p class="muted">Liberado pelo código de convite de <strong>{{ $solicitacao->user->name }}</strong>.</p>
            @elseif($solicitacao->user)
                <p class="muted">Aprovado por <strong>{{ $solicitacao->user->name }}</strong>.</p>
            @endif
            @if($solicitacao->expira_em)
                <div class="info"><small>Acesso válido até</small><strong>{{ $solicitacao->expira_em->format('d/m/Y H:i') }}</strong></div>
            @endif
            @if($solicitacao->mensagem() && ! $solicitacao->convite_id)
                <div class="info"><small>Mensagem</small>{{ $solicitacao->mensagem() }}</div>
            @endif

            <div class="alert alert-info">
                <strong>Desligue e ligue o Wi-Fi</strong> do seu dispositivo para conectar na internet.
            </div>

        @elseif($solicitacao->status == 'bloqueado')
            <div class="icon bg-danger">&#10005;</div>
            <h1 class="text-danger">Acesso Encerrado</h1>
            @if($solicitacao->mensagem())
                <div class="info"><small>Motivo</small>{{ $solicitacao->mensagem() }}</div>
            @endif
            <p class="muted small">
                Para pedir acesso de novo (com outro motivo ou outro código de convite),
                conecte-se à rede Wi-Fi de visitantes e abra o navegador.
            </p>

        @elseif($solicitacao->status == 'rejeitado')
            <div class="icon bg-danger">&#10005;</div>
            <h1 class="text-danger">Solicitação Rejeitada</h1>
            @if($solicitacao->user)
                <p class="muted">Rejeitada por <strong>{{ $solicitacao->user->name }}</strong>.</p>
            @endif
            @if($solicitacao->rejeitadaAutomaticamente())
                <p class="muted">Nenhum docente ou funcionário da FFLCH aprovou sua solicitação em 1 hora.</p>
                <p class="muted small">
                    Para reabrir a solicitação descrevendo de forma mais específica o motivo da visita, use o link
                    enviado para o seu e-mail ou conecte-se à rede Wi-Fi de visitantes e abra o navegador.
                    Ela volta para avaliação por mais 1 hora.
                </p>
            @else
                @if($solicitacao->mensagem())
                    <div class="info"><small>Motivo</small>{{ $solicitacao->mensagem() }}</div>
                @endif
                <p class="muted small">
                    Se discordar, peça uma segunda avaliação pelo link enviado para o seu e-mail.
                    Você também pode fazer um novo pedido (com outro motivo ou com um código de convite)
                    conectando-se à rede Wi-Fi de visitantes e abrindo o navegador.
                </p>
            @endif

        @else
            <div class="icon bg-warning">&#8987;</div>

            @if(($rejeicao = $solicitacao->ultimaRejeicao()) && $rejeicao['automatica'])
                <h1>Solicitação em Análise</h1>
                <p class="muted">Sua solicitação foi reaberta com o novo motivo e voltou para avaliação por mais 1 hora.</p>
            @elseif($rejeicao)
                <h1>Solicitação em Análise</h1>
                <div class="alert alert-info">
                    Sua solicitação foi rejeitada por <strong>{{ $rejeicao['quem'] }}</strong>
                    (motivo: <i>{{ $rejeicao['motivo'] }}</i>) e voltou para análise.
                </div>
            @else
                <h1>Solicitação em Análise</h1>
                <p class="muted">Recebemos sua solicitação de acesso à rede Wi-Fi de visitantes da FFLCH-USP e ela está em análise.</p>
            @endif

            <p class="muted">
                <strong>Qualquer professor ou funcionário da FFLCH</strong> pode aprovar seu acesso.
                Procure a pessoa responsável pela sua visita:
            </p>
            <ul class="lista">
                <li><strong>Professor visitante:</strong> procure o professor da FFLCH com quem está trabalhando.</li>
                <li><strong>Participante de evento:</strong> procure o organizador do evento.</li>
                <li><strong>Funcionário terceirizado (limpeza/vigilância):</strong> procure o encarregado responsável.</li>
            </ul>
        @endif

        <div class="info">
            <small>Dispositivo (MAC)</small>
            <strong>{{ $solicitacao->visitante->mac }}</strong>
        </div>

        @if($solicitacao->status == 'pendente')
            <div>
                <a href="/solicitar/{{ $solicitacao->id }}" class="btn btn-outline">&#8635; Atualizar</a>
            </div>
        @endif
    </div>
</div>
@endsection

