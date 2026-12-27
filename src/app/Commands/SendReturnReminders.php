<?php

namespace App\Commands;

use App\Libraries\ReminderEngine;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SendReturnReminders extends BaseCommand
{
    protected $group       = 'Maszkot';
    protected $name        = 'maszkot:reminders';
    protected $description = 'Dispara automaticamente lembretes de retorno (serviços recorrentes e vacinas vencendo) para todos os estabelecimentos ativos.';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $tenants = $db->table('tenants')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getResult();

        $totalSent = 0;
        foreach ($tenants as $tenant) {
            $due = ReminderEngine::getDueForTenant((int) $tenant->id);
            foreach ($due as $item) {
                ReminderEngine::dispatchReminder($tenant, $item);
                $totalSent++;
            }
            if (count($due) > 0) {
                CLI::write("[{$tenant->company_name}] " . count($due) . " lembrete(s) disparado(s).", 'green');
            }
        }

        CLI::write("Concluído! Total de lembretes enviados: {$totalSent}", 'cyan');
    }
}
