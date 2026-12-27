<?php

namespace App\Controllers;

use App\Libraries\AuthSession;
use App\Libraries\TenantHelper;

class Auth extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function isRateLimited(string $scope, int $limit = 10): bool
    {
        $throttler = \Config\Services::throttler();
        $key = 'login_' . $scope . '_' . md5((string) $this->request->getIPAddress());
        return $throttler->check($key, $limit, MINUTE) === false;
    }

    // Professional SaaS Landing Page (/)
    public function gateway()
    {
        $plans = $this->db->table('plans')->orderBy('price', 'ASC')->get()->getResult();
        $stores = $this->db->table('tenants')
            ->select("tenants.id, tenants.company_name, tenants.slug, tenants.segment, tenants.is_verified, tenants.city, tenants.state, tenants.primary_color, tenants.logo, (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as avg_rating, (SELECT COUNT(*) FROM reviews r WHERE r.tenant_id = tenants.id AND r.moderation_status = 'approved') as reviews_count")
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->where('tenants.slug IS NOT NULL', null, false)
            ->orderBy('tenants.id', 'ASC')
            ->limit(6)
            ->get()
            ->getResult();

        $activeTenantsCount = $this->db->table('tenants')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults();

        $activePetsCount = $this->db->table('pets')
            ->where('deleted_at', null)
            ->countAllResults();

        return view('auth/gateway', [
            'plans'              => $plans,
            'stores'             => $stores,
            'activeTenantsCount' => $activeTenantsCount,
            'activePetsCount'    => $activePetsCount,
            'segments'           => TenantHelper::SEGMENTS,
            'isBusiness'         => AuthSession::isBusiness(),
            'isClient'           => AuthSession::isClient(),
            'businessCompany'    => AuthSession::business('company_name'),
            'clientName'         => AuthSession::client('client_name'),
        ]);
    }

    // Super Admin Login
    public function superAdminLogin()
    {
        if (AuthSession::isSuperAdmin()) {
            return redirect()->to('/super-admin');
        }

        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('superadmin')) {
                return redirect()->to('/super-admin/login')
                    ->with('error', 'Muitas tentativas de login. Aguarde 1 minuto e tente novamente.');
            }

            $email = trim((string) $this->request->getPost('email'));
            $password = (string) $this->request->getPost('password');

            $user = $this->db->table('users')
                ->where('email', $email)
                ->where('role', 'superadmin')
                ->where('status', 'active')
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if ($user && password_verify($password, $user->password)) {
                AuthSession::loginSuperAdmin([
                    'user_id' => $user->id,
                    'name'    => $user->name,
                    'email'   => $user->email,
                ]);
                return redirect()->to('/super-admin');
            }

            return redirect()->to('/super-admin/login')->with('error', 'Credenciais inválidas.');
        }

        return view('auth/super_admin_login');
    }

    public function superAdminLogout()
    {
        AuthSession::logoutSuperAdmin();
        return redirect()->to('/super-admin/login')->with('success', 'Você saiu da Administração Global.');
    }

    // Business Portal Login (supports multi-company via user_tenants)
    public function businessLogin()
    {
        if (AuthSession::isBusiness()) {
            return redirect()->to(AuthSession::business('onboarding_pending') ? '/business/onboarding' : '/business');
        }

        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('business')) {
                return redirect()->to('/business/login')
                    ->with('error', 'Muitas tentativas de login. Aguarde 1 minuto e tente novamente.');
            }

            $email = trim((string) $this->request->getPost('email'));
            $password = (string) $this->request->getPost('password');

            $user = $this->db->table('users')
                ->where('email', $email)
                ->whereIn('role', ['admin', 'employee'])
                ->where('status', 'active')
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if ($user && password_verify($password, $user->password)) {
                // Find first accessible active tenant via user_tenants (fallback to users.tenant_id)
                $tenantRow = $this->db->table('user_tenants')
                    ->select('tenants.*, user_tenants.role as ut_role, user_tenants.employee_role as ut_emp_role')
                    ->join('tenants', 'tenants.id = user_tenants.tenant_id')
                    ->where('user_tenants.user_id', $user->id)
                    ->where('tenants.deleted_at', null)
                    ->orderBy('tenants.status', 'ASC') // 'active' comes first alphabetically
                    ->orderBy('tenants.id', 'ASC')
                    ->get()
                    ->getRow();

                if (!$tenantRow && !empty($user->tenant_id)) {
                    $tenantRow = $this->db->table('tenants')
                        ->where('id', $user->tenant_id)
                        ->where('deleted_at', null)
                        ->get()
                        ->getRow();
                }

                // If user has no company yet (e.g., interrupted onboarding), send straight to onboarding
                if (!$tenantRow) {
                    AuthSession::loginBusiness([
                        'user_id'            => $user->id,
                        'tenant_id'          => null,
                        'name'               => $user->name,
                        'email'              => $user->email,
                        'role'               => $user->role,
                        'onboarding_pending' => true,
                    ]);
                    return redirect()->to('/business/onboarding');
                }

                if ($tenantRow->status !== 'active') {
                    $msg = $tenantRow->status === 'suspended'
                        ? 'Seu estabelecimento está suspenso por pendências financeiras ou fim do trial. Fale com o Administrador.'
                        : 'Seu estabelecimento está inativo.';
                    return redirect()->to('/business/login')->with('error', $msg);
                }

                AuthSession::loginBusiness([
                    'user_id'             => $user->id,
                    'tenant_id'           => $tenantRow->id,
                    'company_name'        => $tenantRow->company_name,
                    'slug'                => $tenantRow->slug,
                    'logo'                => $tenantRow->logo,
                    'primary_color'       => $tenantRow->primary_color ?: '#4f46e5',
                    'secondary_color'     => $tenantRow->secondary_color ?: '#7c3aed',
                    'subscription_status' => $tenantRow->subscription_status ?? 'active',
                    'trial_ends_at'       => $tenantRow->trial_ends_at ?? null,
                    'name'                => $user->name,
                    'email'               => $user->email,
                    'role'                => $tenantRow->ut_role ?? $user->role,
                    'employee_role'       => $tenantRow->ut_emp_role ?? $user->employee_role,
                    'onboarding_pending'  => ((int) ($user->must_set_password ?? 0) === 1),
                ]);

                return redirect()->to(((int) ($user->must_set_password ?? 0) === 1) ? '/business/onboarding' : '/business');
            }

            return redirect()->to('/business/login')->with('error', 'E-mail ou senha incorretos.');
        }

        return view('auth/business_login');
    }

    public function businessLogout()
    {
        AuthSession::logoutBusiness();
        return redirect()->to('/business/login')->with('success', 'Você saiu do Painel do Estabelecimento.');
    }

    /**
     * Step 1 of Frictionless Registration: Name + Email -> sends 6-digit OTP code (14-day Free Trial).
     */
    public function businessRegister()
    {
        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('business_register', 6)) {
                return redirect()->back()->withInput()
                    ->with('error', 'Muitas solicitações em sequência. Aguarde 1 minuto.');
            }

            $rules = [
                'name'  => 'required|min_length[3]|max_length[255]',
                'email' => 'required|valid_email|max_length[255]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $name = trim((string) $this->request->getPost('name'));
            $email = strtolower(trim((string) $this->request->getPost('email')));

            // If email already belongs to a finalized account, direct them to login
            $existing = $this->db->table('users')
                ->where('email', $email)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if ($existing && (int) ($existing->must_set_password ?? 0) === 0 && !empty($existing->tenant_id)) {
                return redirect()->to('/business/login')
                    ->with('error', 'Este e-mail já possui uma conta cadastrada. Faça login abaixo.');
            }

            // Generate cryptographically secure 6-digit OTP
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Invalidate previous unused OTPs for this email
            $this->db->table('auth_otps')
                ->where('email', $email)
                ->where('purpose', 'business_signup')
                ->where('used_at', null)
                ->update(['used_at' => date('Y-m-d H:i:s')]);

            $this->db->table('auth_otps')->insert([
                'email'      => $email,
                'name'       => $name,
                'code_hash'  => password_hash($code, PASSWORD_BCRYPT),
                'purpose'    => 'business_signup',
                'attempts'   => 0,
                'expires_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $sent = TenantHelper::sendOtpEmail($email, $name, $code);
            session()->set('otp_pending_email', $email);
            session()->set('otp_pending_name', $name);

            $flash = 'Enviamos um código de validação de 6 dígitos para ' . $email . '.';
            if (!$sent && ENVIRONMENT !== 'production') {
                // Helpful dev preview when no SMTP server is configured locally
                session()->setFlashdata('dev_otp_code', $code);
                $flash = 'Código de validação gerado! (Ambiente local sem SMTP — veja o código abaixo para testar).';
            }

            return redirect()->to('/business/verify-otp')->with('success', $flash);
        }

        return view('auth/business_register');
    }

    /**
     * Step 2 of Frictionless Registration: Validate 6-digit OTP code -> logs in & sends to Onboarding.
     */
    public function verifyBusinessOtp()
    {
        $pendingEmail = (string) session()->get('otp_pending_email');
        if ($pendingEmail === '') {
            return redirect()->to('/business/register')->with('error', 'Informe seu nome e e-mail para receber o código.');
        }

        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('business_otp_verify', 10)) {
                return redirect()->back()->with('error', 'Muitas tentativas. Aguarde 1 minuto.');
            }

            $code = preg_replace('/\D+/', '', (string) $this->request->getPost('code'));
            if (strlen($code) !== 6) {
                return redirect()->back()->with('error', 'Digite os 6 dígitos do código de validação.');
            }

            $otp = $this->db->table('auth_otps')
                ->where('email', $pendingEmail)
                ->where('purpose', 'business_signup')
                ->where('used_at', null)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRow();

            if (!$otp || strtotime($otp->expires_at) < time()) {
                return redirect()->to('/business/register')
                    ->with('error', 'Código expirado ou inválido. Solicite um novo código.');
            }

            if ((int) $otp->attempts >= 5) {
                $this->db->table('auth_otps')->where('id', $otp->id)->update(['used_at' => date('Y-m-d H:i:s')]);
                return redirect()->to('/business/register')
                    ->with('error', 'Limite de tentativas excedido. Solicite um novo código.');
            }

            if (!password_verify($code, $otp->code_hash)) {
                $this->db->table('auth_otps')->where('id', $otp->id)->update([
                    'attempts' => ((int) $otp->attempts) + 1,
                ]);
                return redirect()->back()->with('error', 'Código incorreto. Tente novamente.');
            }

            // Valid OTP! Mark as used and create/load user with must_set_password = 1
            $this->db->transStart();

            $this->db->table('auth_otps')->where('id', $otp->id)->update([
                'used_at' => date('Y-m-d H:i:s'),
            ]);

            $user = $this->db->table('users')
                ->where('email', $pendingEmail)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if (!$user) {
                $tempPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
                $this->db->table('users')->insert([
                    'tenant_id'         => null,
                    'name'              => $otp->name ?: (string) session()->get('otp_pending_name'),
                    'email'             => $pendingEmail,
                    'password'          => $tempPass,
                    'role'              => 'admin',
                    'employee_role'     => null,
                    'status'            => 'active',
                    'must_set_password' => 1,
                    'created_at'        => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
                $userId = (int) $this->db->insertID();
                $userName = $otp->name ?: (string) session()->get('otp_pending_name');
            } else {
                $userId = (int) $user->id;
                $userName = (string) $user->name;
            }

            $this->db->transComplete();

            session()->remove('otp_pending_email');
            session()->remove('otp_pending_name');

            AuthSession::loginBusiness([
                'user_id'            => $userId,
                'tenant_id'          => null,
                'name'               => $userName,
                'email'              => $pendingEmail,
                'role'               => 'admin',
                'onboarding_pending' => true,
            ]);

            return redirect()->to('/business/onboarding')
                ->with('success', 'E-mail validado! Agora defina sua senha e configure seu estabelecimento para começar seus 14 dias grátis.');
        }

        return view('auth/business_verify_otp', [
            'email'      => $pendingEmail,
            'devOtpCode' => session()->getFlashdata('dev_otp_code'),
        ]);
    }

    // Tutor Portal Login (supports optional ?store=slug linking from public storefront)
    public function clientLogin()
    {
        $storeSlug = trim((string) ($this->request->getGet('store') ?? $this->request->getPost('store_slug') ?? ''));

        if (AuthSession::isClient()) {
            if ($storeSlug !== '') {
                $this->linkClientToStoreBySlug((int) AuthSession::client('client_id'), $storeSlug);
            }
            return redirect()->to('/meu-pet');
        }

        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('client')) {
                return redirect()->to('/meu-pet/login')
                    ->with('error', 'Muitas tentativas de login. Aguarde 1 minuto e tente novamente.');
            }

            $email = trim((string) $this->request->getPost('email'));
            $password = (string) $this->request->getPost('password');

            $client = $this->db->table('clients')
                ->where('email', $email)
                ->where('deleted_at', null)
                ->get()
                ->getRow();

            if ($client && password_verify($password, $client->password)) {
                $linkedStore = null;
                if ($storeSlug !== '') {
                    $linkedStore = $this->linkClientToStoreBySlug((int) $client->id, $storeSlug);
                }

                $mappings = $this->db->table('client_tenants')
                    ->select('client_tenants.tenant_id, tenants.company_name, tenants.slug, tenants.logo, tenants.primary_color, tenants.secondary_color')
                    ->join('tenants', 'tenants.id = client_tenants.tenant_id')
                    ->where('client_tenants.client_id', $client->id)
                    ->where('tenants.status', 'active')
                    ->where('tenants.deleted_at', null)
                    ->get()
                    ->getResult();

                $selected = $linkedStore ?? ($mappings[0] ?? null);

                AuthSession::loginClient([
                    'client_id'              => $client->id,
                    'client_name'            => $client->name,
                    'client_email'           => $client->email,
                    'active_tenant_id'       => $selected ? (int) ($selected->tenant_id ?? $selected->id) : null,
                    'active_company_name'    => $selected ? (string) $selected->company_name : null,
                    'active_slug'            => $selected ? ($selected->slug ?? null) : null,
                    'active_logo'            => $selected ? ($selected->logo ?? null) : null,
                    'active_primary_color'   => $selected ? ($selected->primary_color ?: '#f43f5e') : '#f43f5e',
                    'active_secondary_color' => $selected ? ($selected->secondary_color ?: '#db2777') : '#db2777',
                ]);

                $redirect = trim((string) ($this->request->getPost('redirect') ?? $this->request->getGet('redirect') ?? ''));
                if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
                    return redirect()->to($redirect);
                }

                return redirect()->to('/meu-pet');
            }

            $redirect = trim((string) ($this->request->getPost('redirect') ?? $this->request->getGet('redirect') ?? ''));
            $qs = [];
            if ($storeSlug !== '') $qs['store'] = $storeSlug;
            if ($redirect !== '') $qs['redirect'] = $redirect;
            return redirect()->to('/meu-pet/login' . (count($qs) ? '?' . http_build_query($qs) : ''))
                ->with('error', 'Credenciais inválidas.');
        }

        $store = $storeSlug !== '' ? $this->findActiveStoreBySlug($storeSlug) : null;
        $redirect = trim((string) $this->request->getGet('redirect'));
        return view('auth/client_login', ['store' => $store, 'redirect' => $redirect]);
    }

    public function clientLogout()
    {
        AuthSession::logoutClient();
        return redirect()->to('/meu-pet/login')->with('success', 'Você saiu do Portal do Tutor.');
    }

    // Tutor Portal Self-Registration (optional ?store=slug links automatically to that storefront)
    public function clientRegister()
    {
        $storeSlug = trim((string) ($this->request->getGet('store') ?? $this->request->getPost('store_slug') ?? ''));
        $store = $storeSlug !== '' ? $this->findActiveStoreBySlug($storeSlug) : null;

        if ($this->request->getMethod() === 'POST') {
            if ($this->isRateLimited('client_register')) {
                return redirect()->back()->withInput()
                    ->with('error', 'Muitas tentativas em sequência. Aguarde 1 minuto.');
            }

            $rules = [
                'name'     => 'required|min_length[3]|max_length[255]',
                'email'    => 'required|valid_email|max_length[255]|is_unique[clients.email]',
                'password' => 'required|min_length[6]|max_length[100]',
                'phone'    => 'required|min_length[8]|max_length[20]',
                'cpf'      => 'required|min_length[11]|max_length[20]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $this->db->transStart();
            $this->db->table('clients')->insert([
                'name'       => trim((string) $this->request->getPost('name')),
                'email'      => strtolower(trim((string) $this->request->getPost('email'))),
                'password'   => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
                'cpf'        => trim((string) $this->request->getPost('cpf')),
                'phone'      => trim((string) $this->request->getPost('phone')),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $clientId = (int) $this->db->insertID();

            if ($store) {
                $this->db->table('client_tenants')->insert([
                    'client_id'  => $clientId,
                    'tenant_id'  => $store->id,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return redirect()->back()->withInput()->with('error', 'Erro no cadastro de Tutor.');
            }

            $msg = $store
                ? 'Cadastro realizado e vinculado a ' . $store->company_name . '! Faça login abaixo.'
                : 'Cadastro realizado com sucesso! Faça login para montar o Passaporte do seu Pet.';

            return redirect()->to('/meu-pet/login' . ($store ? '?store=' . urlencode($store->slug) : ''))
                ->with('success', $msg);
        }

        return view('auth/client_register', ['store' => $store]);
    }

    private function findActiveStoreBySlug(string $slug)
    {
        return $this->db->table('tenants')
            ->where('slug', strtolower($slug))
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();
    }

    private function linkClientToStoreBySlug(int $clientId, string $slug)
    {
        $store = $this->findActiveStoreBySlug($slug);
        if (!$store) {
            return null;
        }

        $exists = $this->db->table('client_tenants')
            ->where('client_id', $clientId)
            ->where('tenant_id', $store->id)
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('client_tenants')->insert([
                'client_id'  => $clientId,
                'tenant_id'  => $store->id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // Also link tutor's existing pets to this store
        $pets = $this->db->table('pets')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->get()
            ->getResult();

        foreach ($pets as $pet) {
            $pExists = $this->db->table('pet_tenants')
                ->where('pet_id', $pet->id)
                ->where('tenant_id', $store->id)
                ->countAllResults();
            if ($pExists === 0) {
                $this->db->table('pet_tenants')->insert([
                    'pet_id'     => $pet->id,
                    'tenant_id'  => $store->id,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return $store;
    }

    public function logout()
    {
        AuthSession::logoutSuperAdmin();
        AuthSession::logoutBusiness();
        AuthSession::logoutClient();
        return redirect()->to('/')->with('success', 'Todas as sessões foram encerradas.');
    }
}
