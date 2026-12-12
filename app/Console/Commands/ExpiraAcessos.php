<?php

namespace App\Console\Commands;

use App\Models\Solicitacao;
use Illuminate\Console\Command;

/**
 * Bloqueia os acessos aprovados com prazo vencido (expira_em): aprovação com data limite
 * ou código de convite com validade. O MAC sai da radcheck (evento de status).
 * O visitante pode fazer um novo pedido pelo portal.
 * Agendado a cada minuto em routes/console.php.
 */
class ExpiraAcessos extends Command
{
    protected $signature = 'app:expira-acessos';

    protected $description = 'Bloqueia os acessos aprovados cujo prazo venceu';

    public function handle()
    {
        // Comandos não são auditados por padrão (audit.console); aqui queremos o registro no histórico
        config(['audit.console' => true]);

        $total = 0;

        $vencidas = Solicitacao::currentStatus('aprovado')
            ->whereNotNull('expira_em')
            ->where('expira_em', '<=', now())
            ->with('visitante')
            ->get();

        foreach ($vencidas as $solicitacao) {
            $solicitacao->setStatus('bloqueado', Solicitacao::BLOQUEIO_PRAZO);
            $total++;
        }

        $this->info("{$total} acesso(s) bloqueado(s) por prazo vencido.");
    }
}
