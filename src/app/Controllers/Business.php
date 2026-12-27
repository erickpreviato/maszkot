<?php

namespace App\Controllers;

use App\Libraries\AuditLogger;
use App\Libraries\AuthSession;
use App\Libraries\CryptoHelper;
use App\Libraries\EmailQueueService;
use App\Libraries\NotificationService;
use App\Libraries\PaymentGatewayService;
use App\Libraries\Rbac;
use App\Libraries\ReminderEngine;
use App\Libraries\SecureUpload;
use App\Libraries\TenantHelper;

class Business extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function tenantId(): int
    {
        return (int) AuthSession::business('tenant_id');
    }

    // Helper to check plan limits (counts linked non-deleted pets in pet_tenants)
    private function checkPetLimit(int $tenantId): bool
    {
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->where('deleted_at', null)->get()->getRow();
        if (!$tenant || !$tenant->plan_id) {
            return true;
        }

        $plan = $this->db->table('plans')->where('id', $tenant->plan_id)->get()->getRow();
        if (!$plan || (int) $plan->limit_pets === 0) {
            return true;
        }

        $currentPets = $this->db->table('pet_tenants')
            ->join('pets', 'pets.id = pet_tenants.pet_id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->countAllResults();

        return $currentPets < (int) $plan->limit_pets;
    }

    private function checkUserLimit(int $tenantId): bool
    {
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->where('deleted_at', null)->get()->getRow();
        if (!$tenant || !$tenant->plan_id) {
            return true;
        }

        $plan = $this->db->table('plans')->where('id', $tenant->plan_id)->get()->getRow();
        if (!$plan || (int) $plan->limit_users === 0) {
            return true;
        }

        $currentUsers = $this->db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        return $currentUsers < (int) $plan->limit_users;
    }

    private function isClientLinkedToTenant(int $clientId, int $tenantId): bool
    {
        return $this->db->table('client_tenants')
            ->join('clients', 'clients.id = client_tenants.client_id')
            ->where('client_tenants.client_id', $clientId)
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->countAllResults() > 0;
    }

    private function isPetLinkedToTenant(int $petId, int $tenantId, ?int $expectedClientId = null): bool
    {
        $query = $this->db->table('pet_tenants')
            ->join('pets', 'pets.id = pet_tenants.pet_id')
            ->where('pet_tenants.pet_id', $petId)
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null);

        if ($expectedClientId !== null) {
            $query->where('pets.client_id', $expectedClientId);
        }

        return $query->countAllResults() > 0;
    }

    /**
     * Validates mandatory geolocation fields (city, state, latitude, longitude).
     *
     * @return array{ok: bool, error?: string, city?: string, state?: string, address?: ?string, latitude?: float, longitude?: float}
     */
    private function validateGeoInput(): array
    {
        $city = trim((string) $this->request->getPost('city'));
        $state = strtoupper(trim((string) $this->request->getPost('state')));
        $address = trim((string) $this->request->getPost('address'));
        $latRaw = trim((string) $this->request->getPost('latitude'));
        $lngRaw = trim((string) $this->request->getPost('longitude'));

        if (strlen($city) < 2 || strlen($city) > 120) {
            return ['ok' => false, 'error' => 'Informe a cidade do estabelecimento.'];
        }
        if (!preg_match('/^[A-Z]{2}$/', $state)) {
            return ['ok' => false, 'error' => 'Selecione o estado (UF com 2 letras) do estabelecimento.'];
        }
        if ($latRaw === '' || $lngRaw === '' || !is_numeric($latRaw) || !is_numeric($lngRaw)) {
            return ['ok' => false, 'error' => 'Latitude e Longitude são obrigatórias. Marque a localização do seu estabelecimento no mapa!'];
        }

        $lat = (float) $latRaw;
        $lng = (float) $lngRaw;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return ['ok' => false, 'error' => 'Coordenadas de Latitude/Longitude fora do intervalo geográfico válido.'];
        }

        return [
            'ok'        => true,
            'city'      => $city,
            'state'     => $state,
            'address'   => $address !== '' ? $address : null,
            'latitude'  => round($lat, 7),
            'longitude' => round($lng, 7),
        ];
    }

    // --- PHASE 2: ONBOARDING, MULTI-COMPANIES & WHITELABEL BRANDING ---

    public function onboarding()
    {
        $userId = (int) AuthSession::business('user_id');
        $user = $this->db->table('users')
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$user) {
            AuthSession::logoutBusiness();
            return redirect()->to('/business/login');
        }

        $needsPassword = ((int) ($user->must_set_password ?? 0) === 1);
        $hasCompany = !empty(AuthSession::business('tenant_id'));

        if (!$needsPassword && $hasCompany) {
            return redirect()->to('/business/dashboard');
        }

        if ($this->request->getMethod() === 'POST') {
            $validSegList = implode(',', TenantHelper::validSegmentKeys());
            $rules = [
                'company_name'    => 'required|min_length[3]|max_length[255]',
                'cnpj_cpf'        => 'required|min_length[11]|max_length[20]',
                'segment'         => 'required|in_list[' . $validSegList . ']',
                'business_type'   => 'permit_empty|in_list[establishment,autonomous]',
                'service_mode'    => 'permit_empty|in_list[local,home_visit,both]',
                'service_radius_km' => 'permit_empty|integer|greater_than_equal_to[1]|less_than_equal_to[150]',
                'phone'           => 'permit_empty|max_length[30]',
                'slug'            => 'permit_empty|max_length[80]',
                'address'         => 'permit_empty|max_length[255]',
                'city'            => 'required|min_length[2]|max_length[120]',
                'state'           => 'required|exact_length[2]',
                'latitude'        => 'required|numeric',
                'longitude'       => 'required|numeric',
            ];
            if ($needsPassword) {
                $rules['password'] = 'required|min_length[6]|max_length[100]';
                $rules['password_confirm'] = 'required|matches[password]';
            }

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
            }

            $geo = $this->validateGeoInput();
            if (!$geo['ok']) {
                return redirect()->back()->withInput()->with('error', $geo['error']);
            }

            $companyName = trim((string) $this->request->getPost('company_name'));
            $requestedSlug = TenantHelper::slugify((string) $this->request->getPost('slug'));
            if ($requestedSlug !== '') {
                if (!TenantHelper::isSlugAvailable($requestedSlug)) {
                    return redirect()->back()->withInput()
                        ->with('error', 'O endereço personalizado "/' . $requestedSlug . '" já está em uso ou é reservado. Escolha outro.');
                }
                $slug = $requestedSlug;
            } else {
                $slug = TenantHelper::generateUniqueSlug($companyName);
            }

            $segment = (string) $this->request->getPost('segment');
            $segDef = TenantHelper::SEGMENTS[$segment] ?? [];
            $businessType = (string) ($this->request->getPost('business_type') ?: ($segDef['group'] ?? 'establishment'));
            if (!in_array($businessType, ['establishment', 'autonomous'], true)) {
                $businessType = 'establishment';
            }
            $serviceMode = (string) ($this->request->getPost('service_mode') ?: ($segDef['default_mode'] ?? 'local'));
            if (!in_array($serviceMode, ['local', 'home_visit', 'both'], true)) {
                $serviceMode = 'local';
            }
            $serviceRadius = max(1, min(150, (int) ($this->request->getPost('service_radius_km') ?: 10)));
            $hideExactAddr = $this->request->getPost('hide_exact_address') ? 1 : ($businessType === 'autonomous' && $serviceMode === 'home_visit' ? 1 : 0);

            $primaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('primary_color'), '#4f46e5');
            $secondaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('secondary_color'), '#7c3aed');
            $trialEndsAt = date('Y-m-d H:i:s', strtotime('+' . TenantHelper::TRIAL_DAYS . ' days'));

            // Default starter plan (Pro features unlocked during 14-day trial)
            $starterPlan = $this->db->table('plans')->orderBy('price', 'DESC')->get()->getRow();

            $this->db->transStart();

            if ($needsPassword) {
                $this->db->table('users')->where('id', $userId)->update([
                    'password'          => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
                    'must_set_password' => 0,
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
            }

            $this->db->table('tenants')->insert([
                'company_name'        => $companyName,
                'slug'                => $slug,
                'segment'             => $segment,
                'business_type'       => $businessType,
                'service_mode'        => $serviceMode,
                'service_radius_km'   => $serviceRadius,
                'hide_exact_address'  => $hideExactAddr,
                'cnpj_cpf'            => trim((string) $this->request->getPost('cnpj_cpf')),
                'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
                'instagram'           => TenantHelper::normalizeHandle($this->request->getPost('instagram')),
                'address'             => $geo['address'],
                'city'                => $geo['city'],
                'state'               => $geo['state'],
                'latitude'            => $geo['latitude'],
                'longitude'           => $geo['longitude'],
                'primary_color'       => $primaryColor,
                'secondary_color'     => $secondaryColor,
                'bio'                 => 'Bem-vindo ao ' . $companyName . '! Cuidamos do seu pet com todo carinho e transparência.',
                'opening_hours'       => 'Seg a Sáb: 08:00 às 19:00',
                'status'              => 'active',
                'subscription_status' => 'trial',
                'trial_ends_at'       => $trialEndsAt,
                'plan_id'             => $starterPlan ? $starterPlan->id : null,
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);
            $tenantId = (int) $this->db->insertID();

            // Link owner to tenant
            $this->db->table('user_tenants')->insert([
                'user_id'       => $userId,
                'tenant_id'     => $tenantId,
                'role'          => 'admin',
                'employee_role' => null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);

            if (empty($user->tenant_id)) {
                $this->db->table('users')->where('id', $userId)->update([
                    'tenant_id'  => $tenantId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            // Seed suggested starter services selected by the owner
            $selectedIndices = (array) $this->request->getPost('starter_services');
            $catalog = TenantHelper::SEGMENTS[$segment]['services'] ?? [];
            $now = date('Y-m-d H:i:s');
            foreach ($selectedIndices as $idx) {
                $i = (int) $idx;
                if (isset($catalog[$i])) {
                    $srv = $catalog[$i];
                    $this->db->table('services')->insert([
                        'tenant_id'  => $tenantId,
                        'name'       => $srv['name'],
                        'price'      => $srv['price'],
                        'duration'   => $srv['duration'],
                        'type'       => $srv['type'],
                        'recurrence' => $srv['recurrence'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return redirect()->back()->withInput()->with('error', 'Erro ao finalizar cadastro do estabelecimento.');
            }

            AuthSession::loginBusiness([
                'user_id'             => $userId,
                'tenant_id'           => $tenantId,
                'company_name'        => $companyName,
                'slug'                => $slug,
                'logo'                => null,
                'primary_color'       => $primaryColor,
                'secondary_color'     => $secondaryColor,
                'subscription_status' => 'trial',
                'trial_ends_at'       => $trialEndsAt,
                'name'                => $user->name,
                'email'               => $user->email,
                'role'                => 'admin',
                'employee_role'       => null,
                'onboarding_pending'  => false,
            ]);

            return redirect()->to('/business/dashboard')
                ->with('success', 'Tudo pronto! Seu teste gratuito de 14 dias começou e sua página pública /' . $slug . ' já está no ar!');
        }

        return view('business/onboarding', [
            'needsPassword' => $needsPassword,
            'segments'      => TenantHelper::SEGMENTS,
            'userName'      => $user->name,
        ]);
    }

    public function companies()
    {
        $userId = (int) AuthSession::business('user_id');
        $companies = $this->db->table('user_tenants')
            ->select('tenants.*, user_tenants.role as ut_role')
            ->join('tenants', 'tenants.id = user_tenants.tenant_id')
            ->where('user_tenants.user_id', $userId)
            ->where('tenants.deleted_at', null)
            ->orderBy('tenants.id', 'ASC')
            ->get()
            ->getResult();

        return view('business/companies', [
            'companies'       => $companies,
            'activeTenantId'  => $this->tenantId(),
            'canCreateNew'    => AuthSession::business('role') === 'admin',
        ]);
    }

    public function newCompany()
    {
        if (AuthSession::business('role') !== 'admin') {
            return redirect()->to('/business/companies')->with('error', 'Apenas administradores podem cadastrar novas unidades.');
        }

        if ($this->request->getMethod() === 'POST') {
            $validSegList = implode(',', TenantHelper::validSegmentKeys());
            $rules = [
                'company_name' => 'required|min_length[3]|max_length[255]',
                'cnpj_cpf'     => 'required|min_length[11]|max_length[20]',
                'segment'      => 'required|in_list[' . $validSegList . ']',
                'phone'        => 'permit_empty|max_length[30]',
                'slug'         => 'permit_empty|max_length[80]',
                'address'      => 'permit_empty|max_length[255]',
                'city'         => 'required|min_length[2]|max_length[120]',
                'state'        => 'required|exact_length[2]',
                'latitude'     => 'required|numeric',
                'longitude'    => 'required|numeric',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Verifique os campos obrigatórios (incluindo cidade, UF e localização no mapa).');
            }

            $geo = $this->validateGeoInput();
            if (!$geo['ok']) {
                return redirect()->back()->withInput()->with('error', $geo['error']);
            }

            $userId = (int) AuthSession::business('user_id');
            $companyName = trim((string) $this->request->getPost('company_name'));
            $requestedSlug = TenantHelper::slugify((string) $this->request->getPost('slug'));
            if ($requestedSlug !== '') {
                if (!TenantHelper::isSlugAvailable($requestedSlug)) {
                    return redirect()->back()->withInput()->with('error', 'O endereço "/' . $requestedSlug . '" não está disponível.');
                }
                $slug = $requestedSlug;
            } else {
                $slug = TenantHelper::generateUniqueSlug($companyName);
            }

            $segment = (string) $this->request->getPost('segment');
            $segDef = TenantHelper::SEGMENTS[$segment] ?? [];
            $businessType = (string) ($this->request->getPost('business_type') ?: ($segDef['group'] ?? 'establishment'));
            $serviceMode = (string) ($this->request->getPost('service_mode') ?: ($segDef['default_mode'] ?? 'local'));
            $serviceRadius = max(1, min(150, (int) ($this->request->getPost('service_radius_km') ?: 10)));
            $hideExactAddr = $this->request->getPost('hide_exact_address') ? 1 : 0;

            $primaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('primary_color'), '#4f46e5');
            $secondaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('secondary_color'), '#7c3aed');
            $trialEndsAt = date('Y-m-d H:i:s', strtotime('+' . TenantHelper::TRIAL_DAYS . ' days'));
            $starterPlan = $this->db->table('plans')->orderBy('price', 'DESC')->get()->getRow();

            $this->db->transStart();
            $this->db->table('tenants')->insert([
                'company_name'        => $companyName,
                'slug'                => $slug,
                'segment'             => $segment,
                'business_type'       => in_array($businessType, ['establishment', 'autonomous'], true) ? $businessType : 'establishment',
                'service_mode'        => in_array($serviceMode, ['local', 'home_visit', 'both'], true) ? $serviceMode : 'local',
                'service_radius_km'   => $serviceRadius,
                'hide_exact_address'  => $hideExactAddr,
                'cnpj_cpf'            => trim((string) $this->request->getPost('cnpj_cpf')),
                'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
                'instagram'           => TenantHelper::normalizeHandle($this->request->getPost('instagram')),
                'address'             => $geo['address'],
                'city'                => $geo['city'],
                'state'               => $geo['state'],
                'latitude'            => $geo['latitude'],
                'longitude'           => $geo['longitude'],
                'primary_color'       => $primaryColor,
                'secondary_color'     => $secondaryColor,
                'bio'                 => 'Bem-vindo ao ' . $companyName . '!',
                'opening_hours'       => 'Seg a Sáb: 08:00 às 19:00',
                'status'              => 'active',
                'subscription_status' => 'trial',
                'trial_ends_at'       => $trialEndsAt,
                'plan_id'             => $starterPlan ? $starterPlan->id : null,
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);
            $newTenantId = (int) $this->db->insertID();

            $this->db->table('user_tenants')->insert([
                'user_id'       => $userId,
                'tenant_id'     => $newTenantId,
                'role'          => 'admin',
                'employee_role' => null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);

            $selectedIndices = (array) $this->request->getPost('starter_services');
            $catalog = TenantHelper::SEGMENTS[$segment]['services'] ?? [];
            $now = date('Y-m-d H:i:s');
            foreach ($selectedIndices as $idx) {
                $i = (int) $idx;
                if (isset($catalog[$i])) {
                    $srv = $catalog[$i];
                    $this->db->table('services')->insert([
                        'tenant_id'  => $newTenantId,
                        'name'       => $srv['name'],
                        'price'      => $srv['price'],
                        'duration'   => $srv['duration'],
                        'type'       => $srv['type'],
                        'recurrence' => $srv['recurrence'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
            $this->db->transComplete();

            AuthSession::setBusinessField('tenant_id', $newTenantId);
            AuthSession::setBusinessField('company_name', $companyName);
            AuthSession::setBusinessField('slug', $slug);
            AuthSession::setBusinessField('logo', null);
            AuthSession::setBusinessField('primary_color', $primaryColor);
            AuthSession::setBusinessField('secondary_color', $secondaryColor);
            AuthSession::setBusinessField('subscription_status', 'trial');
            AuthSession::setBusinessField('trial_ends_at', $trialEndsAt);

            return redirect()->to('/business/dashboard')
                ->with('success', 'Unidade "' . $companyName . '" criada e ativada com 14 dias grátis!');
        }

        return view('business/companies_new', [
            'segments' => TenantHelper::SEGMENTS,
        ]);
    }

    public function switchCompany()
    {
        $userId = (int) AuthSession::business('user_id');
        $targetTenantId = (int) $this->request->getPost('tenant_id');

        $row = $this->db->table('user_tenants')
            ->select('tenants.*, user_tenants.role as ut_role, user_tenants.employee_role as ut_emp_role')
            ->join('tenants', 'tenants.id = user_tenants.tenant_id')
            ->where('user_tenants.user_id', $userId)
            ->where('user_tenants.tenant_id', $targetTenantId)
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getRow();

        if (!$row) {
            return redirect()->to('/business/companies')->with('error', 'Estabelecimento inválido ou inativo.');
        }

        AuthSession::setBusinessField('tenant_id', (int) $row->id);
        AuthSession::setBusinessField('company_name', (string) $row->company_name);
        AuthSession::setBusinessField('slug', $row->slug);
        AuthSession::setBusinessField('logo', $row->logo);
        AuthSession::setBusinessField('primary_color', $row->primary_color ?: '#4f46e5');
        AuthSession::setBusinessField('secondary_color', $row->secondary_color ?: '#7c3aed');
        AuthSession::setBusinessField('subscription_status', $row->subscription_status ?? 'active');
        AuthSession::setBusinessField('trial_ends_at', $row->trial_ends_at ?? null);
        AuthSession::setBusinessField('role', $row->ut_role);
        AuthSession::setBusinessField('employee_role', $row->ut_emp_role);
        Rbac::clearCache();

        return redirect()->to('/business/dashboard')->with('success', 'Alternado para ' . $row->company_name . '.');
    }

    public function branding()
    {
        $tenantId = $this->tenantId();
        $tenant = $this->db->table('tenants')
            ->where('id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            return redirect()->to('/business/dashboard')->with('error', 'Estabelecimento não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'company_name'  => 'required|min_length[3]|max_length[255]',
                'slug'          => 'required|min_length[3]|max_length[80]',
                'phone'         => 'permit_empty|max_length[30]',
                'address'       => 'permit_empty|max_length[255]',
                'city'          => 'required|min_length[2]|max_length[120]',
                'state'         => 'required|exact_length[2]',
                'latitude'      => 'required|numeric',
                'longitude'     => 'required|numeric',
                'opening_hours' => 'permit_empty|max_length[255]',
                'bio'           => 'permit_empty|max_length[1000]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Verifique os campos obrigatórios (incluindo cidade, UF e localização Latitude/Longitude no mapa).');
            }

            $geo = $this->validateGeoInput();
            if (!$geo['ok']) {
                return redirect()->back()->withInput()->with('error', $geo['error']);
            }

            $slug = TenantHelper::slugify((string) $this->request->getPost('slug'));
            if (!TenantHelper::isSlugAvailable($slug, $tenantId)) {
                return redirect()->back()->withInput()
                    ->with('error', 'O endereço "/' . $slug . '" já está em uso ou é reservado pelo sistema.');
            }

            $primaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('primary_color'), '#4f46e5');
            $secondaryColor = TenantHelper::sanitizeHexColor($this->request->getPost('secondary_color'), '#7c3aed');

            $postedSeg = (string) $this->request->getPost('segment');
            $validSeg = in_array($postedSeg, TenantHelper::validSegmentKeys(), true) ? $postedSeg : ($tenant->segment ?: 'petshop');
            $postedBizType = (string) $this->request->getPost('business_type');
            $validBizType = in_array($postedBizType, ['establishment', 'autonomous'], true) ? $postedBizType : ($tenant->business_type ?? 'establishment');
            $postedMode = (string) $this->request->getPost('service_mode');
            $validMode = in_array($postedMode, ['local', 'home_visit', 'both'], true) ? $postedMode : ($tenant->service_mode ?? 'local');
            $radiusKm = max(1, min(150, (int) ($this->request->getPost('service_radius_km') ?: ($tenant->service_radius_km ?? 10))));
            $hideExact = $this->request->getPost('hide_exact_address') ? 1 : 0;

            $data = [
                'company_name'       => trim((string) $this->request->getPost('company_name')),
                'slug'               => $slug,
                'segment'            => $validSeg,
                'business_type'      => $validBizType,
                'service_mode'       => $validMode,
                'service_radius_km'  => $radiusKm,
                'hide_exact_address' => $hideExact,
                'primary_color'      => $primaryColor,
                'secondary_color'    => $secondaryColor,
                'phone'              => trim((string) $this->request->getPost('phone')) ?: null,
                'instagram'          => TenantHelper::normalizeHandle($this->request->getPost('instagram')),
                'tiktok'             => TenantHelper::normalizeHandle($this->request->getPost('tiktok')),
                'facebook'           => TenantHelper::safeExternalUrl($this->request->getPost('facebook')),
                'website'            => TenantHelper::safeExternalUrl($this->request->getPost('website')),
                'address'            => $geo['address'],
                'city'               => $geo['city'],
                'state'              => $geo['state'],
                'latitude'           => $geo['latitude'],
                'longitude'          => $geo['longitude'],
                'opening_hours'      => trim((string) $this->request->getPost('opening_hours')) ?: null,
                'bio'                => trim((string) $this->request->getPost('bio')) ?: null,
                'updated_at'         => date('Y-m-d H:i:s'),
            ];

            $upload = SecureUpload::storeTenantLogo($this->request->getFile('logo'));
            if (!$upload['ok']) {
                return redirect()->back()->withInput()->with('error', $upload['error']);
            }
            if ($upload['path'] !== null) {
                $data['logo'] = $upload['path'];
            }

            $this->db->table('tenants')->where('id', $tenantId)->update($data);

            AuthSession::setBusinessField('company_name', $data['company_name']);
            AuthSession::setBusinessField('slug', $data['slug']);
            AuthSession::setBusinessField('primary_color', $data['primary_color']);
            AuthSession::setBusinessField('secondary_color', $data['secondary_color']);
            if (isset($data['logo'])) {
                AuthSession::setBusinessField('logo', $data['logo']);
            }

            return redirect()->to('/business/branding')->with('success', 'Identidade visual e página pública atualizadas com sucesso!');
        }

        $gallery = $this->db->table('tenant_photos')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();

        return view('business/branding', [
            'tenant'  => $tenant,
            'gallery' => $gallery,
        ]);
    }

    public function uploadGalleryPhoto()
    {
        $tenantId = $this->tenantId();
        $count = $this->db->table('tenant_photos')->where('tenant_id', $tenantId)->countAllResults();
        if ($count >= 6) {
            return redirect()->to('/business/branding')->with('error', 'Limite de 6 fotos na galeria atingido. Remova uma foto antiga para adicionar outra.');
        }

        $file = $this->request->getFile('gallery_photo');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to('/business/branding')->with('error', 'Selecione uma imagem JPG, PNG ou WEBP.');
        }

        $upload = SecureUpload::storeGalleryPhoto($file);
        if (!$upload['ok'] || $upload['path'] === null) {
            return redirect()->to('/business/branding')->with('error', $upload['error'] ?? 'Erro no upload da foto.');
        }

        $caption = trim((string) $this->request->getPost('caption'));
        $this->db->table('tenant_photos')->insert([
            'tenant_id'  => $tenantId,
            'photo_path' => $upload['path'],
            'caption'    => $caption !== '' ? substr($caption, 0, 180) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/business/branding')->with('success', 'Foto adicionada à galeria da sua página pública!');
    }

    public function deleteGalleryPhoto($id)
    {
        $tenantId = $this->tenantId();
        $photo = $this->db->table('tenant_photos')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if ($photo) {
            $this->db->table('tenant_photos')->where('id', $photo->id)->delete();
            $fileName = basename((string) $photo->photo_path);
            $diskPath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'gallery' . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($diskPath)) {
                @unlink($diskPath);
            }
        }

        return redirect()->to('/business/branding')->with('success', 'Foto removida da galeria.');
    }

    // Dashboard Operacional
    public function dashboard()
    {
        $tenantId = $this->tenantId();
        $userId = (int) AuthSession::business('user_id');

        $tenant = $this->db->table('tenants')->select('segment, company_name')->where('id', $tenantId)->get()->getRow();
        $segment = $tenant->segment ?? 'petshop';

        $layout = \App\Libraries\DashboardWidgetCatalog::getUserLayout($userId, $tenantId, $segment);
        $activeKeys = array_column($layout, 'key');
        $widgetData = \App\Libraries\DashboardWidgetCatalog::loadWidgetData($tenantId, $activeKeys);

        return view('business/dashboard', [
            'layout'     => $layout,
            'catalog'    => \App\Libraries\DashboardWidgetCatalog::WIDGETS,
            'widgetData' => $widgetData,
        ]);
    }

    public function customizeDashboard()
    {
        $tenantId = $this->tenantId();
        $userId = (int) AuthSession::business('user_id');
        $tenant = $this->db->table('tenants')->select('segment')->where('id', $tenantId)->get()->getRow();
        $segment = $tenant->segment ?? 'petshop';

        if ($this->request->getMethod() === 'POST') {
            $layoutJson = (string) $this->request->getPost('layout_json');
            $items = json_decode($layoutJson, true);

            if (!is_array($items) || count($items) === 0) {
                return redirect()->to('/business/dashboard/customize')->with('error', 'Selecione pelo menos 1 widget para o seu dashboard.');
            }

            $saved = \App\Libraries\DashboardWidgetCatalog::saveUserLayout($userId, $tenantId, $items);
            if (!$saved) {
                return redirect()->to('/business/dashboard/customize')->with('error', 'Nenhum widget válido selecionado.');
            }

            return redirect()->to('/business/dashboard')->with('success', 'Seu Dashboard personalizado foi salvo com sucesso!');
        }

        $allowedCatalog = \App\Libraries\DashboardWidgetCatalog::getAllowedCatalog();
        $currentLayout = \App\Libraries\DashboardWidgetCatalog::getUserLayout($userId, $tenantId, $segment);

        return view('business/dashboard_customize', [
            'allowedCatalog' => $allowedCatalog,
            'currentLayout'  => $currentLayout,
            'colLabels'      => \App\Libraries\DashboardWidgetCatalog::COL_LABELS,
            'segmentLabel'   => TenantHelper::SEGMENTS[$segment]['label'] ?? 'Padrão',
        ]);
    }

    public function resetDashboardLayout()
    {
        $tenantId = $this->tenantId();
        $userId = (int) AuthSession::business('user_id');
        \App\Libraries\DashboardWidgetCatalog::resetUserLayout($userId, $tenantId);
        return redirect()->to('/business/dashboard')->with('success', 'Dashboard restaurado para o layout padrão recomendado para o seu perfil!');
    }

    // Employees List
    public function employees()
    {
        $tenantId = $this->tenantId();
        $employees = $this->db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return view('business/employees', [
            'employees' => $employees,
        ]);
    }

    // New Employee (GET / POST)
    public function newEmployee()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            if (!$this->checkUserLimit($tenantId)) {
                return redirect()->to('/business/employees')
                    ->with('error', 'Seu estabelecimento atingiu o limite de usuários do plano atual.');
            }

            $rules = [
                'name'          => 'required|min_length[2]|max_length[255]',
                'email'         => 'required|valid_email|max_length[255]',
                'password'      => 'permit_empty|min_length[6]|max_length[100]',
                'employee_role' => 'required|max_length[100]',
                'status'        => 'required|in_list[active,inactive]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos. Verifique os campos obrigatórios.');
            }

            $email = trim((string) $this->request->getPost('email'));
            if ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Este e-mail já está em uso.');
            }

            $password = (string) $this->request->getPost('password');
            $commissionPct = max(0, min(100, (float) ($this->request->getPost('commission_pct') ?: 0)));
            $data = [
                'tenant_id'      => $tenantId,
                'name'           => trim((string) $this->request->getPost('name')),
                'email'          => $email,
                'password'       => password_hash($password !== '' ? $password : '123456', PASSWORD_BCRYPT),
                'role'           => 'employee',
                'employee_role'  => trim((string) $this->request->getPost('employee_role')),
                'commission_pct' => $commissionPct,
                'status'         => (string) $this->request->getPost('status'),
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ];
            $this->db->transStart();
            $this->db->table('users')->insert($data);
            $newEmpId = (int) $this->db->insertID();
            $this->db->table('user_tenants')->insert([
                'user_id'        => $newEmpId,
                'tenant_id'      => $tenantId,
                'role'           => 'employee',
                'employee_role'  => $data['employee_role'],
                'commission_pct' => $commissionPct,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
            $this->db->transComplete();
            return redirect()->to('/business/employees')->with('success', 'Funcionário cadastrado com sucesso!');
        }

        $customRoles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return view('business/employees_new', [
            'customRoles' => $customRoles,
        ]);
    }

    // Edit Employee (GET / POST)
    public function editEmployee($id)
    {
        $tenantId = $this->tenantId();
        $empId = (int) $id;
        $emp = $this->db->table('users')
            ->where('id', $empId)
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$emp) {
            return redirect()->to('/business/employees')->with('error', 'Funcionário não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'          => 'required|min_length[2]|max_length[255]',
                'email'         => 'required|valid_email|max_length[255]',
                'password'      => 'permit_empty|min_length[6]|max_length[100]',
                'employee_role' => 'required|max_length[100]',
                'status'        => 'required|in_list[active,inactive]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos. Verifique os campos obrigatórios.');
            }

            $email = trim((string) $this->request->getPost('email'));
            if ($this->db->table('users')->where('email', $email)->where('id !=', $empId)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'Este e-mail já está em uso por outro usuário.');
            }

            $commissionPct = max(0, min(100, (float) ($this->request->getPost('commission_pct') ?: 0)));
            $data = [
                'name'           => trim((string) $this->request->getPost('name')),
                'email'          => $email,
                'employee_role'  => trim((string) $this->request->getPost('employee_role')),
                'commission_pct' => $commissionPct,
                'status'         => (string) $this->request->getPost('status'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ];

            $password = (string) $this->request->getPost('password');
            if ($password !== '') {
                $data['password'] = password_hash($password, PASSWORD_BCRYPT);
            }

            $this->db->table('users')
                ->where('id', $empId)
                ->where('tenant_id', $tenantId)
                ->update($data);
            $this->db->table('user_tenants')
                ->where('user_id', $empId)
                ->where('tenant_id', $tenantId)
                ->update([
                    'employee_role'  => $data['employee_role'],
                    'commission_pct' => $commissionPct,
                ]);

            return redirect()->to('/business/employees')->with('success', 'Funcionário atualizado com sucesso!');
        }

        $customRoles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return view('business/employees_edit', [
            'employee'    => $emp,
            'customRoles' => $customRoles,
        ]);
    }

    // Soft-delete Employee (preserves bill_items attribution history)
    public function deleteEmployee($id)
    {
        $tenantId = $this->tenantId();
        $empId = (int) $id;

        if ($empId === (int) AuthSession::business('user_id')) {
            return redirect()->to('/business/employees')->with('error', 'Você não pode excluir o seu próprio usuário.');
        }

        $this->db->table('users')
            ->where('id', $empId)
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->where('deleted_at', null)
            ->update([
                'status'     => 'inactive',
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to('/business/employees')->with('success', 'Funcionário removido com sucesso!');
    }

    // --- ROLES & REAL RBAC PERMISSIONS CRUD ---

    public function roles()
    {
        $tenantId = $this->tenantId();
        $roles = $this->db->table('tenant_roles')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        foreach ($roles as $r) {
            $r->permissions = Rbac::getPermissionsForRole($tenantId, $r->name);
        }

        $defaultRoles = [];
        foreach (Rbac::DEFAULT_ROLES as $key => $meta) {
            $defaultRoles[$key] = [
                'key'         => $key,
                'label'       => $meta['label'],
                'permissions' => Rbac::getPermissionsForRole($tenantId, $key),
            ];
        }

        return view('business/roles', [
            'roles'        => $roles,
            'defaultRoles' => $defaultRoles,
            'allPerms'     => Rbac::PERMISSIONS,
        ]);
    }

    public function newRole()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[2]|max_length[100]',
                'description' => 'permit_empty|max_length[255]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Informe um nome válido para o cargo.');
            }

            $name = trim((string) $this->request->getPost('name'));
            if (isset(Rbac::DEFAULT_ROLES[strtolower($name)])) {
                return redirect()->back()->withInput()->with('error', 'Este nome conflita com um cargo padrão do sistema.');
            }

            $exists = $this->db->table('tenant_roles')
                ->where('tenant_id', $tenantId)
                ->where('name', $name)
                ->where('deleted_at', null)
                ->countAllResults();

            if ($exists > 0) {
                return redirect()->back()->withInput()->with('error', 'Já existe um cargo com este nome.');
            }

            $perms = (array) $this->request->getPost('permissions');

            $this->db->transStart();
            $this->db->table('tenant_roles')->insert([
                'tenant_id'   => $tenantId,
                'name'        => $name,
                'description' => trim((string) $this->request->getPost('description')) ?: null,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            Rbac::savePermissionsForRole($tenantId, $name, $perms);
            $this->db->transComplete();

            return redirect()->to('/business/roles')->with('success', 'Cargo e permissões criados com sucesso!');
        }

        return view('business/roles_new', [
            'allPerms' => Rbac::PERMISSIONS,
        ]);
    }

    public function editRole($id)
    {
        $tenantId = $this->tenantId();
        $roleId = (int) $id;
        $role = $this->db->table('tenant_roles')
            ->where('id', $roleId)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$role) {
            return redirect()->to('/business/roles')->with('error', 'Cargo não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[2]|max_length[100]',
                'description' => 'permit_empty|max_length[255]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Informe um nome válido para o cargo.');
            }

            $newName = trim((string) $this->request->getPost('name'));
            $oldName = $role->name;
            $perms = (array) $this->request->getPost('permissions');

            $this->db->transStart();

            $this->db->table('tenant_roles')
                ->where('id', $roleId)
                ->where('tenant_id', $tenantId)
                ->update([
                    'name'        => $newName,
                    'description' => trim((string) $this->request->getPost('description')) ?: null,
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);

            if ($newName !== $oldName) {
                $this->db->table('users')
                    ->where('tenant_id', $tenantId)
                    ->where('employee_role', $oldName)
                    ->update(['employee_role' => $newName]);

                $this->db->table('role_permissions')
                    ->where('tenant_id', $tenantId)
                    ->where('role_key', $oldName)
                    ->delete();
            }

            Rbac::savePermissionsForRole($tenantId, $newName, $perms);

            $this->db->transComplete();

            return redirect()->to('/business/roles')->with('success', 'Cargo e permissões atualizados com sucesso!');
        }

        return view('business/roles_edit', [
            'role'          => $role,
            'allPerms'      => Rbac::PERMISSIONS,
            'assignedPerms' => Rbac::getPermissionsForRole($tenantId, $role->name),
        ]);
    }

    public function editDefaultRole(string $roleKey)
    {
        if (!isset(Rbac::DEFAULT_ROLES[$roleKey])) {
            return redirect()->to('/business/roles')->with('error', 'Cargo padrão inválido.');
        }

        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $perms = (array) $this->request->getPost('permissions');
            Rbac::savePermissionsForRole($tenantId, $roleKey, $perms);
            return redirect()->to('/business/roles')->with('success', 'Permissões do cargo padrão atualizadas!');
        }

        return view('business/roles_default_edit', [
            'roleKey'       => $roleKey,
            'roleLabel'     => Rbac::DEFAULT_ROLES[$roleKey]['label'],
            'allPerms'      => Rbac::PERMISSIONS,
            'assignedPerms' => Rbac::getPermissionsForRole($tenantId, $roleKey),
        ]);
    }

    public function deleteRole($id)
    {
        $tenantId = $this->tenantId();
        $roleId = (int) $id;
        $role = $this->db->table('tenant_roles')
            ->where('id', $roleId)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if ($role) {
            $this->db->transStart();

            $this->db->table('tenant_roles')
                ->where('id', $roleId)
                ->where('tenant_id', $tenantId)
                ->update(['deleted_at' => date('Y-m-d H:i:s')]);

            $this->db->table('role_permissions')
                ->where('tenant_id', $tenantId)
                ->where('role_key', $role->name)
                ->delete();

            $this->db->table('users')
                ->where('tenant_id', $tenantId)
                ->where('employee_role', $role->name)
                ->update(['employee_role' => null]);

            $this->db->transComplete();

            return redirect()->to('/business/roles')->with('success', 'Cargo excluído com sucesso!');
        }

        return redirect()->to('/business/roles')->with('error', 'Cargo não encontrado.');
    }

    // --- SERVICES CATALOG ---

    public function services()
    {
        $tenantId = $this->tenantId();
        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        return view('business/services', [
            'services' => $services,
        ]);
    }

    public function newService()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[2]|max_length[255]',
                'price'      => 'required|numeric|greater_than_equal_to[0]',
                'duration'   => 'required|integer|greater_than_equal_to[0]',
                'type'       => 'required|in_list[unit,daily]',
                'recurrence' => 'required|in_list[single,monthly]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos. Verifique nome, valor (>= 0) e duração (>= 0).');
            }

            $this->db->table('services')->insert([
                'tenant_id'  => $tenantId,
                'name'       => trim((string) $this->request->getPost('name')),
                'price'      => round((float) $this->request->getPost('price'), 2),
                'duration'   => (int) $this->request->getPost('duration'),
                'type'       => (string) $this->request->getPost('type'),
                'recurrence' => (string) $this->request->getPost('recurrence'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to('/business/services')->with('success', 'Serviço adicionado ao catálogo!');
        }

        return view('business/services_new');
    }

    public function editService($id)
    {
        $tenantId = $this->tenantId();
        $srvId = (int) $id;
        $srv = $this->db->table('services')
            ->where('id', $srvId)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$srv) {
            return redirect()->to('/business/services')->with('error', 'Serviço não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[2]|max_length[255]',
                'price'      => 'required|numeric|greater_than_equal_to[0]',
                'duration'   => 'required|integer|greater_than_equal_to[0]',
                'type'       => 'required|in_list[unit,daily]',
                'recurrence' => 'required|in_list[single,monthly]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos. Verifique nome, valor (>= 0) e duração (>= 0).');
            }

            $this->db->table('services')
                ->where('id', $srvId)
                ->where('tenant_id', $tenantId)
                ->update([
                    'name'       => trim((string) $this->request->getPost('name')),
                    'price'      => round((float) $this->request->getPost('price'), 2),
                    'duration'   => (int) $this->request->getPost('duration'),
                    'type'       => (string) $this->request->getPost('type'),
                    'recurrence' => (string) $this->request->getPost('recurrence'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            return redirect()->to('/business/services')->with('success', 'Serviço atualizado com sucesso!');
        }

        return view('business/services_edit', [
            'service' => $srv,
        ]);
    }

    // Soft-delete Service (never breaks historical bill_items!)
    public function deleteService($id)
    {
        $tenantId = $this->tenantId();
        $srvId = (int) $id;
        $this->db->table('services')
            ->where('id', $srvId)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->update([
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to('/business/services')->with('success', 'Serviço arquivado do catálogo com segurança!');
    }

    // --- CLIENTS (TUTORS) ---

    public function clients()
    {
        $tenantId = $this->tenantId();
        $clients = $this->db->table('clients')
            ->select('clients.*')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()
            ->getResult();

        return view('business/clients', [
            'clients' => $clients,
        ]);
    }

    public function newClient()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'  => 'required|min_length[2]|max_length[255]',
                'email' => 'required|valid_email|max_length[255]',
                'cpf'   => 'required|min_length[11]|max_length[20]',
                'phone' => 'required|min_length[8]|max_length[20]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Preencha corretamente os dados do tutor.');
            }

            $email = trim((string) $this->request->getPost('email'));
            $existingClient = $this->db->table('clients')
                ->where('email', $email)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if ($existingClient) {
                if ($this->isClientLinkedToTenant((int) $existingClient->id, $tenantId)) {
                    return redirect()->back()->withInput()->with('error', 'Este tutor já está vinculado ao seu estabelecimento.');
                }

                // Multi-tenant Passport: link existing tutor + their pets to this establishment
                $this->db->transStart();
                $this->db->table('client_tenants')->insert([
                    'client_id'  => $existingClient->id,
                    'tenant_id'  => $tenantId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $existingPets = $this->db->table('pets')
                    ->where('client_id', $existingClient->id)
                    ->where('deleted_at', null)
                    ->get()
                    ->getResult();

                foreach ($existingPets as $ep) {
                    if (!$this->isPetLinkedToTenant((int) $ep->id, $tenantId)) {
                        $this->db->table('pet_tenants')->insert([
                            'pet_id'     => $ep->id,
                            'tenant_id'  => $tenantId,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
                $this->db->transComplete();

                return redirect()->to('/business/clients')->with('success', 'Tutor já possuía Passaporte Maszkot e foi vinculado ao seu estabelecimento com seus pets!');
            }

            $this->db->transStart();

            $this->db->table('clients')->insert([
                'name'       => trim((string) $this->request->getPost('name')),
                'email'      => $email,
                'cpf'        => trim((string) $this->request->getPost('cpf')),
                'phone'      => trim((string) $this->request->getPost('phone')),
                'password'   => password_hash('123456', PASSWORD_BCRYPT),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $clientId = $this->db->insertID();

            $this->db->table('client_tenants')->insert([
                'client_id'  => $clientId,
                'tenant_id'  => $tenantId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->transComplete();

            return redirect()->to('/business/clients')->with('success', 'Tutor cadastrado e associado com sucesso!');
        }

        return view('business/clients_new');
    }

    public function editClient($id)
    {
        $tenantId = $this->tenantId();
        $clientId = (int) $id;

        if (!$this->isClientLinkedToTenant($clientId, $tenantId)) {
            return redirect()->to('/business/clients')->with('error', 'Acesso negado.');
        }

        $client = $this->db->table('clients')->where('id', $clientId)->where('deleted_at', null)->get()->getRow();
        if (!$client) {
            return redirect()->to('/business/clients')->with('error', 'Tutor não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'     => 'required|min_length[2]|max_length[255]',
                'email'    => 'required|valid_email|max_length[255]',
                'cpf'      => 'required|min_length[11]|max_length[20]',
                'phone'    => 'required|min_length[8]|max_length[20]',
                'password' => 'permit_empty|min_length[6]|max_length[100]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos. Verifique os campos preenchidos.');
            }

            $email = trim((string) $this->request->getPost('email'));
            if ($this->db->table('clients')->where('email', $email)->where('id !=', $clientId)->countAllResults() > 0) {
                return redirect()->back()->withInput()->with('error', 'E-mail já está em uso.');
            }

            $data = [
                'name'       => trim((string) $this->request->getPost('name')),
                'email'      => $email,
                'cpf'        => trim((string) $this->request->getPost('cpf')),
                'phone'      => trim((string) $this->request->getPost('phone')),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $password = (string) $this->request->getPost('password');
            if ($password !== '') {
                $data['password'] = password_hash($password, PASSWORD_BCRYPT);
            }

            $this->db->table('clients')->where('id', $clientId)->update($data);
            return redirect()->to('/business/clients')->with('success', 'Tutor atualizado com sucesso!');
        }

        return view('business/clients_edit', [
            'client' => $client,
        ]);
    }

    // --- PETS (Unified Passport via pet_tenants) ---

    public function pets()
    {
        $tenantId = $this->tenantId();
        $pets = $this->db->table('pets')
            ->select('pets.*, clients.name as tutor_name, pet_tenants.internal_notes')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->orderBy('pets.name', 'ASC')
            ->get()
            ->getResult();

        return view('business/pets', [
            'pets' => $pets,
        ]);
    }

    public function newPet()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            if (!$this->checkPetLimit($tenantId)) {
                return redirect()->to('/business/pets')->with('error', 'Seu estabelecimento atingiu o limite de pets cadastrados do seu plano.');
            }

            $rules = [
                'client_id'            => 'required|is_natural_no_zero',
                'name'                 => 'required|min_length[2]|max_length[255]',
                'breed'                => 'permit_empty|max_length[100]',
                'size'                 => 'required|in_list[small,medium,large]',
                'temperament'          => 'permit_empty|max_length[255]',
                'allergies'            => 'permit_empty|max_length[1000]',
                'medical_restrictions' => 'permit_empty|max_length[1000]',
                'internal_notes'       => 'permit_empty|max_length[1000]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Verifique os dados informados para o pet.');
            }

            $clientId = (int) $this->request->getPost('client_id');

            // IDOR fix: verify client belongs to this tenant
            if (!$this->isClientLinkedToTenant($clientId, $tenantId)) {
                return redirect()->back()->withInput()->with('error', 'Tutor inválido ou não vinculado a este estabelecimento.');
            }

            $upload = SecureUpload::storePetPhoto($this->request->getFile('photo'));
            if (!$upload['ok']) {
                return redirect()->back()->withInput()->with('error', $upload['error']);
            }

            $this->db->transStart();

            $this->db->table('pets')->insert([
                'tenant_id'            => null,
                'client_id'            => $clientId,
                'name'                 => trim((string) $this->request->getPost('name')),
                'breed'                => trim((string) $this->request->getPost('breed')) ?: null,
                'size'                 => (string) $this->request->getPost('size'),
                'temperament'          => trim((string) $this->request->getPost('temperament')) ?: null,
                'medical_restrictions' => trim((string) $this->request->getPost('medical_restrictions')) ?: null,
                'allergies'            => trim((string) $this->request->getPost('allergies')) ?: null,
                'photo'                => $upload['path'],
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
            $petId = (int) $this->db->insertID();

            $this->db->table('pet_tenants')->insert([
                'pet_id'         => $petId,
                'tenant_id'      => $tenantId,
                'internal_notes' => trim((string) $this->request->getPost('internal_notes')) ?: null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            $this->db->transComplete();

            return redirect()->to('/business/pets')->with('success', 'Pet cadastrado com sucesso!');
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()
            ->getResult();

        return view('business/pets_new', [
            'clients' => $clients,
        ]);
    }

    public function editPet($id)
    {
        $tenantId = $this->tenantId();
        $petId = (int) $id;

        $pet = $this->db->table('pets')
            ->select('pets.*, pet_tenants.internal_notes')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->where('pets.id', $petId)
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->get()
            ->getRow();

        if (!$pet) {
            return redirect()->to('/business/pets')->with('error', 'Pet não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'client_id'            => 'required|is_natural_no_zero',
                'name'                 => 'required|min_length[2]|max_length[255]',
                'breed'                => 'permit_empty|max_length[100]',
                'size'                 => 'required|in_list[small,medium,large]',
                'temperament'          => 'permit_empty|max_length[255]',
                'allergies'            => 'permit_empty|max_length[1000]',
                'medical_restrictions' => 'permit_empty|max_length[1000]',
                'internal_notes'       => 'permit_empty|max_length[1000]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Verifique os dados informados.');
            }

            $clientId = (int) $this->request->getPost('client_id');
            if (!$this->isClientLinkedToTenant($clientId, $tenantId)) {
                return redirect()->back()->withInput()->with('error', 'Tutor inválido ou não vinculado a este estabelecimento.');
            }

            $data = [
                'client_id'            => $clientId,
                'name'                 => trim((string) $this->request->getPost('name')),
                'breed'                => trim((string) $this->request->getPost('breed')) ?: null,
                'size'                 => (string) $this->request->getPost('size'),
                'temperament'          => trim((string) $this->request->getPost('temperament')) ?: null,
                'medical_restrictions' => trim((string) $this->request->getPost('medical_restrictions')) ?: null,
                'allergies'            => trim((string) $this->request->getPost('allergies')) ?: null,
                'updated_at'           => date('Y-m-d H:i:s'),
            ];

            $upload = SecureUpload::storePetPhoto($this->request->getFile('photo'));
            if (!$upload['ok']) {
                return redirect()->back()->withInput()->with('error', $upload['error']);
            }
            if ($upload['path'] !== null) {
                $data['photo'] = $upload['path'];
            }

            $this->db->transStart();
            $this->db->table('pets')->where('id', $petId)->update($data);
            $this->db->table('pet_tenants')
                ->where('pet_id', $petId)
                ->where('tenant_id', $tenantId)
                ->update([
                    'internal_notes' => trim((string) $this->request->getPost('internal_notes')) ?: null,
                ]);
            $this->db->transComplete();

            return redirect()->to('/business/pets')->with('success', 'Pet atualizado com sucesso!');
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()
            ->getResult();

        return view('business/pets_edit', [
            'pet'     => $pet,
            'clients' => $clients,
        ]);
    }

    // Unlink Pet from this establishment without destroying global Passport or financial history
    public function deletePet($id)
    {
        $tenantId = $this->tenantId();
        $petId = (int) $id;

        if (!$this->isPetLinkedToTenant($petId, $tenantId)) {
            return redirect()->to('/business/pets')->with('error', 'Pet não encontrado neste estabelecimento.');
        }

        $this->db->table('pet_tenants')
            ->where('pet_id', $petId)
            ->where('tenant_id', $tenantId)
            ->delete();

        return redirect()->to('/business/pets')->with('success', 'Pet desvinculado do estabelecimento com sucesso (histórico preservado).');
    }

    // --- BILLING & COMANDAS ---

    public function billing()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'client_id'    => 'required|is_natural_no_zero',
                'pet_id'       => 'required|is_natural_no_zero',
                'service_id'   => 'required|is_natural_no_zero',
                'employee_id'  => 'permit_empty|is_natural_no_zero',
                'billing_mode' => 'required|in_list[avulsa,mensal]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->to('/business/billing')->with('error', 'Dados de lançamento inválidos.');
            }

            $clientId = (int) $this->request->getPost('client_id');
            $petId = (int) $this->request->getPost('pet_id');
            $serviceId = (int) $this->request->getPost('service_id');
            $employeeId = $this->request->getPost('employee_id') ? (int) $this->request->getPost('employee_id') : null;

            // IDOR fixes: strictly validate client, pet, service, and employee belong to this tenant
            if (!$this->isClientLinkedToTenant($clientId, $tenantId)) {
                return redirect()->to('/business/billing')->with('error', 'Tutor não pertence a este estabelecimento.');
            }

            if (!$this->isPetLinkedToTenant($petId, $tenantId, $clientId)) {
                return redirect()->to('/business/billing')->with('error', 'Pet inválido ou não pertence ao tutor selecionado.');
            }

            $service = $this->db->table('services')
                ->where('id', $serviceId)
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if (!$service) {
                return redirect()->to('/business/billing')->with('error', 'Serviço inválido.');
            }

            if ($employeeId !== null) {
                $validEmp = $this->db->table('users')
                    ->where('id', $employeeId)
                    ->where('tenant_id', $tenantId)
                    ->where('deleted_at', null)
                    ->countAllResults();
                if ($validEmp === 0) {
                    return redirect()->to('/business/billing')->with('error', 'Colaborador inválido.');
                }
            }

            $price = (float) $service->price;
            $billingMode = (string) $this->request->getPost('billing_mode');
            $paymentMethod = in_array($this->request->getPost('payment_method'), ['pix', 'cash', 'credit_card', 'debit_card', 'gateway'], true)
                ? (string) $this->request->getPost('payment_method')
                : 'pix';

            // Compute staff commission automatically if employee assigned
            $commissionPct = 0.00;
            $commissionAmount = 0.00;
            if ($employeeId !== null) {
                $empRow = $this->db->table('users')->select('commission_pct')->where('id', $employeeId)->get()->getRow();
                $commissionPct = $empRow ? (float) ($empRow->commission_pct ?? 0) : 0.00;
                $commissionAmount = round($price * ($commissionPct / 100), 2);
            }

            $now = date('Y-m-d H:i:s');
            $this->db->transStart();

            if ($billingMode === 'avulsa') {
                $this->db->table('bills')->insert([
                    'tenant_id'      => $tenantId,
                    'client_id'      => $clientId,
                    'status'         => 'paid',
                    'payment_method' => $paymentMethod,
                    'paid_at'        => $now,
                    'total_amount'   => $price,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                $billId = (int) $this->db->insertID();

                $this->db->table('bill_items')->insert([
                    'bill_id'           => $billId,
                    'service_id'        => $serviceId,
                    'pet_id'            => $petId,
                    'price'             => $price,
                    'employee_id'       => $employeeId,
                    'commission_pct'    => $commissionPct,
                    'commission_amount' => $commissionAmount,
                    'consumed_at'       => $now,
                ]);

                // Record real cash inflow in cash_movements
                $this->db->table('cash_movements')->insert([
                    'tenant_id'      => $tenantId,
                    'user_id'        => (int) AuthSession::business('user_id'),
                    'bill_id'        => $billId,
                    'type'           => 'in',
                    'category'       => 'Serviço Avulso',
                    'payment_method' => $paymentMethod,
                    'description'    => $service->name . ' (Fatura #' . $billId . ')',
                    'amount'         => $price,
                    'occurred_at'    => $now,
                    'created_at'     => $now,
                ]);

                $msg = 'Serviço Avulso lançado, pago e registrado no Caixa com sucesso!';
                $this->logWhatsappAlert($tenantId, $clientId, $petId, 'checkout', $service->name);
            } else {
                $bill = $this->db->table('bills')
                    ->where('tenant_id', $tenantId)
                    ->where('client_id', $clientId)
                    ->where('status', 'open')
                    ->get()
                    ->getRow();

                if (!$bill) {
                    $this->db->table('bills')->insert([
                        'tenant_id'    => $tenantId,
                        'client_id'    => $clientId,
                        'status'       => 'open',
                        'cycle_start'  => date('Y-m-01'),
                        'cycle_end'    => date('Y-m-t'),
                        'total_amount' => 0.00,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                    $billId = (int) $this->db->insertID();
                } else {
                    $billId = (int) $bill->id;
                }

                $this->db->table('bill_items')->insert([
                    'bill_id'           => $billId,
                    'service_id'        => $serviceId,
                    'pet_id'            => $petId,
                    'price'             => $price,
                    'employee_id'       => $employeeId,
                    'commission_pct'    => $commissionPct,
                    'commission_amount' => $commissionAmount,
                    'consumed_at'       => $now,
                ]);

                $totalData = $this->db->table('bill_items')
                    ->selectSum('price')
                    ->where('bill_id', $billId)
                    ->get()
                    ->getRow();

                $this->db->table('bills')
                    ->where('id', $billId)
                    ->where('tenant_id', $tenantId)
                    ->update([
                        'total_amount' => $totalData->price ?? 0.00,
                        'updated_at'   => $now,
                    ]);

                $msg = 'Serviço lançado na Comanda Aberta do cliente!';
            }

            $this->db->transComplete();
            return redirect()->to('/business/billing')->with('success', $msg);
        }

        $bills = $this->db->table('bills')
            ->select('bills.*, COALESCE(clients.name, bills.customer_name, "Venda Balcão") as tutor_name, clients.phone as tutor_phone')
            ->join('clients', 'clients.id = bills.client_id', 'left')
            ->where('bills.tenant_id', $tenantId)
            ->orderBy('bills.status', 'ASC')
            ->orderBy('bills.id', 'DESC')
            ->get()
            ->getResult();

        $billsWithItems = [];
        foreach ($bills as $b) {
            $items = $this->db->table('bill_items')
                ->select('bill_items.*, COALESCE(services.name, products.name, bill_items.description, "Item") as service_name, COALESCE(pets.name, "Balcão") as pet_name')
                ->join('services', 'services.id = bill_items.service_id', 'left')
                ->join('products', 'products.id = bill_items.product_id', 'left')
                ->join('pets', 'pets.id = bill_items.pet_id', 'left')
                ->where('bill_items.bill_id', $b->id)
                ->get()
                ->getResult();
            $b->items = $items;
            $billsWithItems[] = $b;
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()
            ->getResult();

        $pets = $this->db->table('pets')
            ->select('pets.id, pets.client_id, pets.name, pets.breed')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->orderBy('pets.name', 'ASC')
            ->get()
            ->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $employees = $this->db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('role', 'employee')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $activeGateways = $this->db->table('tenant_payment_gateways')
            ->where('tenant_id', $tenantId)
            ->where('is_active', 1)
            ->get()
            ->getResult();

        return view('business/billing', [
            'bills'          => $billsWithItems,
            'clients'        => $clients,
            'pets'           => $pets,
            'services'       => $services,
            'employees'      => $employees,
            'activeGateways' => $activeGateways,
            'providerMeta'   => PaymentGatewayService::TENANT_PROVIDERS,
        ]);
    }

    public function closeBill($id)
    {
        $tenantId = $this->tenantId();
        $billId = (int) $id;

        $bill = $this->db->table('bills')
            ->where('id', $billId)
            ->where('tenant_id', $tenantId)
            ->where('status', 'open')
            ->get()
            ->getRow();

        if (!$bill) {
            return redirect()->to('/business/billing')->with('error', 'Comanda não encontrada ou já fechada.');
        }

        $this->db->table('bills')
            ->where('id', $billId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status'     => 'closed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->logWhatsappAlert($tenantId, (int) $bill->client_id, null, 'invoice', null);

        return redirect()->to('/business/billing')->with('success', 'Fatura fechada e tutor notificado por e-mail!');
    }

    public function generateBillCheckout($id)
    {
        $tenantId = $this->tenantId();
        $billId = (int) $id;
        $provider = (string) $this->request->getPost('provider');

        $bill = $this->db->table('bills')
            ->where('id', $billId)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['open', 'closed', 'overdue'])
            ->get()
            ->getRow();

        if (!$bill || (float) $bill->total_amount <= 0) {
            return redirect()->to('/business/billing')->with('error', 'Fatura inválida ou zerada.');
        }

        $client = $this->db->table('clients')->where('id', $bill->client_id)->get()->getRow();
        if (!$client) {
            return redirect()->to('/business/billing')->with('error', 'Tutor não encontrado.');
        }

        $res = PaymentGatewayService::createTenantBillCheckout($tenantId, $bill, $client, $provider);
        if (!$res['ok']) {
            return redirect()->to('/business/billing')->with('error', $res['error']);
        }

        $this->logWhatsappAlert($tenantId, (int) $bill->client_id, null, 'payment_link', $res['payment_url']);

        return redirect()->to('/business/billing')
            ->with('success', 'Cobrança gerada via ' . (PaymentGatewayService::TENANT_PROVIDERS[$provider]['name'] ?? $provider) . ' e disponibilizada no Portal do Tutor!');
    }

    public function payBill($id)
    {
        $tenantId = $this->tenantId();
        $billId = (int) $id;
        $paymentMethod = in_array($this->request->getPost('payment_method'), ['pix', 'cash', 'credit_card', 'debit_card', 'gateway'], true)
            ? (string) $this->request->getPost('payment_method')
            : 'pix';

        $bill = $this->db->table('bills')
            ->where('id', $billId)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['closed', 'overdue'])
            ->get()
            ->getRow();

        if (!$bill) {
            return redirect()->to('/business/billing')->with('error', 'Fatura não encontrada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('bills')
            ->where('id', $billId)
            ->where('tenant_id', $tenantId)
            ->update([
                'status'         => 'paid',
                'payment_method' => $paymentMethod,
                'paid_at'        => $now,
                'updated_at'     => $now,
            ]);

        $this->db->table('cash_movements')->insert([
            'tenant_id'      => $tenantId,
            'user_id'        => (int) AuthSession::business('user_id'),
            'bill_id'        => $billId,
            'type'           => 'in',
            'category'       => 'Recebimento de Comanda',
            'payment_method' => $paymentMethod,
            'description'    => 'Quitação Comanda #' . $billId,
            'amount'         => $bill->total_amount,
            'occurred_at'    => $now,
            'created_at'     => $now,
        ]);
        $this->db->transComplete();

        return redirect()->to('/business/billing')->with('success', 'Fatura/Comanda quitada e registrada no Caixa!');
    }

    // --- CHECK-IN / CHECK-OUT ---

    public function checkin()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $petId = (int) $this->request->getPost('pet_id');

            // IDOR fix: verify pet belongs to this tenant
            if ($petId <= 0 || !$this->isPetLinkedToTenant($petId, $tenantId)) {
                return redirect()->to('/business/checkin')->with('error', 'Pet inválido ou não vinculado a este estabelecimento.');
            }

            $active = $this->db->table('checkins')
                ->where('tenant_id', $tenantId)
                ->where('pet_id', $petId)
                ->where('status', 'active')
                ->countAllResults();

            if ($active > 0) {
                return redirect()->to('/business/checkin')->with('error', 'Este pet já está no estabelecimento!');
            }

            $this->db->table('checkins')->insert([
                'tenant_id'    => $tenantId,
                'pet_id'       => $petId,
                'checkin_time' => date('Y-m-d H:i:s'),
                'status'       => 'active',
            ]);

            $pet = $this->db->table('pets')->where('id', $petId)->get()->getRow();
            if ($pet) {
                $this->logWhatsappAlert($tenantId, (int) $pet->client_id, $petId, 'checkin', null);
            }

            return redirect()->to('/business/checkin')->with('success', 'Check-in efetuado com sucesso!');
        }

        $activeCheckins = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name, pets.breed, pets.size, clients.name as tutor_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('checkins.tenant_id', $tenantId)
            ->where('checkins.status', 'active')
            ->get()
            ->getResult();

        $history = $this->db->table('checkins')
            ->select('checkins.*, pets.name as pet_name, clients.name as tutor_name')
            ->join('pets', 'pets.id = checkins.pet_id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('checkins.tenant_id', $tenantId)
            ->where('checkins.status', 'completed')
            ->orderBy('checkins.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResult();

        $checkedInPetIds = $this->db->table('checkins')
            ->select('pet_id')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $ids = array_column($checkedInPetIds, 'pet_id');

        $availablePetsQuery = $this->db->table('pets')
            ->select('pets.*')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null);

        if (count($ids) > 0) {
            $availablePetsQuery->whereNotIn('pets.id', $ids);
        }
        $availablePets = $availablePetsQuery->orderBy('pets.name', 'ASC')->get()->getResult();

        $allLinkedPets = $this->db->table('pets')
            ->select('pets.id, pets.name, pets.breed, clients.name as tutor_name')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->join('clients', 'clients.id = pets.client_id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->orderBy('pets.name', 'ASC')
            ->get()
            ->getResult();

        $recentUpdates = $this->db->table('pet_updates')
            ->select('pet_updates.*, pets.name as pet_name, clients.name as tutor_name, users.name as author_name')
            ->join('pets', 'pets.id = pet_updates.pet_id')
            ->join('clients', 'clients.id = pet_updates.client_id')
            ->join('users', 'users.id = pet_updates.user_id', 'left')
            ->where('pet_updates.tenant_id', $tenantId)
            ->orderBy('pet_updates.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResult();

        return view('business/checkin', [
            'activeCheckins' => $activeCheckins,
            'history'        => $history,
            'availablePets'  => $availablePets,
            'allLinkedPets'  => $allLinkedPets,
            'recentUpdates'  => $recentUpdates,
        ]);
    }

    /**
     * Real-Time Pet Diary Update with optional photo (Hotel, Daycare, Pet Sitter, Dog Walker).
     */
    public function postPetUpdate()
    {
        $tenantId = $this->tenantId();
        $petId = (int) $this->request->getPost('pet_id');
        $mood = (string) $this->request->getPost('mood');
        $message = trim((string) $this->request->getPost('message'));

        if ($petId <= 0 || !$this->isPetLinkedToTenant($petId, $tenantId)) {
            return redirect()->to('/business/checkin')->with('error', 'Selecione um pet válido vinculado à sua conta.');
        }
        if (strlen($message) < 3) {
            return redirect()->to('/business/checkin')->with('error', 'Escreva uma mensagem curta contando como o pet está.');
        }
        if (!array_key_exists($mood, TenantHelper::PET_UPDATE_MOODS)) {
            $mood = 'happy';
        }

        $pet = $this->db->table('pets')->where('id', $petId)->where('deleted_at', null)->get()->getRow();
        if (!$pet) {
            return redirect()->to('/business/checkin')->with('error', 'Pet não encontrado.');
        }

        $upload = SecureUpload::storePetUpdatePhoto($this->request->getFile('photo'));
        if (!$upload['ok']) {
            return redirect()->to('/business/checkin')->with('error', $upload['error']);
        }

        $activeCheckin = $this->db->table('checkins')
            ->where('tenant_id', $tenantId)
            ->where('pet_id', $petId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRow();

        $now = date('Y-m-d H:i:s');
        $this->db->table('pet_updates')->insert([
            'tenant_id'  => $tenantId,
            'pet_id'     => $petId,
            'client_id'  => (int) $pet->client_id,
            'user_id'    => (int) AuthSession::business('user_id'),
            'checkin_id' => $activeCheckin ? (int) $activeCheckin->id : null,
            'mood'       => $mood,
            'message'    => substr($message, 0, 1000),
            'photo_path' => $upload['path'],
            'created_at' => $now,
        ]);

        $moodLabel = TenantHelper::PET_UPDATE_MOODS[$mood]['label'] ?? 'Atualização';
        $companyName = (string) AuthSession::business('company_name');
        NotificationService::notifyClient(
            $tenantId,
            (int) $pet->client_id,
            "Novidade do(a) {$pet->name} ({$moodLabel}) — {$companyName}",
            "Olá! {$companyName} enviou uma atualização ao vivo do(a) {$pet->name}:\n\n\"{$message}\"" . ($upload['path'] ? "\n\nUma foto também foi anexada na Linha do Tempo do seu pet!" : ''),
            'pet_ready',
            rtrim(base_url(), '/') . '/meu-pet/timeline',
            'Ver Foto & Linha do Tempo'
        );

        return redirect()->to('/business/checkin')->with('success', "Atualização do(a) {$pet->name} enviada ao tutor e publicada na Linha do Tempo!");
    }

    public function checkoutPet($id)
    {
        $tenantId = $this->tenantId();
        $checkinId = (int) $id;
        $checkin = $this->db->table('checkins')
            ->where('id', $checkinId)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->getRow();

        if ($checkin) {
            $this->db->table('checkins')
                ->where('id', $checkinId)
                ->where('tenant_id', $tenantId)
                ->update([
                    'checkout_time' => date('Y-m-d H:i:s'),
                    'status'        => 'completed',
                ]);

            $pet = $this->db->table('pets')->where('id', $checkin->pet_id)->get()->getRow();
            if ($pet) {
                $this->logWhatsappAlert($tenantId, (int) $pet->client_id, (int) $checkin->pet_id, 'checkout', null);
            }

            return redirect()->to('/business/checkin')->with('success', 'Check-out efetuado com sucesso!');
        }

        return redirect()->to('/business/checkin')->with('error', 'Registro não encontrado.');
    }

    // --- PHASE 3: APPOINTMENTS, PACKAGES, CASHIER, PAYMENT GATEWAYS & REAL NOTIFICATIONS ---

    public function appointments()
    {
        $tenantId = $this->tenantId();
        $selectedDate = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $filterScope = (string) ($this->request->getGet('scope') ?: 'day');

        $tenant = $this->db->table('tenants')->select('hotel_capacity')->where('id', $tenantId)->get()->getRow();
        $hotelCapacity = (int) ($tenant->hotel_capacity ?? 15);

        $query = $this->db->table('appointments')
            ->select('appointments.*, pets.name as pet_name, clients.name as tutor_name, services.name as service_name, users.name as employee_name')
            ->join('pets', 'pets.id = appointments.pet_id')
            ->join('clients', 'clients.id = appointments.client_id')
            ->join('services', 'services.id = appointments.service_id')
            ->join('users', 'users.id = appointments.employee_id', 'left')
            ->where('appointments.tenant_id', $tenantId);

        if ($filterScope === 'day') {
            $query->where('appointments.start_at <=', $selectedDate . ' 23:59:59')
                  ->where('appointments.end_at >=', $selectedDate . ' 00:00:00');
        } elseif ($filterScope === 'week') {
            $query->where('appointments.start_at >=', date('Y-m-d 00:00:00', strtotime($selectedDate)))
                  ->where('appointments.start_at <=', date('Y-m-d 23:59:59', strtotime($selectedDate . ' +7 days')));
        }

        $appointments = $query->orderBy('appointments.start_at', 'ASC')->get()->getResult();

        // Count hotel/daycare spots occupied on selectedDate
        $occupiedSpots = $this->db->table('appointments')
            ->where('tenant_id', $tenantId)
            ->whereIn('type', ['hotel', 'daycare'])
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where('start_at <=', $selectedDate . ' 23:59:59')
            ->where('end_at >=', $selectedDate . ' 00:00:00')
            ->countAllResults();

        return view('business/appointments', [
            'appointments'  => $appointments,
            'selectedDate'  => $selectedDate,
            'filterScope'   => $filterScope,
            'hotelCapacity' => $hotelCapacity,
            'occupiedSpots' => $occupiedSpots,
        ]);
    }

    public function newAppointment()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'client_id'   => 'required|is_natural_no_zero',
                'pet_id'      => 'required|is_natural_no_zero',
                'service_id'  => 'required|is_natural_no_zero',
                'employee_id' => 'permit_empty|is_natural_no_zero',
                'type'        => 'required|in_list[service,hotel,daycare]',
                'start_at'    => 'required',
                'end_at'      => 'required',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Preencha todos os campos do agendamento.');
            }

            $clientId = (int) $this->request->getPost('client_id');
            $petId = (int) $this->request->getPost('pet_id');
            $serviceId = (int) $this->request->getPost('service_id');
            $employeeId = $this->request->getPost('employee_id') ? (int) $this->request->getPost('employee_id') : null;
            $type = (string) $this->request->getPost('type');
            $startAt = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('start_at')));
            $endAt = date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('end_at')));

            if ($endAt <= $startAt) {
                return redirect()->back()->withInput()->with('error', 'O horário de término deve ser maior que o início.');
            }

            if (!$this->isClientLinkedToTenant($clientId, $tenantId) || !$this->isPetLinkedToTenant($petId, $tenantId, $clientId)) {
                return redirect()->back()->withInput()->with('error', 'Tutor ou pet inválido para este estabelecimento.');
            }

            // Capacity check for hotel/daycare
            if (in_array($type, ['hotel', 'daycare'], true)) {
                $tenant = $this->db->table('tenants')->select('hotel_capacity')->where('id', $tenantId)->get()->getRow();
                $cap = (int) ($tenant->hotel_capacity ?? 15);
                $overlap = $this->db->table('appointments')
                    ->where('tenant_id', $tenantId)
                    ->whereIn('type', ['hotel', 'daycare'])
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->where('start_at <', $endAt)
                    ->where('end_at >', $startAt)
                    ->countAllResults();
                if ($overlap >= $cap) {
                    return redirect()->back()->withInput()->with('error', "Sem vagas disponíveis! Capacidade máxima de {$cap} vagas atingida nesse período.");
                }
            }

            // Professional schedule conflict check
            if ($employeeId !== null && $type === 'service') {
                $conflict = $this->db->table('appointments')
                    ->where('tenant_id', $tenantId)
                    ->where('employee_id', $employeeId)
                    ->whereNotIn('status', ['cancelled', 'completed'])
                    ->where('start_at <', $endAt)
                    ->where('end_at >', $startAt)
                    ->countAllResults();
                if ($conflict > 0) {
                    return redirect()->back()->withInput()->with('error', 'Este profissional já possui outro atendimento agendado nesse horário.');
                }
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('appointments')->insert([
                'tenant_id'   => $tenantId,
                'client_id'   => $clientId,
                'pet_id'      => $petId,
                'service_id'  => $serviceId,
                'employee_id' => $employeeId,
                'type'        => $type,
                'start_at'    => $startAt,
                'end_at'      => $endAt,
                'status'      => 'scheduled',
                'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $this->logWhatsappAlert($tenantId, $clientId, $petId, 'appointment_created', date('d/m/Y H:i', strtotime($startAt)));

            return redirect()->to('/business/appointments?date=' . date('Y-m-d', strtotime($startAt)))
                ->with('success', 'Agendamento confirmado com sucesso!');
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()->getResult();

        $pets = $this->db->table('pets')
            ->select('pets.id, pets.client_id, pets.name, pets.breed')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)
            ->orderBy('pets.name', 'ASC')
            ->get()->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResult();

        $employees = $this->db->table('users')
            ->where('tenant_id', $tenantId)->where('role', 'employee')->where('status', 'active')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResult();

        return view('business/appointments_new', [
            'clients'   => $clients,
            'pets'      => $pets,
            'services'  => $services,
            'employees' => $employees,
        ]);
    }

    public function updateAppointmentStatus($id)
    {
        $tenantId = $this->tenantId();
        $appId = (int) $id;
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, ['scheduled', 'in_progress', 'ready', 'completed', 'cancelled'], true)) {
            return $this->portalBack('/business', '/business/appointments')->with('error', 'Status inválido.');
        }

        $app = $this->db->table('appointments')
            ->where('id', $appId)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$app) {
            return $this->portalBack('/business', '/business/appointments')->with('error', 'Agendamento não encontrado.');
        }

        $this->db->table('appointments')
            ->where('id', $appId)
            ->where('tenant_id', $tenantId)
            ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        if ($status === 'ready') {
            $this->logWhatsappAlert($tenantId, (int) $app->client_id, (int) $app->pet_id, 'pet_ready', null);
        } elseif ($status === 'completed' && !empty($app->client_id)) {
            $companyName = (string) AuthSession::business('company_name');
            $reviewUrl = rtrim(base_url(), '/') . '/meu-pet/reviews';
            NotificationService::notifyClient(
                $tenantId,
                (int) $app->client_id,
                "Como foi o atendimento em {$companyName}?",
                "Olá! O atendimento do seu pet foi concluído com carinho em {$companyName}.\n\nConte para outros tutores como foi sua experiência deixando uma avaliação verificada (1 a 5 estrelas).",
                'review_invite',
                $reviewUrl,
                'Avaliar Atendimento'
            );
        }

        return $this->portalBack('/business', '/business/appointments')->with('success', 'Status do agendamento atualizado!');
    }

    public function updateHotelCapacity()
    {
        $tenantId = $this->tenantId();
        $cap = max(1, min(500, (int) $this->request->getPost('hotel_capacity')));
        $this->db->table('tenants')->where('id', $tenantId)->update([
            'hotel_capacity' => $cap,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/business/appointments')->with('success', "Capacidade de Hotel/Creche atualizada para {$cap} vagas!");
    }

    // --- PACKAGES (SESSION BALANCES) ---

    public function packages()
    {
        $tenantId = $this->tenantId();
        $packages = $this->db->table('client_packages')
            ->select('client_packages.*, clients.name as tutor_name, pets.name as pet_name, services.name as service_name')
            ->join('clients', 'clients.id = client_packages.client_id')
            ->join('pets', 'pets.id = client_packages.pet_id')
            ->join('services', 'services.id = client_packages.service_id')
            ->where('client_packages.tenant_id', $tenantId)
            ->orderBy('client_packages.status', 'ASC')
            ->orderBy('client_packages.id', 'DESC')
            ->get()
            ->getResult();

        return view('business/packages', [
            'packages' => $packages,
        ]);
    }

    public function newPackage()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'client_id'      => 'required|is_natural_no_zero',
                'pet_id'         => 'required|is_natural_no_zero',
                'service_id'     => 'required|is_natural_no_zero',
                'name'           => 'required|min_length[3]|max_length[150]',
                'total_sessions' => 'required|is_natural_no_zero',
                'price_paid'     => 'required|numeric|greater_than_equal_to[0]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos para o pacote.');
            }

            $clientId = (int) $this->request->getPost('client_id');
            $petId = (int) $this->request->getPost('pet_id');
            $serviceId = (int) $this->request->getPost('service_id');

            if (!$this->isClientLinkedToTenant($clientId, $tenantId) || !$this->isPetLinkedToTenant($petId, $tenantId, $clientId)) {
                return redirect()->back()->withInput()->with('error', 'Tutor ou pet inválido.');
            }

            $pricePaid = round((float) $this->request->getPost('price_paid'), 2);
            $paymentMethod = in_array($this->request->getPost('payment_method'), ['pix', 'cash', 'credit_card', 'debit_card', 'gateway'], true)
                ? (string) $this->request->getPost('payment_method')
                : 'pix';
            $now = date('Y-m-d H:i:s');

            $this->db->transStart();
            $this->db->table('client_packages')->insert([
                'tenant_id'      => $tenantId,
                'client_id'      => $clientId,
                'pet_id'         => $petId,
                'service_id'     => $serviceId,
                'name'           => trim((string) $this->request->getPost('name')),
                'total_sessions' => (int) $this->request->getPost('total_sessions'),
                'used_sessions'  => 0,
                'price_paid'     => $pricePaid,
                'expires_at'     => trim((string) $this->request->getPost('expires_at')) ?: null,
                'status'         => 'active',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            if ($pricePaid > 0) {
                $this->db->table('cash_movements')->insert([
                    'tenant_id'      => $tenantId,
                    'user_id'        => (int) AuthSession::business('user_id'),
                    'bill_id'        => null,
                    'type'           => 'in',
                    'category'       => 'Venda de Pacote',
                    'payment_method' => $paymentMethod,
                    'description'    => trim((string) $this->request->getPost('name')),
                    'amount'         => $pricePaid,
                    'occurred_at'    => $now,
                    'created_at'     => $now,
                ]);
            }
            $this->db->transComplete();

            return redirect()->to('/business/packages')->with('success', 'Pacote cadastrado e registrado no Caixa!');
        }

        $clients = $this->db->table('clients')
            ->select('clients.id, clients.name')
            ->join('client_tenants', 'client_tenants.client_id = clients.id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)->orderBy('clients.name', 'ASC')->get()->getResult();

        $pets = $this->db->table('pets')
            ->select('pets.id, pets.client_id, pets.name, pets.breed')
            ->join('pet_tenants', 'pet_tenants.pet_id = pets.id')
            ->where('pet_tenants.tenant_id', $tenantId)
            ->where('pets.deleted_at', null)->orderBy('pets.name', 'ASC')->get()->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResult();

        return view('business/packages_new', [
            'clients'  => $clients,
            'pets'     => $pets,
            'services' => $services,
        ]);
    }

    public function consumePackageSession($id)
    {
        $tenantId = $this->tenantId();
        $pkgId = (int) $id;
        $pkg = $this->db->table('client_packages')
            ->where('id', $pkgId)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->getRow();

        if (!$pkg || (int) $pkg->used_sessions >= (int) $pkg->total_sessions) {
            return redirect()->to('/business/packages')->with('error', 'Pacote esgotado ou inativo.');
        }

        $newUsed = (int) $pkg->used_sessions + 1;
        $newStatus = $newUsed >= (int) $pkg->total_sessions ? 'completed' : 'active';
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('client_packages')->where('id', $pkgId)->update([
            'used_sessions' => $newUsed,
            'status'        => $newStatus,
            'updated_at'    => $now,
        ]);

        // Record R$ 0.00 consumption in timeline so tutor sees exact transparency
        $this->db->table('bills')->insert([
            'tenant_id'      => $tenantId,
            'client_id'      => $pkg->client_id,
            'status'         => 'paid',
            'payment_method' => 'package',
            'paid_at'        => $now,
            'total_amount'   => 0.00,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $billId = (int) $this->db->insertID();

        $this->db->table('bill_items')->insert([
            'bill_id'     => $billId,
            'service_id'  => $pkg->service_id,
            'pet_id'      => $pkg->pet_id,
            'price'       => 0.00,
            'package_id'  => $pkgId,
            'employee_id' => (int) AuthSession::business('user_id'),
            'consumed_at' => $now,
        ]);
        $this->db->transComplete();

        $remaining = (int) $pkg->total_sessions - $newUsed;
        return redirect()->to('/business/packages')
            ->with('success', "Sessão baixada com sucesso! Saldo restante do pacote: {$remaining} de {$pkg->total_sessions}.");
    }

    // --- REAL CASHIER & STAFF COMMISSIONS ---

    public function cashier()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'type'           => 'required|in_list[in,out]',
                'category'       => 'required|max_length[60]',
                'payment_method' => 'required|in_list[pix,cash,credit_card,debit_card,gateway]',
                'description'    => 'required|min_length[2]|max_length[255]',
                'amount'         => 'required|numeric|greater_than[0]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->with('error', 'Dados inválidos no lançamento de caixa.');
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('cash_movements')->insert([
                'tenant_id'      => $tenantId,
                'user_id'        => (int) AuthSession::business('user_id'),
                'type'           => (string) $this->request->getPost('type'),
                'category'       => trim((string) $this->request->getPost('category')),
                'payment_method' => (string) $this->request->getPost('payment_method'),
                'description'    => trim((string) $this->request->getPost('description')),
                'amount'         => round((float) $this->request->getPost('amount'), 2),
                'occurred_at'    => $now,
                'created_at'     => $now,
            ]);

            return redirect()->to('/business/cashier')->with('success', 'Movimentação registrada no caixa!');
        }

        $monthStart = date('Y-m-01 00:00:00');
        $movements = $this->db->table('cash_movements')
            ->select('cash_movements.*, users.name as user_name')
            ->join('users', 'users.id = cash_movements.user_id', 'left')
            ->where('cash_movements.tenant_id', $tenantId)
            ->orderBy('cash_movements.occurred_at', 'DESC')
            ->limit(60)
            ->get()
            ->getResult();

        $inflow = (float) ($this->db->table('cash_movements')->selectSum('amount', 's')->where('tenant_id', $tenantId)->where('type', 'in')->where('occurred_at >=', $monthStart)->get()->getRow()->s ?? 0);
        $outflow = (float) ($this->db->table('cash_movements')->selectSum('amount', 's')->where('tenant_id', $tenantId)->where('type', 'out')->where('occurred_at >=', $monthStart)->get()->getRow()->s ?? 0);

        $byMethod = $this->db->table('cash_movements')
            ->select('payment_method, SUM(amount) as total')
            ->where('tenant_id', $tenantId)
            ->where('type', 'in')
            ->where('occurred_at >=', $monthStart)
            ->groupBy('payment_method')
            ->get()
            ->getResult();

        $commissions = $this->db->table('bill_items')
            ->select('users.name as employee_name, users.commission_pct, COUNT(bill_items.id) as services_count, SUM(bill_items.price) as gross_total, SUM(bill_items.commission_amount) as commission_total')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->join('users', 'users.id = bill_items.employee_id')
            ->where('bills.tenant_id', $tenantId)
            ->where('bill_items.consumed_at >=', $monthStart)
            ->groupBy('users.id')
            ->groupBy('users.name')
            ->groupBy('users.commission_pct')
            ->orderBy('commission_total', 'DESC')
            ->get()
            ->getResult();

        return view('business/cashier', [
            'movements'   => $movements,
            'inflow'      => $inflow,
            'outflow'     => $outflow,
            'balance'     => $inflow - $outflow,
            'byMethod'    => $byMethod,
            'commissions' => $commissions,
        ]);
    }

    // --- MULTI-GATEWAY PAYMENT SETTINGS (BYOK) ---

    public function paymentGateways()
    {
        $tenantId = $this->tenantId();
        $providers = PaymentGatewayService::TENANT_PROVIDERS;

        if ($this->request->getMethod() === 'POST') {
            $provider = (string) $this->request->getPost('provider');
            if (!isset($providers[$provider])) {
                return redirect()->to('/business/payments')->with('error', 'Provedor inválido.');
            }

            $isActive = $this->request->getPost('is_active') ? 1 : 0;
            $env = in_array($this->request->getPost('environment'), ['sandbox', 'production'], true)
                ? (string) $this->request->getPost('environment')
                : 'sandbox';
            $apiKeyPlain = trim((string) $this->request->getPost('api_key'));
            $extra = [];
            if (!empty($providers[$provider]['extra_field'])) {
                $efKey = $providers[$provider]['extra_field']['key'];
                $extra[$efKey] = trim((string) $this->request->getPost($efKey));
            }

            $existing = $this->db->table('tenant_payment_gateways')
                ->where('tenant_id', $tenantId)
                ->where('provider', $provider)
                ->get()
                ->getRow();

            $now = date('Y-m-d H:i:s');
            $data = [
                'is_active'         => $isActive,
                'environment'       => $env,
                'extra_config_json' => json_encode($extra),
                'updated_at'        => $now,
            ];
            if ($apiKeyPlain !== '') {
                $data['api_key_encrypted'] = CryptoHelper::encrypt($apiKeyPlain);
            }

            if ($existing) {
                $this->db->table('tenant_payment_gateways')->where('id', $existing->id)->update($data);
            } else {
                $data['tenant_id'] = $tenantId;
                $data['provider'] = $provider;
                $data['created_at'] = $now;
                $this->db->table('tenant_payment_gateways')->insert($data);
            }

            return redirect()->to('/business/payments')
                ->with('success', 'Configuração do gateway ' . $providers[$provider]['name'] . ' salva com segurança!');
        }

        $rows = $this->db->table('tenant_payment_gateways')->where('tenant_id', $tenantId)->get()->getResult();
        $configured = [];
        foreach ($rows as $r) {
            $plainKey = CryptoHelper::decrypt($r->api_key_encrypted);
            $configured[$r->provider] = [
                'is_active'   => (int) $r->is_active === 1,
                'environment' => $r->environment,
                'has_key'     => !empty($plainKey),
                'masked_key'  => CryptoHelper::mask($plainKey),
                'extra'       => json_decode((string) $r->extra_config_json, true) ?: [],
            ];
        }

        return view('business/payments', [
            'providers'  => $providers,
            'configured' => $configured,
        ]);
    }

    // --- PERSISTENT NOTIFICATION CENTER (EMAIL ACTIVE + EVOLUTION API READY) ---

    private function logWhatsappAlert(int $tenantId, int $clientId, ?int $petId, string $type, ?string $customVal = null): void
    {
        $client = $this->db->table('clients')->where('id', $clientId)->get()->getRow();
        if (!$client) {
            return;
        }

        $petName = '';
        if ($petId) {
            $pet = $this->db->table('pets')->where('id', $petId)->get()->getRow();
            $petName = $pet ? $pet->name : '';
        }

        $tenantName = (string) AuthSession::business('company_name');
        $subject = "Atualização de {$tenantName}";
        $message = '';

        switch ($type) {
            case 'checkin':
                $subject = "{$petName} fez Check-in em {$tenantName}";
                $message = "Olá, {$client->name}! Informamos que {$petName} acabou de fazer CHECK-IN em {$tenantName} às " . date('H:i') . ".";
                break;
            case 'checkout':
                $serviceText = $customVal ?: 'estadia';
                $subject = "{$petName} finalizou {$serviceText} em {$tenantName}";
                $message = "Olá, {$client->name}! O pet {$petName} concluiu o serviço ({$serviceText}) em {$tenantName} às " . date('H:i') . ".";
                break;
            case 'invoice':
                $subject = "Sua fatura em {$tenantName} está fechada";
                $message = "Olá, {$client->name}! Sua fatura consolidada em {$tenantName} foi fechada e já está disponível no Portal do Tutor.";
                break;
            case 'payment_link':
                $subject = "Link de pagamento disponível - {$tenantName}";
                $message = "Olá, {$client->name}! O pagamento da sua fatura em {$tenantName} já está disponível: {$customVal}";
                break;
            case 'appointment_created':
                $subject = "Agendamento confirmado para {$petName} - {$tenantName}";
                $message = "Olá, {$client->name}! Confirmamos o agendamento de {$petName} em {$tenantName} para {$customVal}.";
                break;
            case 'pet_ready':
                $subject = "{$petName} está pronto para retirada! - {$tenantName}";
                $message = "Olá, {$client->name}! {$petName} já finalizou o atendimento em {$tenantName} e está pronto esperando por você!";
                break;
        }

        if ($message !== '') {
            NotificationService::notifyClient($tenantId, $clientId, $subject, $message);
        }
    }

    public function whatsapp()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $emailEnabled = $this->request->getPost('email_enabled') ? 1 : 0;
            $waEnabled = $this->request->getPost('whatsapp_enabled') ? 1 : 0;
            $evoUrl = trim((string) $this->request->getPost('evolution_url'));
            $evoInstance = trim((string) $this->request->getPost('evolution_instance'));
            $evoKey = trim((string) $this->request->getPost('evolution_api_key'));

            $existing = $this->db->table('tenant_notification_settings')->where('tenant_id', $tenantId)->get()->getRow();
            $now = date('Y-m-d H:i:s');
            $data = [
                'email_enabled'      => $emailEnabled,
                'whatsapp_enabled'   => $waEnabled,
                'evolution_url'      => $evoUrl ?: null,
                'evolution_instance' => $evoInstance ?: null,
                'updated_at'         => $now,
            ];
            if ($evoKey !== '') {
                $data['evolution_api_key_encrypted'] = CryptoHelper::encrypt($evoKey);
            }

            if ($existing) {
                $this->db->table('tenant_notification_settings')->where('id', $existing->id)->update($data);
            } else {
                $data['tenant_id'] = $tenantId;
                $data['created_at'] = $now;
                $this->db->table('tenant_notification_settings')->insert($data);
            }

            return redirect()->to('/business/whatsapp')->with('success', 'Configurações de Notificações salvas com sucesso!');
        }

        $settings = $this->db->table('tenant_notification_settings')->where('tenant_id', $tenantId)->get()->getRow();
        $evoPlainKey = $settings ? CryptoHelper::decrypt($settings->evolution_api_key_encrypted) : '';

        $logs = $this->db->table('notification_logs')
            ->select('notification_logs.*, clients.name as tutor_name')
            ->join('clients', 'clients.id = notification_logs.client_id', 'left')
            ->where('notification_logs.tenant_id', $tenantId)
            ->orderBy('notification_logs.id', 'DESC')
            ->limit(40)
            ->get()
            ->getResult();

        return view('business/whatsapp', [
            'logs'          => $logs,
            'settings'      => $settings,
            'hasEvoKey'     => !empty($evoPlainKey),
            'maskedEvoKey'  => CryptoHelper::mask($evoPlainKey),
        ]);
    }

    public function reports()
    {
        $tenantId = $this->tenantId();

        $activeCheckins = $this->db->table('checkins')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->countAllResults();

        $ranking = $this->db->table('bill_items')
            ->select('services.name, COUNT(bill_items.id) as volume, SUM(bill_items.price) as total_revenue')
            ->join('services', 'services.id = bill_items.service_id')
            ->join('bills', 'bills.id = bill_items.bill_id')
            ->where('bills.tenant_id', $tenantId)
            ->groupBy('services.id')
            ->groupBy('services.name')
            ->orderBy('total_revenue', 'DESC')
            ->get()
            ->getResult();

        $overdueBills = $this->db->table('bills')
            ->select('bills.*, clients.name as tutor_name, clients.phone')
            ->join('clients', 'clients.id = bills.client_id')
            ->where('bills.tenant_id', $tenantId)
            ->where('bills.status', 'overdue')
            ->get()
            ->getResult();

        return view('business/reports', [
            'activeCheckins' => $activeCheckins,
            'ranking'        => $ranking,
            'overdueBills'   => $overdueBills,
        ]);
    }

    // --- PHASE 5: INVENTORY (PRODUCTS) & QUICK POS (BALCÃO) ---

    public function products()
    {
        $tenantId = $this->tenantId();
        $products = $this->db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('stock_qty', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $lowStockCount = 0;
        $totalStockValue = 0.0;
        foreach ($products as $p) {
            if ((int) $p->stock_qty <= (int) $p->min_stock) {
                $lowStockCount++;
            }
            $totalStockValue += ((float) $p->sale_price * max(0, (int) $p->stock_qty));
        }

        $recentMovements = $this->db->table('stock_movements')
            ->select('stock_movements.*, products.name as product_name, users.name as user_name')
            ->join('products', 'products.id = stock_movements.product_id')
            ->join('users', 'users.id = stock_movements.user_id', 'left')
            ->where('stock_movements.tenant_id', $tenantId)
            ->orderBy('stock_movements.id', 'DESC')
            ->limit(15)
            ->get()
            ->getResult();

        return view('business/products', [
            'products'        => $products,
            'lowStockCount'   => $lowStockCount,
            'totalStockValue' => $totalStockValue,
            'recentMovements' => $recentMovements,
        ]);
    }

    public function newProduct()
    {
        $tenantId = $this->tenantId();
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[2]|max_length[180]',
                'category'   => 'required|max_length[60]',
                'sale_price' => 'required|numeric|greater_than_equal_to[0]',
                'cost_price' => 'permit_empty|numeric|greater_than_equal_to[0]',
                'stock_qty'  => 'required|integer|greater_than_equal_to[0]',
                'min_stock'  => 'required|integer|greater_than_equal_to[0]',
                'unit'       => 'required|max_length[20]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
            }

            $now = date('Y-m-d H:i:s');
            $qty = (int) $this->request->getPost('stock_qty');
            $cost = (float) ($this->request->getPost('cost_price') ?: 0);

            $this->db->transStart();
            $this->db->table('products')->insert([
                'tenant_id'  => $tenantId,
                'name'       => trim((string) $this->request->getPost('name')),
                'sku'        => trim((string) $this->request->getPost('sku')) ?: null,
                'category'   => trim((string) $this->request->getPost('category')),
                'sale_price' => (float) $this->request->getPost('sale_price'),
                'cost_price' => $cost,
                'stock_qty'  => $qty,
                'min_stock'  => (int) $this->request->getPost('min_stock'),
                'unit'       => trim((string) $this->request->getPost('unit')),
                'active'     => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $productId = (int) $this->db->insertID();

            if ($qty > 0) {
                $this->db->table('stock_movements')->insert([
                    'tenant_id'  => $tenantId,
                    'product_id' => $productId,
                    'type'       => 'in',
                    'quantity'   => $qty,
                    'unit_price' => $cost,
                    'reason'     => 'Estoque inicial no cadastro',
                    'user_id'    => (int) AuthSession::business('user_id'),
                    'created_at' => $now,
                ]);
            }
            $this->db->transComplete();

            return redirect()->to('/business/products')->with('success', 'Produto cadastrado com sucesso!');
        }

        return view('business/products_new');
    }

    public function editProduct($id)
    {
        $tenantId = $this->tenantId();
        $product = $this->db->table('products')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$product) {
            return redirect()->to('/business/products')->with('error', 'Produto não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'       => 'required|min_length[2]|max_length[180]',
                'category'   => 'required|max_length[60]',
                'sale_price' => 'required|numeric|greater_than_equal_to[0]',
                'cost_price' => 'permit_empty|numeric|greater_than_equal_to[0]',
                'min_stock'  => 'required|integer|greater_than_equal_to[0]',
                'unit'       => 'required|max_length[20]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
            }

            $this->db->table('products')->where('id', $product->id)->where('tenant_id', $tenantId)->update([
                'name'       => trim((string) $this->request->getPost('name')),
                'sku'        => trim((string) $this->request->getPost('sku')) ?: null,
                'category'   => trim((string) $this->request->getPost('category')),
                'sale_price' => (float) $this->request->getPost('sale_price'),
                'cost_price' => (float) ($this->request->getPost('cost_price') ?: 0),
                'min_stock'  => (int) $this->request->getPost('min_stock'),
                'unit'       => trim((string) $this->request->getPost('unit')),
                'active'     => $this->request->getPost('active') ? 1 : 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return redirect()->to('/business/products')->with('success', 'Produto atualizado com sucesso!');
        }

        return view('business/products_edit', ['product' => $product]);
    }

    public function adjustStock($id)
    {
        $tenantId = $this->tenantId();
        $product = $this->db->table('products')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$product) {
            return redirect()->to('/business/products')->with('error', 'Produto não encontrado.');
        }

        if ($this->request->getMethod() === 'POST') {
            $type = (string) $this->request->getPost('type');
            $qty = (int) $this->request->getPost('quantity');
            $reason = trim((string) $this->request->getPost('reason')) ?: 'Ajuste manual de estoque';

            if (!in_array($type, ['in', 'out', 'adjustment'], true) || $qty <= 0) {
                return redirect()->back()->withInput()->with('error', 'Informe tipo válido e quantidade maior que zero.');
            }

            $newStock = (int) $product->stock_qty;
            if ($type === 'in') {
                $newStock += $qty;
            } elseif ($type === 'out') {
                if ($qty > $newStock) {
                    return redirect()->back()->withInput()->with('error', 'Quantidade de saída maior que o estoque atual.');
                }
                $newStock -= $qty;
            } else {
                $newStock = $qty;
            }

            $now = date('Y-m-d H:i:s');
            $this->db->transStart();
            $this->db->table('products')->where('id', $product->id)->where('tenant_id', $tenantId)->update([
                'stock_qty'  => $newStock,
                'updated_at' => $now,
            ]);
            $this->db->table('stock_movements')->insert([
                'tenant_id'  => $tenantId,
                'product_id' => $product->id,
                'type'       => $type,
                'quantity'   => $qty,
                'unit_price' => (float) $product->cost_price,
                'reason'     => $reason,
                'user_id'    => (int) AuthSession::business('user_id'),
                'created_at' => $now,
            ]);
            $this->db->transComplete();

            return redirect()->to('/business/products')->with('success', "Estoque de \"{$product->name}\" atualizado para {$newStock} {$product->unit}.");
        }

        return view('business/products_adjust', ['product' => $product]);
    }

    public function deleteProduct($id)
    {
        $tenantId = $this->tenantId();
        $this->db->table('products')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->update(['deleted_at' => date('Y-m-d H:i:s'), 'active' => 0]);

        return redirect()->to('/business/products')->with('success', 'Produto removido do catálogo.');
    }

    /**
     * Quick POS (PDV Rápido de Balcão): sell products & services in 1 step,
     * auto-deduct stock, create paid bill, and record cash movement immediately.
     */
    public function pos()
    {
        $tenantId = $this->tenantId();

        if ($this->request->getMethod() === 'POST') {
            $cartJson = (string) $this->request->getPost('cart_json');
            $cartItems = json_decode($cartJson, true);
            $paymentMethod = (string) $this->request->getPost('payment_method');
            $clientIdRaw = (int) $this->request->getPost('client_id');
            $customerName = trim((string) $this->request->getPost('customer_name'));

            if (!is_array($cartItems) || count($cartItems) === 0) {
                return redirect()->to('/business/pos')->with('error', 'Adicione pelo menos 1 produto ou serviço ao carrinho antes de finalizar.');
            }
            if (!in_array($paymentMethod, ['pix', 'cash', 'credit_card', 'debit_card'], true)) {
                $paymentMethod = 'pix';
            }

            $validClientId = null;
            if ($clientIdRaw > 0 && $this->isClientLinkedToTenant($clientIdRaw, $tenantId)) {
                $validClientId = $clientIdRaw;
                $c = $this->db->table('clients')->where('id', $validClientId)->get()->getRow();
                if ($c && $customerName === '') {
                    $customerName = (string) $c->name;
                }
            }
            if ($customerName === '') {
                $customerName = 'Venda Avulsa (Balcão)';
            }

            $resolvedLines = [];
            $totalAmount = 0.0;

            foreach ($cartItems as $item) {
                $kind = (string) ($item['kind'] ?? '');
                $itemId = (int) ($item['id'] ?? 0);
                $qty = max(1, min(999, (int) ($item['qty'] ?? 1)));

                if ($kind === 'product') {
                    $prod = $this->db->table('products')
                        ->where('id', $itemId)
                        ->where('tenant_id', $tenantId)
                        ->where('deleted_at', null)
                        ->where('active', 1)
                        ->get()
                        ->getRow();
                    if (!$prod) {
                        return redirect()->to('/business/pos')->with('error', 'Produto inválido no carrinho.');
                    }
                    if ((int) $prod->stock_qty < $qty) {
                        return redirect()->to('/business/pos')->with('error', "Estoque insuficiente para \"{$prod->name}\" (disponível: {$prod->stock_qty}).");
                    }
                    $lineTotal = round((float) $prod->sale_price * $qty, 2);
                    $totalAmount += $lineTotal;
                    $resolvedLines[] = [
                        'kind'       => 'product',
                        'product'    => $prod,
                        'qty'        => $qty,
                        'unit_price' => (float) $prod->sale_price,
                        'line_total' => $lineTotal,
                    ];
                } elseif ($kind === 'service') {
                    $srv = $this->db->table('services')
                        ->where('id', $itemId)
                        ->where('tenant_id', $tenantId)
                        ->where('deleted_at', null)
                        ->get()
                        ->getRow();
                    if (!$srv) {
                        return redirect()->to('/business/pos')->with('error', 'Serviço inválido no carrinho.');
                    }
                    $lineTotal = round((float) $srv->price * $qty, 2);
                    $totalAmount += $lineTotal;
                    $resolvedLines[] = [
                        'kind'       => 'service',
                        'service'    => $srv,
                        'qty'        => $qty,
                        'unit_price' => (float) $srv->price,
                        'line_total' => $lineTotal,
                    ];
                }
            }

            if (count($resolvedLines) === 0 || $totalAmount <= 0) {
                return redirect()->to('/business/pos')->with('error', 'Carrinho inválido.');
            }

            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');
            $userId = (int) AuthSession::business('user_id');

            $this->db->transStart();

            $this->db->table('bills')->insert([
                'tenant_id'      => $tenantId,
                'client_id'      => $validClientId,
                'customer_name'  => $customerName,
                'status'         => 'paid',
                'cycle_start'    => $today,
                'cycle_end'      => $today,
                'total_amount'   => $totalAmount,
                'payment_method' => $paymentMethod,
                'paid_at'        => $now,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $billId = (int) $this->db->insertID();

            foreach ($resolvedLines as $line) {
                if ($line['kind'] === 'product') {
                    $prod = $line['product'];
                    $this->db->table('bill_items')->insert([
                        'bill_id'     => $billId,
                        'item_type'   => 'product',
                        'service_id'  => null,
                        'product_id'  => $prod->id,
                        'pet_id'      => null,
                        'price'       => $line['line_total'],
                        'quantity'    => $line['qty'],
                        'description' => $prod->name . ' (x' . $line['qty'] . ')',
                        'consumed_at' => $now,
                    ]);

                    // Deduct stock atomically
                    $this->db->table('products')
                        ->where('id', $prod->id)
                        ->where('tenant_id', $tenantId)
                        ->set('stock_qty', 'stock_qty - ' . (int) $line['qty'], false)
                        ->set('updated_at', $now)
                        ->update();

                    $this->db->table('stock_movements')->insert([
                        'tenant_id'  => $tenantId,
                        'product_id' => $prod->id,
                        'type'       => 'out',
                        'quantity'   => $line['qty'],
                        'unit_price' => $line['unit_price'],
                        'reason'     => 'Venda PDV #' . $billId . ' (' . $customerName . ')',
                        'bill_id'    => $billId,
                        'user_id'    => $userId,
                        'created_at' => $now,
                    ]);
                } else {
                    $srv = $line['service'];
                    $this->db->table('bill_items')->insert([
                        'bill_id'     => $billId,
                        'item_type'   => 'service',
                        'service_id'  => $srv->id,
                        'product_id'  => null,
                        'pet_id'      => null,
                        'price'       => $line['line_total'],
                        'quantity'    => $line['qty'],
                        'description' => $srv->name . ' (x' . $line['qty'] . ')',
                        'consumed_at' => $now,
                    ]);
                }
            }

            // Record Cash Movement
            $this->db->table('cash_movements')->insert([
                'tenant_id'      => $tenantId,
                'user_id'        => $userId,
                'bill_id'        => $billId,
                'type'           => 'in',
                'category'       => 'pdv',
                'payment_method' => $paymentMethod,
                'amount'         => $totalAmount,
                'description'    => 'Venda Balcão PDV #' . $billId . ' - ' . $customerName,
                'occurred_at'    => $now,
                'created_at'     => $now,
            ]);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return redirect()->to('/business/pos')->with('error', 'Erro ao finalizar venda no PDV.');
            }

            return redirect()->to('/business/pos')->with(
                'success',
                'Venda #' . $billId . ' finalizada (R$ ' . number_format($totalAmount, 2, ',', '.') . ')! Estoque baixado e valor lançado no Caixa.'
            );
        }

        $products = $this->db->table('products')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->where('active', 1)
            ->orderBy('category', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $services = $this->db->table('services')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();

        $clients = $this->db->table('client_tenants')
            ->select('clients.id, clients.name, clients.phone')
            ->join('clients', 'clients.id = client_tenants.client_id')
            ->where('client_tenants.tenant_id', $tenantId)
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name', 'ASC')
            ->get()
            ->getResult();

        $todaySales = $this->db->table('cash_movements')
            ->where('tenant_id', $tenantId)
            ->where('category', 'pdv')
            ->where('occurred_at >=', date('Y-m-d 00:00:00'))
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()
            ->getResult();

        return view('business/pos', [
            'products'   => $products,
            'services'   => $services,
            'clients'    => $clients,
            'todaySales' => $todaySales,
        ]);
    }

    // --- PHASE 5: VERIFIED REVIEWS (BUSINESS MANAGEMENT) ---

    public function reviews()
    {
        $tenantId = $this->tenantId();
        $reviews = $this->db->table('reviews')
            ->select('reviews.*, clients.name as tutor_name')
            ->join('clients', 'clients.id = reviews.client_id', 'left')
            ->where('reviews.tenant_id', $tenantId)
            ->orderBy('reviews.created_at', 'DESC')
            ->get()
            ->getResult();

        $count = count($reviews);
        $sum = 0;
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $r) {
            $rt = max(1, min(5, (int) $r->rating));
            $sum += $rt;
            $dist[$rt]++;
        }
        $avg = $count > 0 ? round($sum / $count, 1) : 0.0;

        return view('business/reviews', [
            'reviews' => $reviews,
            'count'   => $count,
            'avg'     => $avg,
            'dist'    => $dist,
        ]);
    }

    public function replyReview($id)
    {
        $tenantId = $this->tenantId();
        $reply = trim((string) $this->request->getPost('reply'));
        if ($reply === '') {
            return redirect()->to('/business/reviews')->with('error', 'Digite uma resposta antes de enviar.');
        }

        $review = $this->db->table('reviews')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$review) {
            return redirect()->to('/business/reviews')->with('error', 'Avaliação não encontrada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('reviews')->where('id', $review->id)->update([
            'reply'      => $reply,
            'replied_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->to('/business/reviews')->with('success', 'Resposta publicada com sucesso na sua página pública!');
    }

    public function reportReview($id)
    {
        $tenantId = $this->tenantId();
        $reason = trim((string) $this->request->getPost('report_reason'));
        if ($reason === '') {
            $reason = 'Conteúdo ofensivo, spam ou calúnia reportado pelo estabelecimento.';
        }

        $review = $this->db->table('reviews')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$review) {
            return redirect()->to('/business/reviews')->with('error', 'Avaliação não encontrada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('reviews')->where('id', $review->id)->update([
            'moderation_status' => 'pending_review',
            'moderation_source' => 'tenant_report',
            'moderation_reason' => 'Reportada pelo estabelecimento: ' . substr($reason, 0, 200),
            'reported_at'       => $now,
            'report_reason'     => substr($reason, 0, 250),
            'updated_at'        => $now,
        ]);

        AuditLogger::log('business', (int) AuthSession::business('user_id'), $tenantId, 'report_review', "Avaliação #{$review->id} reportada para moderação: {$reason}");

        \App\Libraries\SystemAlertService::notifyReviewNeedsModeration(
            (int) $review->id,
            $tenantId,
            (string) AuthSession::business('company_name'),
            (int) $review->rating,
            (string) ($review->comment ?: '(sem comentário)'),
            'Denúncia do estabelecimento: ' . $reason,
            'tenant_report'
        );

        return redirect()->to('/business/reviews')->with('success', 'Avaliação reportada! Ela foi ocultada temporariamente e enviada para análise da moderação Maszkot.');
    }

    // --- PHASE 6: TENANT EMAIL OUTBOX & AUDIT ---

    public function emails()
    {
        $tenantId = $this->tenantId();
        $statusFilter = trim((string) $this->request->getGet('status'));

        $builder = $this->db->table('email_queue')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'DESC');

        if (in_array($statusFilter, ['pending', 'sent', 'failed'], true)) {
            $builder->where('status', $statusFilter);
        }

        $emails = $builder->limit(60)->get()->getResult();

        $counts = [
            'pending' => $this->db->table('email_queue')->where('tenant_id', $tenantId)->where('status', 'pending')->countAllResults(),
            'sent'    => $this->db->table('email_queue')->where('tenant_id', $tenantId)->where('status', 'sent')->countAllResults(),
            'failed'  => $this->db->table('email_queue')->where('tenant_id', $tenantId)->where('status', 'failed')->countAllResults(),
        ];

        return view('business/emails', [
            'emails'       => $emails,
            'counts'       => $counts,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function emailPreview($id)
    {
        $tenantId = $this->tenantId();
        $email = $this->db->table('email_queue')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$email) {
            return redirect()->to('/business/emails')->with('error', 'E-mail não encontrado.');
        }

        return view('business/email_preview', ['email' => $email]);
    }

    public function resendEmail($id)
    {
        $tenantId = $this->tenantId();
        $email = $this->db->table('email_queue')
            ->where('id', (int) $id)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if (!$email) {
            return redirect()->to('/business/emails')->with('error', 'E-mail não encontrado.');
        }

        $this->db->table('email_queue')->where('id', $email->id)->update([
            'status'       => 'pending',
            'attempts'     => 0,
            'last_error'   => null,
            'scheduled_at' => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/business/emails')->with('success', "E-mail #{$email->id} recolocado na fila de envio!");
    }

    // --- PHASE 5: AUTOMATED RETURN REMINDERS ENGINE ---

    public function reminders()
    {
        $tenantId = $this->tenantId();
        $due = ReminderEngine::getDueForTenant($tenantId);

        $history = $this->db->table('return_reminders')
            ->select('return_reminders.*, clients.name as tutor_name, pets.name as pet_name')
            ->join('clients', 'clients.id = return_reminders.client_id', 'left')
            ->join('pets', 'pets.id = return_reminders.pet_id', 'left')
            ->where('return_reminders.tenant_id', $tenantId)
            ->orderBy('return_reminders.id', 'DESC')
            ->limit(25)
            ->get()
            ->getResult();

        return view('business/reminders', [
            'due'     => $due,
            'history' => $history,
        ]);
    }

    public function sendReminder()
    {
        $tenantId = $this->tenantId();
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->get()->getRow();
        if (!$tenant) {
            return redirect()->to('/business/reminders')->with('error', 'Estabelecimento inválido.');
        }

        $petId = (int) $this->request->getPost('pet_id');
        $serviceId = $this->request->getPost('service_id') ? (int) $this->request->getPost('service_id') : null;
        $type = (string) $this->request->getPost('reminder_type');

        $due = ReminderEngine::getDueForTenant($tenantId);
        foreach ($due as $item) {
            if ($item['pet_id'] === $petId && $item['reminder_type'] === $type && $item['service_id'] === $serviceId) {
                ReminderEngine::dispatchReminder($tenant, $item);
                return redirect()->to('/business/reminders')->with('success', "Lembrete de retorno enviado para {$item['tutor_name']} ({$item['pet_name']})!");
            }
        }

        return redirect()->to('/business/reminders')->with('error', 'Lembrete não encontrado ou já enviado recentemente.');
    }

    public function sendAllReminders()
    {
        $tenantId = $this->tenantId();
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->get()->getRow();
        if (!$tenant) {
            return redirect()->to('/business/reminders')->with('error', 'Estabelecimento inválido.');
        }

        $due = ReminderEngine::getDueForTenant($tenantId);
        $count = 0;
        foreach ($due as $item) {
            ReminderEngine::dispatchReminder($tenant, $item);
            $count++;
        }

        if ($count === 0) {
            return redirect()->to('/business/reminders')->with('success', 'Nenhum lembrete pendente no momento.');
        }

        return redirect()->to('/business/reminders')->with('success', "{$count} lembrete(s) de retorno disparado(s) com link de auto-agendamento!");
    }

    // --- INTERACTIVE MANUAL & GUIDED TOUR ---

    public function help()
    {
        $tenantId = $this->tenantId();
        $userId = (int) AuthSession::business('user_id');
        $checklist = \App\Libraries\TourService::getBusinessChecklist($tenantId);
        $doneCount = count(array_filter($checklist, static fn ($c) => $c['done']));
        $dismissed = \App\Libraries\TourService::getDismissedModules('business', $userId);

        return view('business/help', [
            'checklist'      => $checklist,
            'doneCount'      => $doneCount,
            'totalSteps'     => count($checklist),
            'dismissedCount' => count($dismissed),
            'allMuted'       => in_array('*', $dismissed, true),
            'bizSlug'        => AuthSession::business('slug'),
        ]);
    }

    public function dismissTour()
    {
        $userId = (int) AuthSession::business('user_id');
        $body = $this->request->getJSON(true) ?: $this->request->getPost();
        $moduleKey = trim((string) ($body['module_key'] ?? ''));

        if ($moduleKey === '') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'module_key obrigatório.']);
        }

        \App\Libraries\TourService::dismiss('business', $userId, $moduleKey);
        return $this->response->setJSON(['ok' => true, 'module_key' => $moduleKey]);
    }

    public function resetTours()
    {
        $userId = (int) AuthSession::business('user_id');
        \App\Libraries\TourService::reset('business', $userId);
        return redirect()->to('/business/help')->with('success', 'Todos os tutoriais guiados foram reativados! Eles aparecerão novamente ao visitar cada módulo.');
    }
}
