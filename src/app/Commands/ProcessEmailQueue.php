<?php

namespace App\Commands;

use App\Libraries\EmailQueueService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ProcessEmailQueue extends BaseCommand
{
    protected $group       = 'Maszkot';
    protected $name        = 'maszkot:emails';
    protected $description = 'Processa a fila de e-mails pendentes (email_queue) — projetado para rodar via cron de 1 em 1 minuto.';

    public function run(array $params)
    {
        $limit = isset($params[0]) && ctype_digit((string) $params[0]) ? max(1, min(200, (int) $params[0])) : 30;
        $stats = EmailQueueService::processPending($limit);

        if ($stats['processed'] === 0) {
            CLI::write('Fila vazia (nenhum e-mail pendente no momento).', 'light_gray');
            return;
        }

        CLI::write(
            "Processados: {$stats['processed']} | Enviados: {$stats['sent']} | Falhas/Retry: {$stats['failed']}",
            $stats['failed'] > 0 ? 'yellow' : 'green'
        );
    }
}
