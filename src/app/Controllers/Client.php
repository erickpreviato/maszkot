<?php

namespace App\Controllers;

use App\Libraries\AuthSession;
use App\Libraries\SecureUpload;

class Client extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function getMappedTenants(int $clientId): array
    {
        return $this->db->table('client_tenants')
            ->select('client_tenants.tenant_id, tenants.company_name, tenants.slug, tenants.segment, tenants.business_type, tenants.service_mode, tenants.service_radius_km, tenants.city, tenants.state, tenants.is_verified, tenants.phone, tenants.logo, tenants.primary_color, tenants.secondary_color')
            ->join('tenants', 'tenants.id = client_tenants.tenant_id')
            ->where('client_tenants.client_id', $clientId)
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getResult();
    }

    private function applyActiveTenantBranding(?object $tenant): void
    {
        if (!$tenant) {
            AuthSession::setClientField('active_tenant_id', null);
            AuthSession::setClientField('active_company_name', null);
            AuthSession::setClientField('active_slug', null);
            AuthSession::setClientField('active_logo', null);
            AuthSession::setClientField('active_primary_color', '#f43f5e');
            AuthSession::setClientField('active_secondary_color', '#db2777');
            return;
        }

        AuthSession::setClientField('active_tenant_id', (int) $tenant->tenant_id);
        AuthSession::setClientField('active_company_name', (string) $tenant->company_name);
        AuthSession::setClientField('active_slug', $tenant->slug ?? null);
        AuthSession::setClientField('active_logo', $tenant->logo ?? null);
        AuthSession::setClientField('active_primary_color', $tenant->primary_color ?: '#f43f5e');
        AuthSession::setClientField('active_secondary_color', $tenant->secondary_color ?: '#db2777');
    }

    private function resolveActiveTenant(int $clientId, array $mappedTenants): ?int
    {
        $activeTenantId = AuthSession::client('active_tenant_id');
        if ($activeTenantId) {
            foreach ($mappedTenants as $t) {
                if ((int) $t->tenant_id === (int) $activeTenantId) {
                    $this->applyActiveTenantBranding($t);
                    return (int) $activeTenantId;
                }
            }
        }

        if (count($mappedTenants) > 0) {
            $this->applyActiveTenantBranding($mappedTenants[0]);
            return (int) $mappedTenants[0]->tenant_id;
        }

        $this->applyActiveTenantBranding(null);
        return null;
    }

    // Dashboard (Global Pet Passport + Active Establishment context)
    public function dashboard()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $activeTenantId = $this->resolveActiveTenant($clientId, $mappedTenants);

        // Unified Pet Passport: ALL non-deleted pets belonging to this tutor (independent of establishment)
        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        // Active check-ins across active establishment (or all linked establishments)
        $activeCheckins = [];
        $bill = null;
        $payableBills = [];
        $packages = [];

        if ($activeTenantId !== null) {
            $activeCheckins = $this->db->table('checkins')
                ->select('checkins.*, pets.name as pet_name, tenants.company_name')
                ->join('pets', 'pets.id = checkins.pet_id')
                ->join('tenants', 'tenants.id = checkins.tenant_id')
                ->where('pets.client_id', $clientId)
                ->where('pets.deleted_at', null)
                ->where('checkins.tenant_id', $activeTenantId)
                ->where('checkins.status', 'active')
                ->get()
                ->getResult();

            $bill = $this->db->table('bills')
                ->where('tenant_id', $activeTenantId)
                ->where('client_id', $clientId)
                ->where('status', 'open')
                ->get()
                ->getRow();

            $payableBills = $this->db->table('bills')
                ->where('tenant_id', $activeTenantId)
                ->where('client_id', $clientId)
                ->whereIn('status', ['closed', 'overdue'])
                ->orderBy('id', 'DESC')
                ->get()
                ->getResult();

            $packages = $this->db->table('client_packages')
                ->select('client_packages.*, pets.name as pet_name')
                ->join('pets', 'pets.id = client_packages.pet_id')
                ->where('client_packages.tenant_id', $activeTenantId)
                ->where('client_packages.client_id', $clientId)
                ->where('client_packages.status', 'active')
                ->get()
                ->getResult();
        }

        $activeTenant = null;
        if ($activeTenantId !== null) {
            foreach ($mappedTenants as $mt) {
                if ((int) $mt->tenant_id === (int) $activeTenantId) {
                    $activeTenant = $mt;
                    break;
                }
            }
        }

        return view('client/dashboard', [
            'mappedTenants'  => $mappedTenants,
            'activeTenantId' => $activeTenantId,
            'activeTenant'   => $activeTenant,
            'pets'           => $pets,
            'activeCheckins' => $activeCheckins,
            'bill'           => $bill,
            'payableBills'   => $payableBills,
            'packages'       => $packages,
        ]);
    }

    // Switch Tenant scope (only for establishment-specific panels)
    public function switchTenant()
    {
        $clientId = (int) AuthSession::client('client_id');
        $tenantId = (int) $this->request->getPost('tenant_id');

        $mapping = $this->db->table('client_tenants')
            ->select('client_tenants.tenant_id, tenants.company_name, tenants.slug, tenants.logo, tenants.primary_color, tenants.secondary_color')
            ->join('tenants', 'tenants.id = client_tenants.tenant_id')
            ->where('client_tenants.client_id', $clientId)
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getRow();

        if ($mapping) {
            $this->applyActiveTenantBranding($mapping);
            return $this->portalBack('/meu-pet', '/meu-pet/dashboard')
                ->with('success', 'Estabelecimento alterado para ' . $mapping->company_name . '.');
        }

        return redirect()->to('/meu-pet')->with('error', 'Acesso negado para este estabelecimento.');
    }

    // Create Pet in Unified Pet Passport (Global)
    public function newPet()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'                 => 'required|min_length[2]|max_length[255]',
                'breed'                => 'permit_empty|max_length[100]',
                'size'                 => 'required|in_list[small,medium,large]',
                'temperament'          => 'permit_empty|max_length[255]',
                'allergies'            => 'permit_empty|max_length[1000]',
                'medical_restrictions' => 'permit_empty|max_length[1000]',
            ];

            if (!$this->validate($rules)) {
                return $this->portalBack('/meu-pet', '/meu-pet/pet/new')->withInput()->with('error', 'Verifique os dados informados para o pet.');
            }

            $upload = SecureUpload::storePetPhoto($this->request->getFile('photo'));
            if (!$upload['ok']) {
                return $this->portalBack('/meu-pet', '/meu-pet/pet/new')->withInput()->with('error', $upload['error']);
            }

            $this->db->transStart();

            $this->db->table('pets')->insert([
                'tenant_id'            => null,
                'client_id'            => $clientId,
                'name'                 => trim((string) $this->request->getPost('name')),
                'breed'                => trim((string) $this->request->getPost('breed')) ?: null,
                'size'                 => (string) $this->request->getPost('size'),
                'temperament'          => trim((string) $this->request->getPost('temperament')) ?: null,
                'allergies'            => trim((string) $this->request->getPost('allergies')) ?: null,
                'medical_restrictions' => trim((string) $this->request->getPost('medical_restrictions')) ?: null,
                'photo'                => $upload['path'],
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
            $petId = (int) $this->db->insertID();

            // Optionally link pet to selected establishments the tutor belongs to
            $selectedTenants = $this->request->getPost('tenant_ids');
            if (is_array($selectedTenants) && count($mappedTenants) > 0) {
                $allowedTenantIds = array_map(static fn ($t) => (int) $t->tenant_id, $mappedTenants);
                foreach ($selectedTenants as $tid) {
                    $tidInt = (int) $tid;
                    if (in_array($tidInt, $allowedTenantIds, true)) {
                        $this->db->table('pet_tenants')->insert([
                            'pet_id'     => $petId,
                            'tenant_id'  => $tidInt,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            $this->db->transComplete();

            return redirect()->to('/meu-pet')->with('success', 'Pet adicionado ao seu Passaporte Digital!');
        }

        return view('client/new_pet', [
            'mappedTenants' => $mappedTenants,
        ]);
    }

    // Edit pet details (Global - validates tutor ownership only)
    public function editPet($id)
    {
        $clientId = (int) AuthSession::client('client_id');
        $petId = (int) $id;

        $pet = $this->db->table('pets')
            ->where('id', $petId)
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$pet) {
            return redirect()->to('/meu-pet')->with('error', 'Pet não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'breed'                => 'permit_empty|max_length[100]',
                'temperament'          => 'permit_empty|max_length[255]',
                'allergies'            => 'permit_empty|max_length[1000]',
                'medical_restrictions' => 'permit_empty|max_length[1000]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos.');
            }

            $data = [
                'breed'                => trim((string) $this->request->getPost('breed')) ?: null,
                'temperament'          => trim((string) $this->request->getPost('temperament')) ?: null,
                'allergies'            => trim((string) $this->request->getPost('allergies')) ?: null,
                'medical_restrictions' => trim((string) $this->request->getPost('medical_restrictions')) ?: null,
                'updated_at'           => date('Y-m-d H:i:s'),
            ];

            $upload = SecureUpload::storePetPhoto($this->request->getFile('photo'));
            if (!$upload['ok']) {
                return redirect()->back()->withInput()->with('error', $upload['error']);
            }
            if ($upload['path'] !== null) {
                $data['photo'] = $upload['path'];
            }

            $this->db->table('pets')
                ->where('id', $petId)
                ->where('client_id', $clientId)
                ->update($data);

            return redirect()->to('/meu-pet')->with('success', 'Perfil do pet atualizado com sucesso!');
        }

        return view('client/edit_pet', [
            'pet' => $pet,
        ]);
    }

    // Digital Vaccination Card List (Global across ALL pets of the tutor)
    public function vaccines()
    {
        $clientId = (int) AuthSession::client('client_id');

        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->get()
            ->getResult();

        $petIds = array_column($pets, 'id');
        $vaccines = [];
        if (count($petIds) > 0) {
            $vaccines = $this->db->table('vaccines')
                ->select('vaccines.*, pets.name as pet_name')
                ->join('pets', 'pets.id = vaccines.pet_id')
                ->whereIn('vaccines.pet_id', $petIds)
                ->orderBy('vaccines.expiration_date', 'ASC')
                ->get()
                ->getResult();
        }

        return view('client/vaccines', [
            'vaccines' => $vaccines,
        ]);
    }

    // New Vaccine (Global)
    public function newVaccine()
    {
        $clientId = (int) AuthSession::client('client_id');

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'pet_id'           => 'required|is_natural_no_zero',
                'vaccine_name'     => 'required|min_length[2]|max_length[100]',
                'application_date' => 'required|valid_date[Y-m-d]',
                'expiration_date'  => 'required|valid_date[Y-m-d]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Preencha corretamente os dados da vacina.');
            }

            $petId = (int) $this->request->getPost('pet_id');

            // Strict ownership validation
            $pet = $this->db->table('pets')
                ->where('id', $petId)
                ->where('client_id', $clientId)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if (!$pet) {
                return redirect()->to('/meu-pet/vaccines')->with('error', 'Pet inválido.');
            }

            $upload = SecureUpload::storeVaccineProof($this->request->getFile('proof_file'));
            if (!$upload['ok']) {
                return redirect()->back()->withInput()->with('error', $upload['error']);
            }

            $this->db->table('vaccines')->insert([
                'pet_id'           => $petId,
                'vaccine_name'     => trim((string) $this->request->getPost('vaccine_name')),
                'application_date' => (string) $this->request->getPost('application_date'),
                'expiration_date'  => (string) $this->request->getPost('expiration_date'),
                'proof_file'       => $upload['path'],
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

            return redirect()->to('/meu-pet/vaccines')->with('success', 'Vacina cadastrada na carteira digital!');
        }

        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return view('client/vaccines_new', [
            'pets' => $pets,
        ]);
    }

    // Delete Vaccine
    public function deleteVaccine($id)
    {
        $clientId = (int) AuthSession::client('client_id');
        $vaccineId = (int) $id;

        $vaccine = $this->db->table('vaccines')
            ->select('vaccines.id')
            ->join('pets', 'pets.id = vaccines.pet_id')
            ->where('vaccines.id', $vaccineId)
            ->where('pets.client_id', $clientId)
            ->get()
            ->getRow();

        if ($vaccine) {
            $this->db->table('vaccines')->where('id', $vaccineId)->delete();
            return redirect()->to('/meu-pet/vaccines')->with('success', 'Registro de vacina removido.');
        }

        return redirect()->to('/meu-pet/vaccines')->with('error', 'Acesso negado.');
    }

    // Client routine timeline (supports active establishment or all establishments)
    public function timeline()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $activeTenantId = $this->resolveActiveTenant($clientId, $mappedTenants);
        $scopeAll = $this->request->getGet('scope') === 'all';

        $checkinsQuery = $this->db->table('checkins')
            ->select('checkins.checkin_time as event_time, checkins.checkout_time, pets.name as pet_name, tenants.company_name, "checkin" as event_type, "" as service_name, "" as employee_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('tenants', 'tenants.id = checkins.tenant_id')
            ->where('pets.client_id', $clientId);

        $consumptionsQuery = $this->db->table('bill_items')
            ->select('bill_items.consumed_at as event_time, "" as checkout_time, pets.name as pet_name, tenants.company_name, "service" as event_type, services.name as service_name, users.name as employee_name')
            ->join('pets', 'pets.id = bill_items.pet_id')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->join('tenants', 'tenants.id = bills.tenant_id')
            ->join('users', 'users.id = bill_items.employee_id', 'left')
            ->where('bills.client_id', $clientId);

        $updatesQuery = $this->db->table('pet_updates')
            ->select('pet_updates.created_at as event_time, "" as checkout_time, pets.name as pet_name, tenants.company_name, "diary" as event_type, pet_updates.mood as service_name, users.name as employee_name, pet_updates.message as diary_message, pet_updates.photo_path as diary_photo')
            ->join('pets', 'pets.id = pet_updates.pet_id')
            ->join('tenants', 'tenants.id = pet_updates.tenant_id')
            ->join('users', 'users.id = pet_updates.user_id', 'left')
            ->where('pet_updates.client_id', $clientId);

        if (!$scopeAll && $activeTenantId !== null) {
            $checkinsQuery->where('checkins.tenant_id', $activeTenantId);
            $consumptionsQuery->where('bills.tenant_id', $activeTenantId);
            $updatesQuery->where('pet_updates.tenant_id', $activeTenantId);
        }

        $timeline = array_merge(
            $checkinsQuery->get()->getResultArray(),
            $consumptionsQuery->get()->getResultArray(),
            $updatesQuery->get()->getResultArray()
        );

        usort($timeline, static fn ($a, $b) => strcmp($b['event_time'], $a['event_time']));

        return view('client/timeline', [
            'timeline' => $timeline,
            'scopeAll' => $scopeAll,
        ]);
    }

    // Annual spent tracker (supports consolidated or per active establishment)
    public function spending()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $activeTenantId = $this->resolveActiveTenant($clientId, $mappedTenants);
        $scopeAll = $this->request->getGet('scope') === 'all';

        $query = $this->db->table('bill_items')
            ->select('services.type, services.name as service_name, SUM(bill_items.price) as total')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->where('bills.client_id', $clientId)
            ->where('bills.status', 'paid');

        if (!$scopeAll && $activeTenantId !== null) {
            $query->where('bills.tenant_id', $activeTenantId);
        }

        $payments = $query
            ->groupBy('services.type')
            ->groupBy('services.name')
            ->get()
            ->getResult();

        $spendData = [
            'esthetic' => 0.00,
            'hotel'    => 0.00,
            'other'    => 0.00,
        ];

        foreach ($payments as $p) {
            if ($p->type === 'unit') {
                if (stripos($p->service_name, 'banho') !== false || stripos($p->service_name, 'tosa') !== false) {
                    $spendData['esthetic'] += (float) $p->total;
                } else {
                    $spendData['other'] += (float) $p->total;
                }
            } elseif ($p->type === 'daily') {
                $spendData['hotel'] += (float) $p->total;
            }
        }

        return view('client/spending', [
            'spendData' => $spendData,
            'scopeAll'  => $scopeAll,
        ]);
    }

    // Phase 4: Tutor Account Settings & Password Management (LGPD)
    public function account()
    {
        $clientId = (int) AuthSession::client('client_id');
        $client = $this->db->table('clients')
            ->where('id', $clientId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$client) {
            AuthSession::logoutClient();
            return redirect()->to('/meu-pet/login');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'         => 'required|min_length[3]|max_length[255]',
                'phone'        => 'required|min_length[8]|max_length[20]',
                'cpf'          => 'required|min_length[11]|max_length[20]',
                'new_password' => 'permit_empty|min_length[6]|max_length[100]',
            ];

            if (!$this->validate($rules)) {
                return $this->portalBack('/meu-pet', '/meu-pet/account')->withInput()->with('error', 'Verifique os dados informados.');
            }

            $data = [
                'name'       => trim((string) $this->request->getPost('name')),
                'phone'      => trim((string) $this->request->getPost('phone')),
                'cpf'        => trim((string) $this->request->getPost('cpf')),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $newPass = (string) $this->request->getPost('new_password');
            if ($newPass !== '') {
                $currPass = (string) $this->request->getPost('current_password');
                if (!password_verify($currPass, $client->password)) {
                    return $this->portalBack('/meu-pet', '/meu-pet/account')->withInput()->with('error', 'A senha atual está incorreta.');
                }
                $data['password'] = password_hash($newPass, PASSWORD_BCRYPT);
            }

            $this->db->table('clients')->where('id', $clientId)->update($data);
            AuthSession::setClientField('client_name', $data['name']);

            return redirect()->to('/meu-pet/account')->with('success', 'Dados da conta atualizados com sucesso!');
        }

        return view('client/account', [
            'client' => $client,
        ]);
    }

    // Phase 4: Account Deletion / Anonymization (LGPD & App Store requirement)
    public function deleteAccount()
    {
        $clientId = (int) AuthSession::client('client_id');
        $confirmPassword = (string) $this->request->getPost('confirm_password');

        $client = $this->db->table('clients')->where('id', $clientId)->where('deleted_at', null)->get()->getRow();
        if (!$client || !password_verify($confirmPassword, $client->password)) {
            return redirect()->to('/meu-pet/account')->with('error', 'Senha incorreta. A exclusão da conta foi cancelada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('clients')->where('id', $clientId)->update([
            'name'       => 'Conta Removida #' . $clientId,
            'email'      => 'deleted_' . $clientId . '_' . time() . '@removed.local',
            'cpf'        => null,
            'phone'      => null,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $this->db->table('api_tokens')->where('client_id', $clientId)->update(['revoked_at' => $now]);
        $this->db->transComplete();

        AuthSession::logoutClient();
        return redirect()->to('/meu-pet/login')->with('success', 'Sua conta foi removida e anonimizada conforme a LGPD.');
    }

    // Partner Discovery Map (All active geolocated Maszkot establishments)
    public function map()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $this->resolveActiveTenant($clientId, $mappedTenants);

        $linkedIds = array_map(static fn ($t) => (int) $t->tenant_id, $mappedTenants);

        $tenants = $this->db->table('tenants')
            ->select("tenants.id, tenants.company_name, tenants.slug, tenants.segment, tenants.business_type, tenants.service_mode, tenants.service_radius_km, tenants.hide_exact_address, tenants.is_verified, tenants.verification_note, tenants.instagram, tenants.tiktok, tenants.logo, tenants.primary_color, tenants.secondary_color, tenants.phone, tenants.address, tenants.city, tenants.state, tenants.latitude, tenants.longitude, tenants.opening_hours, tenants.bio, (SELECT COUNT(*) FROM services s WHERE s.tenant_id = tenants.id AND s.deleted_at IS NULL) as services_count, (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as avg_rating, (SELECT COUNT(*) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as reviews_count")
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->where('tenants.latitude IS NOT NULL', null, false)
            ->where('tenants.longitude IS NOT NULL', null, false)
            ->orderBy('tenants.company_name', 'ASC')
            ->get()
            ->getResult();

        $states = [];
        foreach ($tenants as $t) {
            if (!empty($t->state)) {
                $states[$t->state] = $t->state;
            }
        }
        ksort($states);

        return view('client/map', [
            'tenants'   => $tenants,
            'linkedIds' => $linkedIds,
            'states'    => array_values($states),
            'segments'  => \App\Libraries\TenantHelper::SEGMENTS,
        ]);
    }

    // Phase 5: Tutor Self-Scheduled & Store Appointments
    public function appointments()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $this->resolveActiveTenant($clientId, $mappedTenants);

        $appointments = $this->db->table('appointments')
            ->select('appointments.*, pets.name as pet_name, services.name as service_name, services.price as service_price, tenants.company_name, tenants.slug as tenant_slug')
            ->join('pets', 'pets.id = appointments.pet_id')
            ->join('services', 'services.id = appointments.service_id')
            ->join('tenants', 'tenants.id = appointments.tenant_id')
            ->where('appointments.client_id', $clientId)
            ->orderBy('appointments.start_at', 'DESC')
            ->get()
            ->getResult();

        return view('client/appointments', [
            'appointments'  => $appointments,
            'mappedTenants' => $mappedTenants,
        ]);
    }

    public function cancelAppointment($id)
    {
        $clientId = (int) AuthSession::client('client_id');
        $app = $this->db->table('appointments')
            ->where('id', (int) $id)
            ->where('client_id', $clientId)
            ->where('status', 'scheduled')
            ->get()
            ->getRow();

        if (!$app) {
            return redirect()->to('/meu-pet/appointments')->with('error', 'Agendamento não encontrado ou não pode mais ser cancelado.');
        }

        $this->db->table('appointments')->where('id', $app->id)->update([
            'status'     => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/meu-pet/appointments')->with('success', 'Agendamento cancelado com sucesso.');
    }

    // Phase 5: Verified Reviews by Tutor
    public function reviews()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $this->resolveActiveTenant($clientId, $mappedTenants);

        if ($this->request->getMethod() === 'POST') {
            $tenantId = (int) $this->request->getPost('tenant_id');
            $rating = (int) $this->request->getPost('rating');
            $comment = trim((string) $this->request->getPost('comment'));

            if ($rating < 1 || $rating > 5) {
                return redirect()->to('/meu-pet/reviews')->with('error', 'Escolha uma nota entre 1 e 5 estrelas.');
            }

            $isLinked = $this->db->table('client_tenants')
                ->where('client_id', $clientId)
                ->where('tenant_id', $tenantId)
                ->countAllResults() > 0;

            if (!$isLinked) {
                return redirect()->to('/meu-pet/reviews')->with('error', 'Você só pode avaliar estabelecimentos vinculados à sua conta.');
            }

            // Verified if tutor has at least one paid bill or completed appointment at this store
            $hasPaidBill = $this->db->table('bills')
                ->where('client_id', $clientId)
                ->where('tenant_id', $tenantId)
                ->where('status', 'paid')
                ->countAllResults() > 0;
            $hasDoneApp = $this->db->table('appointments')
                ->where('client_id', $clientId)
                ->where('tenant_id', $tenantId)
                ->where('status', 'completed')
                ->countAllResults() > 0;
            $isVerified = ($hasPaidBill || $hasDoneApp) ? 1 : 0;

            $mod = \App\Libraries\ReviewModerator::moderate($comment);
            $now = date('Y-m-d H:i:s');
            $existing = $this->db->table('reviews')
                ->where('client_id', $clientId)
                ->where('tenant_id', $tenantId)
                ->get()
                ->getRow();

            if ($existing) {
                $this->db->table('reviews')->where('id', $existing->id)->update([
                    'rating'            => $rating,
                    'comment'           => $comment ?: null,
                    'is_verified'       => max((int) $existing->is_verified, $isVerified),
                    'moderation_status' => $mod['status'],
                    'moderation_reason' => $mod['reason'],
                    'moderation_source' => $mod['source'],
                    'updated_at'        => $now,
                ]);
                $reviewId = (int) $existing->id;
                $msg = $mod['status'] === 'approved'
                    ? 'Sua avaliação foi atualizada e publicada com sucesso!'
                    : 'Sua avaliação foi atualizada e enviada para análise da moderação antes da publicação pública.';
            } else {
                $this->db->table('reviews')->insert([
                    'tenant_id'         => $tenantId,
                    'client_id'         => $clientId,
                    'rating'            => $rating,
                    'comment'           => $comment ?: null,
                    'is_verified'       => $isVerified,
                    'moderation_status' => $mod['status'],
                    'moderation_reason' => $mod['reason'],
                    'moderation_source' => $mod['source'],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
                $reviewId = (int) $this->db->insertID();
                $msg = $mod['status'] === 'approved'
                    ? 'Avaliação publicada! Obrigado por ajudar outros tutores no Mapa Maszkot.'
                    : 'Avaliação recebida! Por segurança e conformidade (LGPD/moderação), ela será revisada antes de aparecer publicamente.';
            }

            if ($mod['status'] === 'pending_review') {
                $tenantRow = $this->db->table('tenants')->select('company_name')->where('id', $tenantId)->get()->getRow();
                \App\Libraries\SystemAlertService::notifyReviewNeedsModeration(
                    $reviewId,
                    $tenantId,
                    (string) ($tenantRow->company_name ?? 'Estabelecimento #' . $tenantId),
                    $rating,
                    $comment,
                    (string) ($mod['reason'] ?? 'Sinalizado para moderação'),
                    (string) $mod['source']
                );
            }

            return redirect()->to('/meu-pet/reviews')->with('success', $msg);
        }

        $myReviews = $this->db->table('reviews')
            ->select('reviews.*, tenants.company_name, tenants.slug')
            ->join('tenants', 'tenants.id = reviews.tenant_id')
            ->where('reviews.client_id', $clientId)
            ->orderBy('reviews.updated_at', 'DESC')
            ->get()
            ->getResult();

        return view('client/reviews', [
            'mappedTenants' => $mappedTenants,
            'myReviews'     => $myReviews,
        ]);
    }

    // Phase 5: Store PWA Web Push Subscription
    public function subscribePush()
    {
        $clientId = (int) AuthSession::client('client_id');
        $body = $this->request->getJSON(true) ?: [];
        $endpoint = trim((string) ($body['endpoint'] ?? ''));

        if ($endpoint === '' || !str_starts_with($endpoint, 'https://')) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Endpoint inválido.']);
        }

        $keys = is_array($body['keys'] ?? null) ? $body['keys'] : [];
        $exists = $this->db->table('push_subscriptions')
            ->where('client_id', $clientId)
            ->where('endpoint', $endpoint)
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('push_subscriptions')->insert([
                'client_id'  => $clientId,
                'endpoint'   => $endpoint,
                'p256dh'     => $keys['p256dh'] ?? null,
                'auth_key'   => $keys['auth'] ?? null,
                'user_agent' => substr((string) $this->request->getUserAgent()->getAgentString(), 0, 250),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON(['ok' => true]);
    }

    // Interactive Quick Guide & Guided Tour (Tutor)
    public function help()
    {
        $clientId = (int) AuthSession::client('client_id');
        $mappedTenants = $this->getMappedTenants($clientId);
        $this->resolveActiveTenant($clientId, $mappedTenants);

        $dismissed = \App\Libraries\TourService::getDismissedModules('client', $clientId);

        return view('client/help', [
            'dismissedCount' => count($dismissed),
            'allMuted'       => in_array('*', $dismissed, true),
        ]);
    }

    public function dismissTour()
    {
        $clientId = (int) AuthSession::client('client_id');
        $body = $this->request->getJSON(true) ?: $this->request->getPost();
        $moduleKey = trim((string) ($body['module_key'] ?? ''));

        if ($moduleKey === '') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'module_key obrigatório.']);
        }

        \App\Libraries\TourService::dismiss('client', $clientId, $moduleKey);
        return $this->response->setJSON(['ok' => true, 'module_key' => $moduleKey]);
    }

    public function resetTours()
    {
        $clientId = (int) AuthSession::client('client_id');
        \App\Libraries\TourService::reset('client', $clientId);
        return redirect()->to('/meu-pet/help')->with('success', 'Os tutoriais guiados do Portal do Tutor foram reativados!');
    }
}
