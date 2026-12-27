<?php

namespace App\Libraries;

/**
 * Automated Return Reminder Engine:
 * Detects pets whose recurring service (weekly=7d, biweekly=15d, monthly=30d)
 * is due or overdue (without a future appointment) AND vaccines expiring within 15 days.
 */
class ReminderEngine
{
    public const RECURRENCE_DAYS = [
        'weekly'   => 7,
        'biweekly' => 15,
        'monthly'  => 30,
    ];

    /**
     * Computes actionable return reminders for a tenant.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getDueForTenant(int $tenantId): array
    {
        $db = \Config\Database::connect();
        $today = date('Y-m-d');
        $in3Days = date('Y-m-d', strtotime('+3 days'));
        $in15Days = date('Y-m-d', strtotime('+15 days'));
        $recentSentCutoff = date('Y-m-d H:i:s', strtotime('-5 days'));

        $due = [];

        // 1. Recurring Services (from bill_items + completed appointments)
        $recurringServices = $db->table('services')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->whereIn('recurrence', array_keys(self::RECURRENCE_DAYS))
            ->get()
            ->getResult();

        if (count($recurringServices) > 0) {
            // Find last consumption per (pet_id, service_id) from bill_items
            $lastBillItems = $db->table('bill_items')
                ->select('bill_items.pet_id, bill_items.service_id, MAX(bill_items.consumed_at) as last_at, pets.name as pet_name, pets.client_id, clients.name as tutor_name, clients.email as tutor_email, clients.phone as tutor_phone, services.name as service_name, services.recurrence')
                ->join('bills', 'bills.id = bill_items.bill_id')
                ->join('services', 'services.id = bill_items.service_id')
                ->join('pets', 'pets.id = bill_items.pet_id')
                ->join('clients', 'clients.id = pets.client_id')
                ->where('bills.tenant_id', $tenantId)
                ->where('pets.deleted_at', null)
                ->where('clients.deleted_at', null)
                ->whereIn('services.recurrence', array_keys(self::RECURRENCE_DAYS))
                ->groupBy('bill_items.pet_id, bill_items.service_id, pets.name, pets.client_id, clients.name, clients.email, clients.phone, services.name, services.recurrence')
                ->get()
                ->getResult();

            // Also check completed appointments
            $lastAppts = $db->table('appointments')
                ->select('appointments.pet_id, appointments.service_id, MAX(appointments.start_at) as last_at, pets.name as pet_name, pets.client_id, clients.name as tutor_name, clients.email as tutor_email, clients.phone as tutor_phone, services.name as service_name, services.recurrence')
                ->join('services', 'services.id = appointments.service_id')
                ->join('pets', 'pets.id = appointments.pet_id')
                ->join('clients', 'clients.id = pets.client_id')
                ->where('appointments.tenant_id', $tenantId)
                ->where('appointments.status', 'completed')
                ->where('pets.deleted_at', null)
                ->where('clients.deleted_at', null)
                ->whereIn('services.recurrence', array_keys(self::RECURRENCE_DAYS))
                ->groupBy('appointments.pet_id, appointments.service_id, pets.name, pets.client_id, clients.name, clients.email, clients.phone, services.name, services.recurrence')
                ->get()
                ->getResult();

            $merged = [];
            foreach (array_merge($lastBillItems, $lastAppts) as $row) {
                $key = $row->pet_id . ':' . $row->service_id;
                if (!isset($merged[$key]) || strcmp((string) $row->last_at, (string) $merged[$key]->last_at) > 0) {
                    $merged[$key] = $row;
                }
            }

            foreach ($merged as $row) {
                $intervalDays = self::RECURRENCE_DAYS[$row->recurrence] ?? 15;
                $dueDate = date('Y-m-d', strtotime($row->last_at . ' +' . $intervalDays . ' days'));
                if ($dueDate > $in3Days) {
                    continue;
                }

                // Skip if pet already has an upcoming scheduled/in_progress appointment for this service
                $hasUpcoming = $db->table('appointments')
                    ->where('tenant_id', $tenantId)
                    ->where('pet_id', $row->pet_id)
                    ->where('service_id', $row->service_id)
                    ->whereIn('status', ['scheduled', 'in_progress'])
                    ->where('start_at >=', date('Y-m-d 00:00:00'))
                    ->countAllResults() > 0;
                if ($hasUpcoming) {
                    continue;
                }

                // Skip if reminder was already sent in the last 5 days
                $alreadySent = $db->table('return_reminders')
                    ->where('tenant_id', $tenantId)
                    ->where('pet_id', $row->pet_id)
                    ->where('service_id', $row->service_id)
                    ->where('reminder_type', 'service_recurrence')
                    ->where('sent_at >=', $recentSentCutoff)
                    ->countAllResults() > 0;
                if ($alreadySent) {
                    continue;
                }

                $daysSince = (int) floor((time() - strtotime($row->last_at)) / 86400);
                $due[] = [
                    'reminder_type'   => 'service_recurrence',
                    'tenant_id'       => $tenantId,
                    'client_id'       => (int) $row->client_id,
                    'pet_id'          => (int) $row->pet_id,
                    'service_id'      => (int) $row->service_id,
                    'pet_name'        => $row->pet_name,
                    'tutor_name'      => $row->tutor_name,
                    'tutor_email'     => $row->tutor_email,
                    'tutor_phone'     => $row->tutor_phone,
                    'reference_label' => $row->service_name . ' (a cada ' . $intervalDays . ' dias)',
                    'last_date'       => date('d/m/Y', strtotime($row->last_at)),
                    'due_date'        => $dueDate,
                    'days_since'      => $daysSince,
                    'is_overdue'      => $dueDate < $today,
                ];
            }
        }

        // 2. Expiring Vaccines (within next 15 days or expired within last 30 days) for linked pets
        $minExp = date('Y-m-d', strtotime('-30 days'));
        $vaccines = $db->table('vaccines')
            ->select('vaccines.id, vaccines.pet_id, vaccines.vaccine_name, vaccines.expiration_date, pets.name as pet_name, pets.client_id, clients.name as tutor_name, clients.email as tutor_email, clients.phone as tutor_phone')
            ->join('pets', 'pets.id = vaccines.pet_id')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->where('clients.deleted_at', null)
            ->where('vaccines.expiration_date >=', $minExp)
            ->where('vaccines.expiration_date <=', $in15Days)
            ->orderBy('vaccines.expiration_date', 'ASC')
            ->get()
            ->getResult();

        foreach ($vaccines as $v) {
            $label = 'Vacina ' . $v->vaccine_name;
            $alreadySent = $db->table('return_reminders')
                ->where('tenant_id', $tenantId)
                ->where('pet_id', $v->pet_id)
                ->where('reminder_type', 'vaccine_expiring')
                ->where('reference_label', $label)
                ->where('sent_at >=', $recentSentCutoff)
                ->countAllResults() > 0;
            if ($alreadySent) {
                continue;
            }

            $due[] = [
                'reminder_type'   => 'vaccine_expiring',
                'tenant_id'       => $tenantId,
                'client_id'       => (int) $v->client_id,
                'pet_id'          => (int) $v->pet_id,
                'service_id'      => null,
                'pet_name'        => $v->pet_name,
                'tutor_name'      => $v->tutor_name,
                'tutor_email'     => $v->tutor_email,
                'tutor_phone'     => $v->tutor_phone,
                'reference_label' => $label,
                'last_date'       => '-',
                'due_date'        => $v->expiration_date,
                'days_since'      => 0,
                'is_overdue'      => $v->expiration_date < $today,
            ];
        }

        usort($due, static fn ($a, $b) => strcmp($a['due_date'], $b['due_date']));
        return $due;
    }

    /**
     * Dispatches a single return reminder email (and Evolution WA if configured) and logs it.
     */
    public static function dispatchReminder(object $tenant, array $item): void
    {
        $db = \Config\Database::connect();
        $bookingUrl = rtrim(base_url(), '/') . '/' . ($tenant->slug ?: '') . '/agendar';

        if ($item['reminder_type'] === 'vaccine_expiring') {
            $subject = "Lembrete de Vacina do(a) {$item['pet_name']} — {$tenant->company_name}";
            $message = "Olá {$item['tutor_name']}! A {$item['reference_label']} do(a) {$item['pet_name']} vence em " . date('d/m/Y', strtotime($item['due_date'])) . ".\n\n"
                . "Mantenha a carteirinha do seu pet em dia! Agende seu horário online agora mesmo:\n{$bookingUrl}";
        } else {
            $subject = "Hora do retorno do(a) {$item['pet_name']}! — {$tenant->company_name}";
            $daysTxt = $item['days_since'] > 0 ? "Já faz {$item['days_since']} dias desde o último atendimento" : "Está na hora do próximo atendimento";
            $message = "Olá {$item['tutor_name']}! {$daysTxt} ({$item['reference_label']}) do(a) {$item['pet_name']}.\n\n"
                . "Reserve o melhor horário em poucos segundos pela nossa agenda online:\n{$bookingUrl}";
        }

        NotificationService::notifyClient(
            (int) $tenant->id,
            (int) $item['client_id'],
            $subject,
            $message,
            'reminder',
            $bookingUrl,
            'Agendar Horário Online'
        );

        $now = date('Y-m-d H:i:s');
        $db->table('return_reminders')->insert([
            'tenant_id'       => (int) $tenant->id,
            'client_id'       => (int) $item['client_id'],
            'pet_id'          => (int) $item['pet_id'],
            'service_id'      => $item['service_id'] ? (int) $item['service_id'] : null,
            'reminder_type'   => $item['reminder_type'],
            'reference_label' => $item['reference_label'],
            'due_date'        => $item['due_date'],
            'status'          => 'sent',
            'sent_at'         => $now,
            'created_at'      => $now,
        ]);
    }
}
