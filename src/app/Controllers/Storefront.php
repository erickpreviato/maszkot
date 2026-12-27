<?php

namespace App\Controllers;

use App\Libraries\AuthSession;
use App\Libraries\NotificationService;
use App\Libraries\TenantHelper;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Dynamic Public Storefront / Whitelabel Mini-site (e.g., domain.com/amicao).
 */
class Storefront extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function show(string $slug)
    {
        $cleanSlug = strtolower(trim($slug));
        if ($cleanSlug === '' || TenantHelper::isReservedSlug($cleanSlug)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenant = $this->db->table('tenants')
            ->where('slug', $cleanSlug)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            throw PageNotFoundException::forPageNotFound();
        }

        $services = $this->db->table('services')
            ->where('tenant_id', $tenant->id)
            ->where('deleted_at', null)
            ->orderBy('type', 'ASC')
            ->orderBy('price', 'ASC')
            ->get()
            ->getResult();

        $isClient = AuthSession::isClient();
        $isLinked = false;
        if ($isClient) {
            $isLinked = $this->db->table('client_tenants')
                ->where('client_id', (int) AuthSession::client('client_id'))
                ->where('tenant_id', (int) $tenant->id)
                ->countAllResults() > 0;
        }

        $primary = TenantHelper::sanitizeHexColor($tenant->primary_color, '#4f46e5');
        $secondary = TenantHelper::sanitizeHexColor($tenant->secondary_color, '#7c3aed');
        $contrastOnPrimary = TenantHelper::contrastTextColor($primary);

        $reviews = $this->db->table('reviews')
            ->select('reviews.*, clients.name as tutor_name')
            ->join('clients', 'clients.id = reviews.client_id', 'left')
            ->where('reviews.tenant_id', $tenant->id)
            ->where('reviews.moderation_status', 'approved')
            ->orderBy('reviews.created_at', 'DESC')
            ->limit(15)
            ->get()
            ->getResult();

        $reviewsCount = count($reviews);
        $avgRating = 0.0;
        if ($reviewsCount > 0) {
            $sum = 0;
            foreach ($reviews as $rv) {
                $sum += (int) $rv->rating;
            }
            $avgRating = round($sum / $reviewsCount, 1);
        }

        $gallery = $this->db->table('tenant_photos')
            ->where('tenant_id', $tenant->id)
            ->orderBy('id', 'DESC')
            ->limit(6)
            ->get()
            ->getResult();

        return view('storefront/show', [
            'tenant'            => $tenant,
            'services'          => $services,
            'gallery'           => $gallery,
            'reviews'           => $reviews,
            'reviewsCount'      => $reviewsCount,
            'avgRating'         => $avgRating,
            'primary'           => $primary,
            'secondary'         => $secondary,
            'contrastOnPrimary' => $contrastOnPrimary,
            'isClient'          => $isClient,
            'isLinked'          => $isLinked,
            'segmentLabel'      => TenantHelper::SEGMENTS[$tenant->segment]['label'] ?? 'Estabelecimento Pet',
        ]);
    }

    /**
     * Links an already authenticated Tutor (and their Passport pets) to this storefront.
     */
    public function linkTutor(string $slug)
    {
        $cleanSlug = strtolower(trim($slug));
        $tenant = $this->db->table('tenants')
            ->where('slug', $cleanSlug)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!AuthSession::isClient()) {
            return redirect()->to('/meu-pet/register?store=' . urlencode($tenant->slug));
        }

        $clientId = (int) AuthSession::client('client_id');

        $this->db->transStart();
        $exists = $this->db->table('client_tenants')
            ->where('client_id', $clientId)
            ->where('tenant_id', $tenant->id)
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('client_tenants')->insert([
                'client_id'  => $clientId,
                'tenant_id'  => $tenant->id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->get()
            ->getResult();

        foreach ($pets as $pet) {
            $pExists = $this->db->table('pet_tenants')
                ->where('pet_id', $pet->id)
                ->where('tenant_id', $tenant->id)
                ->countAllResults();
            if ($pExists === 0) {
                $this->db->table('pet_tenants')->insert([
                    'pet_id'     => $pet->id,
                    'tenant_id'  => $tenant->id,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        $this->db->transComplete();

        // Switch client's active establishment straight to this store with its branding!
        AuthSession::setClientField('active_tenant_id', (int) $tenant->id);
        AuthSession::setClientField('active_company_name', (string) $tenant->company_name);
        AuthSession::setClientField('active_slug', $tenant->slug);
        AuthSession::setClientField('active_logo', $tenant->logo);
        AuthSession::setClientField('active_primary_color', $tenant->primary_color ?: '#f43f5e');
        AuthSession::setClientField('active_secondary_color', $tenant->secondary_color ?: '#db2777');

        return redirect()->to('/meu-pet/dashboard')
            ->with('success', 'Você e seus pets agora estão vinculados a ' . $tenant->company_name . '!');
    }

    /**
     * Public Interactive Partner Map (/mapa) — discover all active Maszkot establishments.
     */
    public function publicMap()
    {
        $tenants = $this->db->table('tenants')
            ->select("tenants.id, tenants.company_name, tenants.slug, tenants.segment, tenants.business_type, tenants.service_mode, tenants.service_radius_km, tenants.hide_exact_address, tenants.is_verified, tenants.verification_note, tenants.instagram, tenants.tiktok, tenants.logo, tenants.primary_color, tenants.secondary_color, tenants.phone, tenants.address, tenants.city, tenants.state, tenants.latitude, tenants.longitude, tenants.opening_hours, tenants.bio, (SELECT COUNT(*) FROM services s WHERE s.tenant_id = tenants.id AND s.deleted_at IS NULL) as services_count, (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as avg_rating, (SELECT COUNT(*) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as reviews_count")
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->where('tenants.latitude IS NOT NULL', null, false)
            ->where('tenants.longitude IS NOT NULL', null, false)
            ->orderBy('tenants.company_name', 'ASC')
            ->get()
            ->getResult();

        $isClient = AuthSession::isClient();
        $linkedIds = [];
        if ($isClient) {
            $rows = $this->db->table('client_tenants')
                ->select('tenant_id')
                ->where('client_id', (int) AuthSession::client('client_id'))
                ->get()
                ->getResult();
            $linkedIds = array_map(static fn ($r) => (int) $r->tenant_id, $rows);
        }

        $states = [];
        foreach ($tenants as $t) {
            if (!empty($t->state)) {
                $states[$t->state] = $t->state;
            }
        }
        ksort($states);

        return view('storefront/map', [
            'tenants'   => $tenants,
            'isClient'  => $isClient,
            'linkedIds' => $linkedIds,
            'states'    => array_values($states),
            'segments'  => TenantHelper::SEGMENTS,
        ]);
    }

    /**
     * Returns available booking time slots for a given date & service (JSON).
     */
    public function availableSlots(string $slug)
    {
        $cleanSlug = strtolower(trim($slug));
        $tenant = $this->db->table('tenants')
            ->where('slug', $cleanSlug)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Estabelecimento não encontrado.']);
        }

        $date = trim((string) $this->request->getGet('date'));
        $serviceId = (int) $this->request->getGet('service_id');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $service = $this->db->table('services')
            ->where('id', $serviceId)
            ->where('tenant_id', $tenant->id)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        $durationMin = $service ? max(30, (int) ($service->duration ?: 60)) : 60;
        $isStay = $service && in_array($service->type, ['hotel', 'daycare'], true);

        // Existing non-cancelled appointments on that date
        $existing = $this->db->table('appointments')
            ->where('tenant_id', $tenant->id)
            ->where('status !=', 'cancelled')
            ->where('start_at >=', $date . ' 00:00:00')
            ->where('start_at <=', $date . ' 23:59:59')
            ->get()
            ->getResult();

        // Capacity: number of active staff (at least 2 parallel slots for service) or hotel_capacity for stays
        $staffCount = max(2, $this->db->table('users')
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults());

        $hotelCap = max(1, (int) ($tenant->hotel_capacity ?: 15));
        $hotelOccupied = 0;
        foreach ($existing as $ap) {
            if (in_array($ap->type, ['hotel', 'daycare'], true)) {
                $hotelOccupied++;
            }
        }

        $slots = [];
        $nowTs = time();
        for ($hour = 8; $hour <= 17; $hour++) {
            foreach ([0, 30] as $min) {
                if ($hour === 17 && $min > 0) {
                    continue;
                }
                $timeStr = sprintf('%02d:%02d', $hour, $min);
                $slotStart = strtotime($date . ' ' . $timeStr . ':00');
                $slotEnd = $slotStart + ($durationMin * 60);

                if ($slotStart < $nowTs + 1800) {
                    continue; // Past or less than 30 min ahead
                }

                if ($isStay) {
                    $available = $hotelOccupied < $hotelCap;
                } else {
                    $overlapping = 0;
                    foreach ($existing as $ap) {
                        $apStart = strtotime($ap->start_at);
                        $apEnd = strtotime($ap->end_at);
                        if ($apStart < $slotEnd && $apEnd > $slotStart) {
                            $overlapping++;
                        }
                    }
                    $available = $overlapping < $staffCount;
                }

                $slots[] = [
                    'time'      => $timeStr,
                    'available' => $available,
                ];
            }
        }

        return $this->response->setJSON([
            'date'         => $date,
            'duration_min' => $durationMin,
            'is_stay'      => $isStay,
            'spots_left'   => $isStay ? max(0, $hotelCap - $hotelOccupied) : null,
            'slots'        => $slots,
        ]);
    }

    /**
     * Online Self-Scheduling by Tutor (GET/POST /{slug}/agendar).
     */
    public function book(string $slug)
    {
        $cleanSlug = strtolower(trim($slug));
        if ($cleanSlug === '' || TenantHelper::isReservedSlug($cleanSlug)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tenant = $this->db->table('tenants')
            ->where('slug', $cleanSlug)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!AuthSession::isClient()) {
            return redirect()->to('/meu-pet/login?store=' . urlencode($tenant->slug) . '&redirect=' . urlencode('/' . $tenant->slug . '/agendar'))
                ->with('success', 'Entre na sua conta de Tutor para concluir seu agendamento em ' . $tenant->company_name . '.');
        }

        $clientId = (int) AuthSession::client('client_id');

        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenant->id)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        if ($this->request->getMethod() === 'POST') {
            $petId = (int) $this->request->getPost('pet_id');
            $serviceId = (int) $this->request->getPost('service_id');
            $date = trim((string) $this->request->getPost('date'));
            $time = trim((string) $this->request->getPost('time'));
            $notes = trim((string) $this->request->getPost('notes'));
            $serviceAddress = trim((string) $this->request->getPost('service_address'));

            if (($tenant->service_mode ?? 'local') === 'home_visit' && strlen($serviceAddress) < 5) {
                return redirect()->back()->withInput()->with('error', 'Informe o endereço onde o profissional deverá realizar o atendimento a domicílio.');
            }

            $pet = $this->db->table('pets')
                ->where('id', $petId)
                ->where('client_id', $clientId)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            $service = $this->db->table('services')
                ->where('id', $serviceId)
                ->where('tenant_id', $tenant->id)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if (!$pet || !$service) {
                return redirect()->back()->withInput()->with('error', 'Selecione um pet e um serviço válidos.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
                return redirect()->back()->withInput()->with('error', 'Informe uma data e horário válidos.');
            }

            $startTs = strtotime($date . ' ' . $time . ':00');
            if (!$startTs || $startTs < time()) {
                return redirect()->back()->withInput()->with('error', 'Escolha uma data e horário futuros.');
            }

            $durationMin = max(30, (int) ($service->duration ?: 60));
            $endTs = $startTs + ($durationMin * 60);
            $startAt = date('Y-m-d H:i:s', $startTs);
            $endAt = date('Y-m-d H:i:s', $endTs);
            $type = in_array($service->type, ['hotel', 'daycare'], true) ? $service->type : 'service';

            // Capacity check for hotel/daycare
            if (in_array($type, ['hotel', 'daycare'], true)) {
                $hotelCap = max(1, (int) ($tenant->hotel_capacity ?: 15));
                $occupied = $this->db->table('appointments')
                    ->where('tenant_id', $tenant->id)
                    ->whereIn('type', ['hotel', 'daycare'])
                    ->where('status !=', 'cancelled')
                    ->where('start_at >=', $date . ' 00:00:00')
                    ->where('start_at <=', $date . ' 23:59:59')
                    ->countAllResults();
                if ($occupied >= $hotelCap) {
                    return redirect()->back()->withInput()->with('error', 'As vagas de Hotel/Creche para esta data já estão esgotadas. Escolha outra data.');
                }
            }

            $now = date('Y-m-d H:i:s');
            $this->db->transStart();

            // Auto-link tutor & pet to this store if not already linked
            if ($this->db->table('client_tenants')->where('client_id', $clientId)->where('tenant_id', $tenant->id)->countAllResults() === 0) {
                $this->db->table('client_tenants')->insert([
                    'client_id'  => $clientId,
                    'tenant_id'  => $tenant->id,
                    'created_at' => $now,
                ]);
            }
            if ($this->db->table('pet_tenants')->where('pet_id', $pet->id)->where('tenant_id', $tenant->id)->countAllResults() === 0) {
                $this->db->table('pet_tenants')->insert([
                    'pet_id'     => $pet->id,
                    'tenant_id'  => $tenant->id,
                    'created_at' => $now,
                ]);
            }

            $this->db->table('appointments')->insert([
                'tenant_id'       => $tenant->id,
                'client_id'       => $clientId,
                'pet_id'          => $pet->id,
                'service_id'      => $service->id,
                'employee_id'     => null,
                'type'            => $type,
                'start_at'        => $startAt,
                'end_at'          => $endAt,
                'status'          => 'scheduled',
                'source'          => 'tutor_online',
                'notes'           => $notes !== '' ? $notes : 'Agendamento online pelo Portal do Tutor',
                'service_address' => $serviceAddress !== '' ? substr($serviceAddress, 0, 250) : null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            $this->db->transComplete();

            // Switch active client store to this tenant
            AuthSession::setClientField('active_tenant_id', (int) $tenant->id);
            AuthSession::setClientField('active_company_name', (string) $tenant->company_name);
            AuthSession::setClientField('active_slug', $tenant->slug);
            AuthSession::setClientField('active_logo', $tenant->logo);
            AuthSession::setClientField('active_primary_color', $tenant->primary_color ?: '#f43f5e');
            AuthSession::setClientField('active_secondary_color', $tenant->secondary_color ?: '#db2777');

            $localInfo = $serviceAddress !== ''
                ? "Atendimento a domicílio: {$serviceAddress}"
                : ((int) ($tenant->hide_exact_address ?? 0) === 1
                    ? "{$tenant->company_name} ({$tenant->city}/{$tenant->state})"
                    : "{$tenant->company_name} ({$tenant->address})");

            NotificationService::notifyClient(
                (int) $tenant->id,
                $clientId,
                "Agendamento confirmado em {$tenant->company_name}!",
                "Olá! Seu agendamento de {$service->name} para o(a) {$pet->name} foi confirmado para " . date('d/m/Y \à\s H:i', $startTs) . ".\n\nLocal: {$localInfo}.",
                'appointment',
                rtrim(base_url(), '/') . '/meu-pet/appointments',
                'Ver Meus Agendamentos'
            );

            return redirect()->to('/meu-pet/appointments')
                ->with('success', "Horário agendado com sucesso para {$pet->name} em {$tenant->company_name} (" . date('d/m/Y H:i', $startTs) . ')!');
        }

        $primary = TenantHelper::sanitizeHexColor($tenant->primary_color, '#4f46e5');
        $secondary = TenantHelper::sanitizeHexColor($tenant->secondary_color, '#7c3aed');

        return view('storefront/book', [
            'tenant'            => $tenant,
            'pets'              => $pets,
            'services'          => $services,
            'primary'           => $primary,
            'secondary'         => $secondary,
            'contrastOnPrimary' => TenantHelper::contrastTextColor($primary),
        ]);
    }
}
