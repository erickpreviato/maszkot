<?php

namespace App\Controllers;

use App\Libraries\AuditLogger;
use App\Libraries\AuthSession;
use App\Libraries\CryptoHelper;
use App\Libraries\EmailQueueService;
use App\Libraries\PaymentGatewayService;

class SuperAdmin extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function adminId(): int
    {
        return (int) AuthSession::superAdmin('user_id');
    }

    // Real-Data SaaS Dashboard (Zero hardcoded mocks)
    public function dashboard()
    {
        $totalTenants = $this->db->table('tenants')->where('deleted_at', null)->countAllResults();
        $activeTenantsCount = $this->db->table('tenants')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults();
        $trialTenantsCount = $this->db->table('tenants')
            ->where('subscription_status', 'trial')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults();
        $paidTenantsCount = $this->db->table('tenants')
            ->where('subscription_status', 'active')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults();

        $mrrData = $this->db->table('tenants')
            ->selectSum('plans.price', 'mrr')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'active')
            ->where('tenants.subscription_status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getRow();
        $mrr = (float) ($mrrData->mrr ?? 0.00);

        $newTenantsThisMonth = $this->db->table('tenants')
            ->where('deleted_at', null)
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();

        $suspendedCount = $this->db->table('tenants')
            ->whereIn('status', ['suspended', 'inactive'])
            ->where('deleted_at', null)
            ->countAllResults();
        $churnPct = $totalTenants > 0 ? number_format(($suspendedCount / $totalTenants) * 100, 1, ',', '.') . '%' : '0,0%';
        $conversionPct = ($paidTenantsCount + $trialTenantsCount) > 0
            ? number_format(($paidTenantsCount / ($paidTenantsCount + $trialTenantsCount)) * 100, 1, ',', '.') . '%'
            : '0,0%';

        // Real monthly revenue curve (last 6 months from saas_invoices paid + current MRR)
        $chartLabels = [];
        $chartValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01 00:00:00', strtotime("-{$i} months"));
            $monthEnd = date('Y-m-t 23:59:59', strtotime("-{$i} months"));
            $chartLabels[] = date('m/Y', strtotime("-{$i} months"));

            $invSum = $this->db->table('saas_invoices')
                ->selectSum('amount', 'total')
                ->where('status', 'paid')
                ->where('paid_at >=', $monthStart)
                ->where('paid_at <=', $monthEnd)
                ->get()
                ->getRow();
            $val = (float) ($invSum->total ?? 0);
            if ($i === 0 && $val === 0.0) {
                $val = $mrr;
            }
            $chartValues[] = $val;
        }

        $totalPetsPlatform = $this->db->table('pets')->where('deleted_at', null)->countAllResults();
        $totalAppointments = $this->db->table('appointments')->countAllResults();
        $asaasConfigured = $this->db->table('saas_settings')
            ->where('setting_key', 'asaas_api_key_encrypted')
            ->where('setting_value IS NOT NULL', null, false)
            ->where('setting_value !=', '')
            ->countAllResults() > 0;

        $servers = [
            ['name' => 'Gateway SaaS (Asaas)', 'status' => $asaasConfigured ? 'Conectado' : 'Modo Local', 'class' => $asaasConfigured ? 'success' : 'warning'],
            ['name' => 'Pets no Passaporte Global', 'status' => $totalPetsPlatform . ' ativos', 'class' => 'primary'],
            ['name' => 'Agendamentos Totais', 'status' => $totalAppointments . ' registros', 'class' => 'info'],
            ['name' => 'Conversão Trial → Pago', 'status' => $conversionPct, 'class' => 'success'],
        ];

        $recentTenants = $this->db->table('tenants')
            ->select('tenants.*, plans.name as plan_name')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->where('tenants.deleted_at', null)
            ->orderBy('tenants.id', 'DESC')
            ->limit(6)
            ->get()
            ->getResult();

        return view('super_admin/dashboard', [
            'totalTenants'        => $totalTenants,
            'activeTenantsCount'  => $activeTenantsCount,
            'trialTenantsCount'   => $trialTenantsCount,
            'mrr'                 => $mrr,
            'churnRate'           => $churnPct,
            'newTenantsThisMonth' => $newTenantsThisMonth,
            'servers'             => $servers,
            'recentTenants'       => $recentTenants,
            'chartLabels'         => $chartLabels,
            'chartValues'         => $chartValues,
        ]);
    }

    // Tenant Management List
    public function tenants()
    {
        $tenants = $this->db->table('tenants')
            ->select('tenants.*, plans.name as plan_name, plans.price as plan_price')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->where('tenants.deleted_at', null)
            ->orderBy('tenants.id', 'DESC')
            ->get()
            ->getResult();

        return view('super_admin/tenants', [
            'tenants' => $tenants,
        ]);
    }

    // 360-degree Tenant Detail (Health Score, Invoices, Trial Extension, Impersonation, Asaas Billing)
    public function tenantDetail($id)
    {
        $tenantId = (int) $id;
        $tenant = $this->db->table('tenants')
            ->select('tenants.*, plans.name as plan_name, plans.price as plan_price')
            ->join('plans', 'plans.id = tenants.plan_id', 'left')
            ->where('tenants.id', $tenantId)
            ->where('tenants.deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
        }

        $petsCount = $this->db->table('pet_tenants')->where('tenant_id', $tenantId)->countAllResults();
        $clientsCount = $this->db->table('client_tenants')->where('tenant_id', $tenantId)->countAllResults();
        $usersCount = $this->db->table('user_tenants')->where('tenant_id', $tenantId)->countAllResults();
        $monthBills = $this->db->table('bills')
            ->where('tenant_id', $tenantId)
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();
        $monthAppointments = $this->db->table('appointments')
            ->where('tenant_id', $tenantId)
            ->where('created_at >=', date('Y-m-01 00:00:00'))
            ->countAllResults();

        // Simple practical Health Score (0-100)
        $healthScore = min(100, ($petsCount > 0 ? 25 : 0) + ($clientsCount > 0 ? 20 : 0) + ($monthBills > 0 ? 30 : 0) + ($monthAppointments > 0 ? 15 : 0) + ($tenant->status === 'active' ? 10 : 0));

        $invoices = $this->db->table('saas_invoices')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResult();

        $owner = $this->db->table('user_tenants')
            ->select('users.id, users.name, users.email')
            ->join('users', 'users.id = user_tenants.user_id')
            ->where('user_tenants.tenant_id', $tenantId)
            ->where('user_tenants.role', 'admin')
            ->where('users.deleted_at', null)
            ->get()
            ->getRow();

        return view('super_admin/tenant_detail', [
            'tenant'            => $tenant,
            'owner'             => $owner,
            'petsCount'         => $petsCount,
            'clientsCount'      => $clientsCount,
            'usersCount'        => $usersCount,
            'monthBills'        => $monthBills,
            'monthAppointments' => $monthAppointments,
            'healthScore'       => $healthScore,
            'invoices'          => $invoices,
        ]);
    }

    // Extend Trial (+7 or +14 days)
    public function extendTrial($id)
    {
        $tenantId = (int) $id;
        $days = (int) ($this->request->getPost('days') ?: 14);
        if (!in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }

        $tenant = $this->db->table('tenants')->where('id', $tenantId)->where('deleted_at', null)->get()->getRow();
        if (!$tenant) {
            return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
        }

        $baseTime = (!empty($tenant->trial_ends_at) && strtotime($tenant->trial_ends_at) > time())
            ? strtotime($tenant->trial_ends_at)
            : time();
        $newEnd = date('Y-m-d H:i:s', strtotime("+{$days} days", $baseTime));

        $this->db->table('tenants')->where('id', $tenantId)->update([
            'status'              => 'active',
            'subscription_status' => 'trial',
            'trial_ends_at'       => $newEnd,
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        AuditLogger::log('superadmin', $this->adminId(), $tenantId, 'extend_trial', "Trial estendido em +{$days} dias até {$newEnd}.");

        return redirect()->to('/super-admin/tenants/' . $tenantId)
            ->with('success', "Trial estendido em +{$days} dias com sucesso!");
    }

    // Emit Asaas Charge for a Tenant
    public function chargeTenantAsaas($id)
    {
        $tenantId = (int) $id;
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->where('deleted_at', null)->get()->getRow();
        if (!$tenant) {
            return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
        }

        $plan = $tenant->plan_id ? $this->db->table('plans')->where('id', $tenant->plan_id)->get()->getRow() : null;
        $amount = (float) ($this->request->getPost('amount') ?: ($plan->price ?? 99.00));
        $dueDate = (string) ($this->request->getPost('due_date') ?: date('Y-m-d', strtotime('+5 days')));
        $description = trim((string) ($this->request->getPost('description') ?: ('Mensalidade Maszkot - ' . ($plan->name ?? 'Assinatura'))));

        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Informe um valor maior que zero.');
        }

        $res = PaymentGatewayService::createSaasAsaasInvoice($tenant, $plan, $amount, $dueDate, $description);
        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['error']);
        }

        AuditLogger::log('superadmin', $this->adminId(), $tenantId, 'emit_asaas_invoice', "Fatura #{$res['invoice_id']} (R$ {$amount}) gerada via Asaas.");

        return redirect()->to('/super-admin/tenants/' . $tenantId)->with('success', $res['message']);
    }

    // Impersonation ("Acessar como Cliente" com auditoria completa — mantém sessão Super Admin intacta!)
    public function impersonateTenant($id)
    {
        $tenantId = (int) $id;
        $tenant = $this->db->table('tenants')
            ->where('id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant || $tenant->status !== 'active') {
            return redirect()->back()->with('error', 'Só é possível acessar estabelecimentos ativos.');
        }

        $owner = $this->db->table('user_tenants')
            ->select('users.*')
            ->join('users', 'users.id = user_tenants.user_id')
            ->where('user_tenants.tenant_id', $tenantId)
            ->where('user_tenants.role', 'admin')
            ->where('users.deleted_at', null)
            ->get()
            ->getRow();

        if (!$owner) {
            return redirect()->back()->with('error', 'Este estabelecimento não possui administrador ativo vinculado.');
        }

        AuthSession::loginBusiness([
            'user_id'             => $owner->id,
            'tenant_id'           => $tenant->id,
            'company_name'        => $tenant->company_name,
            'slug'                => $tenant->slug,
            'logo'                => $tenant->logo,
            'primary_color'       => $tenant->primary_color ?: '#4f46e5',
            'secondary_color'     => $tenant->secondary_color ?: '#7c3aed',
            'subscription_status' => $tenant->subscription_status ?? 'active',
            'trial_ends_at'       => $tenant->trial_ends_at ?? null,
            'name'                => $owner->name . ' [Suporte SA]',
            'email'               => $owner->email,
            'role'                => 'admin',
            'employee_role'       => null,
            'onboarding_pending'  => false,
        ]);

        AuditLogger::log('superadmin', $this->adminId(), $tenantId, 'impersonate_tenant', "Super Admin acessou o painel de {$tenant->company_name} como suporte.");

        return redirect()->to('/business/dashboard')
            ->with('success', 'Modo Suporte (Impersonation) ativado para ' . $tenant->company_name . '. Sua sessão de Super Admin permanece ativa.');
    }

    // Toggle active/suspended
    public function toggleTenant($id)
    {
        $tenantId = (int) $id;
        $tenant = $this->db->table('tenants')
            ->where('id', $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if ($tenant) {
            $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
            $newSubStatus = $newStatus === 'active' ? 'active' : 'suspended';
            $this->db->table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'status'              => $newStatus,
                    'subscription_status' => $newSubStatus,
                    'updated_at'          => date('Y-m-d H:i:s'),
                ]);

            AuditLogger::log('superadmin', $this->adminId(), $tenantId, 'toggle_tenant_status', "Status alterado para {$newStatus}.");

            $msg = $newStatus === 'active'
                ? 'Estabelecimento ativado com sucesso!'
                : 'Estabelecimento suspenso/bloqueado por inadimplência!';
            return $this->portalBack('/super-admin', '/super-admin/tenants')->with('success', $msg);
        }

        return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
    }

    public function toggleVerifyTenant($id)
    {
        $tenantId = (int) $id;
        $tenant = $this->db->table('tenants')->where('id', $tenantId)->where('deleted_at', null)->get()->getRow();
        if (!$tenant) {
            return redirect()->to('/super-admin/tenants')->with('error', 'Estabelecimento não encontrado.');
        }

        $newVerified = ((int) ($tenant->is_verified ?? 0) === 1) ? 0 : 1;
        $note = trim((string) $this->request->getPost('verification_note'));
        if ($newVerified === 1 && $note === '') {
            $note = 'Documentação e perfil verificados pela equipe Maszkot';
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tenants')->where('id', $tenantId)->update([
            'is_verified'       => $newVerified,
            'verified_at'       => $newVerified === 1 ? $now : null,
            'verification_note' => $newVerified === 1 ? substr($note, 0, 180) : null,
            'updated_at'        => $now,
        ]);

        $msg = $newVerified === 1
            ? "Selo 'Parceiro Verificado' concedido para {$tenant->company_name}!"
            : "Selo 'Parceiro Verificado' removido de {$tenant->company_name}.";

        AuditLogger::log('superadmin', $this->adminId(), $tenantId, $newVerified === 1 ? 'verify_tenant' : 'unverify_tenant', $msg);

        return $this->portalBack('/super-admin', '/super-admin/tenants/' . $tenantId)->with('success', $msg);
    }

    // Plans CRUD
    public function plans()
    {
        $plans = $this->db->table('plans')->get()->getResult();
        return view('super_admin/plans', ['plans' => $plans]);
    }

    public function newPlan()
    {
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[2]|max_length[100]',
                'price'       => 'required|numeric|greater_than_equal_to[0]',
                'limit_pets'  => 'required|integer|greater_than_equal_to[0]',
                'limit_users' => 'required|integer|greater_than_equal_to[0]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos.');
            }
            $this->db->table('plans')->insert([
                'name'        => trim((string) $this->request->getPost('name')),
                'price'       => round((float) $this->request->getPost('price'), 2),
                'limit_pets'  => (int) $this->request->getPost('limit_pets'),
                'limit_users' => (int) $this->request->getPost('limit_users'),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to('/super-admin/plans')->with('success', 'Plano criado com sucesso!');
        }
        return view('super_admin/plans_new');
    }

    public function editPlan($id)
    {
        $planId = (int) $id;
        $plan = $this->db->table('plans')->where('id', $planId)->get()->getRow();
        if (!$plan) {
            return redirect()->to('/super-admin/plans')->with('error', 'Plano não encontrado.');
        }
        if ($this->request->getMethod() === 'POST') {
            $rules = [
                'name'        => 'required|min_length[2]|max_length[100]',
                'price'       => 'required|numeric|greater_than_equal_to[0]',
                'limit_pets'  => 'required|integer|greater_than_equal_to[0]',
                'limit_users' => 'required|integer|greater_than_equal_to[0]',
            ];
            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('error', 'Dados inválidos.');
            }
            $this->db->table('plans')->where('id', $planId)->update([
                'name'        => trim((string) $this->request->getPost('name')),
                'price'       => round((float) $this->request->getPost('price'), 2),
                'limit_pets'  => (int) $this->request->getPost('limit_pets'),
                'limit_users' => (int) $this->request->getPost('limit_users'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
            return redirect()->to('/super-admin/plans')->with('success', 'Plano atualizado com sucesso!');
        }
        return view('super_admin/plans_edit', ['plan' => $plan]);
    }

    public function deletePlan($id)
    {
        $planId = (int) $id;
        $this->db->transStart();
        $this->db->table('tenants')->where('plan_id', $planId)->update(['plan_id' => null]);
        $this->db->table('plans')->where('id', $planId)->delete();
        $this->db->transComplete();
        return redirect()->to('/super-admin/plans')->with('success', 'Plano removido com sucesso!');
    }

    // Financial Global Report + Real SaaS Invoices (Asaas)
    public function financial()
    {
        $activeTenants = $this->db->table('tenants')
            ->select('tenants.id, tenants.company_name, plans.name as plan_name, plans.price as amount, tenants.created_at')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'active')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getResult();

        $suspendedTenants = $this->db->table('tenants')
            ->select('tenants.id, tenants.company_name, plans.name as plan_name, plans.price as amount, tenants.created_at')
            ->join('plans', 'plans.id = tenants.plan_id')
            ->where('tenants.status', 'suspended')
            ->where('tenants.deleted_at', null)
            ->get()
            ->getResult();

        $invoices = $this->db->table('saas_invoices')
            ->select('saas_invoices.*, tenants.company_name')
            ->join('tenants', 'tenants.id = saas_invoices.tenant_id')
            ->orderBy('saas_invoices.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResult();

        return view('super_admin/financial', [
            'activeTenants'    => $activeTenants,
            'suspendedTenants' => $suspendedTenants,
            'invoices'         => $invoices,
        ]);
    }

    public function markInvoicePaid($id)
    {
        $invId = (int) $id;
        $inv = $this->db->table('saas_invoices')->where('id', $invId)->get()->getRow();
        if (!$inv) {
            return redirect()->back()->with('error', 'Fatura não encontrada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $this->db->table('saas_invoices')->where('id', $invId)->update([
            'status'     => 'paid',
            'paid_at'    => $now,
            'updated_at' => $now,
        ]);
        $this->db->table('tenants')->where('id', $inv->tenant_id)->update([
            'status'              => 'active',
            'subscription_status' => 'active',
            'updated_at'          => $now,
        ]);
        $this->db->transComplete();

        AuditLogger::log('superadmin', $this->adminId(), (int) $inv->tenant_id, 'mark_saas_invoice_paid', "Fatura SaaS #{$invId} baixada manualmente.");

        return $this->portalBack('/super-admin', '/super-admin/financial')->with('success', "Fatura #{$invId} quitada e estabelecimento ativado!");
    }

    // Platform Asaas & Optional AI Review Moderation Settings
    public function settings()
    {
        if ($this->request->getMethod() === 'POST') {
            $section = (string) $this->request->getPost('section');

            if ($section === 'alert_email') {
                $alertEmail = trim((string) $this->request->getPost('superadmin_alert_email'));
                $this->upsertSetting('superadmin_alert_email', $alertEmail !== '' ? $alertEmail : null);
                AuditLogger::log('superadmin', $this->adminId(), null, 'update_alert_email', "E-mail de alertas do Super Admin atualizado: {$alertEmail}");
                return redirect()->to('/super-admin/settings')->with('success', 'E-mail(s) de alertas do Super Admin salvo(s) com sucesso!');
            }

            if ($section === 'ai_moderation') {
                $aiProvider = in_array($this->request->getPost('ai_moderation_provider'), ['none', 'openai', 'gemini'], true)
                    ? (string) $this->request->getPost('ai_moderation_provider')
                    : 'none';
                $aiKey = trim((string) $this->request->getPost('ai_moderation_api_key'));

                $this->upsertSetting('ai_moderation_provider', $aiProvider);
                if ($aiKey !== '') {
                    $this->upsertSetting('ai_moderation_api_key_encrypted', CryptoHelper::encrypt($aiKey));
                }

                AuditLogger::log('superadmin', $this->adminId(), null, 'update_ai_moderation', "Moderação por IA atualizada (provedor: {$aiProvider}).");
                return redirect()->to('/super-admin/settings')->with('success', 'Configurações de Moderação por IA salvas!');
            }

            $env = in_array($this->request->getPost('asaas_environment'), ['sandbox', 'production'], true)
                ? (string) $this->request->getPost('asaas_environment')
                : 'sandbox';
            $apiKey = trim((string) $this->request->getPost('asaas_api_key'));
            $webhookToken = trim((string) $this->request->getPost('asaas_webhook_token'));

            $this->upsertSetting('asaas_environment', $env);
            if ($apiKey !== '') {
                $this->upsertSetting('asaas_api_key_encrypted', CryptoHelper::encrypt($apiKey));
            }
            if ($webhookToken !== '') {
                $this->upsertSetting('asaas_webhook_token', $webhookToken);
            }

            AuditLogger::log('superadmin', $this->adminId(), null, 'update_asaas_settings', "Configurações Asaas atualizadas (ambiente: {$env}).");

            return redirect()->to('/super-admin/settings')->with('success', 'Configurações do Asaas salvas com segurança!');
        }

        $settingsRows = $this->db->table('saas_settings')->get()->getResult();
        $map = [];
        foreach ($settingsRows as $r) {
            $map[$r->setting_key] = $r->setting_value;
        }

        $plainKey = isset($map['asaas_api_key_encrypted']) ? CryptoHelper::decrypt($map['asaas_api_key_encrypted']) : '';
        $aiPlainKey = isset($map['ai_moderation_api_key_encrypted']) ? CryptoHelper::decrypt($map['ai_moderation_api_key_encrypted']) : '';

        return view('super_admin/settings', [
            'asaasEnv'          => $map['asaas_environment'] ?? 'sandbox',
            'asaasKeyMasked'    => CryptoHelper::mask($plainKey),
            'hasAsaasKey'       => !empty($plainKey),
            'asaasWebhookToken' => $map['asaas_webhook_token'] ?? '',
            'webhookUrl'        => rtrim(base_url(), '/') . '/webhooks/asaas',
            'aiProvider'        => $map['ai_moderation_provider'] ?? 'none',
            'hasAiKey'          => !empty($aiPlainKey),
            'aiKeyMasked'       => CryptoHelper::mask($aiPlainKey),
            'alertEmailDb'      => $map['superadmin_alert_email'] ?? '',
            'alertEmailEnv'     => (string) env('MASZKOT_ALERT_EMAIL', ''),
            'resolvedAlerts'    => \App\Libraries\SystemAlertService::getAlertRecipients(),
        ]);
    }

    public function sendTestAlertEmail()
    {
        $res = \App\Libraries\SystemAlertService::sendTestAlert();
        if (!$res['ok']) {
            return redirect()->to('/super-admin/settings')->with('error', $res['error'] ?? 'Falha ao enviar alerta de teste.');
        }
        return redirect()->to('/super-admin/settings')->with('success', 'E-mail de teste disparado imediatamente para: ' . implode(', ', $res['recipients']));
    }

    // Phase 6: Global Review Moderation Queue
    public function reviews()
    {
        $statusFilter = trim((string) $this->request->getGet('status'));

        $builder = $this->db->table('reviews')
            ->select('reviews.*, tenants.company_name, tenants.slug, clients.name as tutor_name, clients.email as tutor_email')
            ->join('tenants', 'tenants.id = reviews.tenant_id', 'left')
            ->join('clients', 'clients.id = reviews.client_id', 'left')
            ->orderBy("CASE WHEN reviews.moderation_status = 'pending_review' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('reviews.id', 'DESC');

        if (in_array($statusFilter, ['pending_review', 'approved', 'rejected'], true)) {
            $builder->where('reviews.moderation_status', $statusFilter);
        }

        $reviews = $builder->limit(100)->get()->getResult();
        $counts = [
            'pending_review' => $this->db->table('reviews')->where('moderation_status', 'pending_review')->countAllResults(),
            'approved'       => $this->db->table('reviews')->where('moderation_status', 'approved')->countAllResults(),
            'rejected'       => $this->db->table('reviews')->where('moderation_status', 'rejected')->countAllResults(),
        ];

        return view('super_admin/reviews', [
            'reviews'      => $reviews,
            'counts'       => $counts,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function moderateReview($id)
    {
        $action = (string) $this->request->getPost('action');
        $note = trim((string) $this->request->getPost('note'));

        if (!in_array($action, ['approved', 'rejected'], true)) {
            return redirect()->to('/super-admin/reviews')->with('error', 'Ação de moderação inválida.');
        }

        $review = $this->db->table('reviews')->where('id', (int) $id)->get()->getRow();
        if (!$review) {
            return redirect()->to('/super-admin/reviews')->with('error', 'Avaliação não encontrada.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('reviews')->where('id', $review->id)->update([
            'moderation_status' => $action,
            'moderation_source' => 'superadmin',
            'moderation_reason' => $note !== '' ? substr($note, 0, 240) : ($action === 'approved' ? 'Aprovada pela moderação Maszkot' : 'Rejeitada/ocultada pela moderação Maszkot'),
            'updated_at'        => $now,
        ]);

        AuditLogger::log('superadmin', $this->adminId(), (int) $review->tenant_id, 'moderate_review_' . $action, "Avaliação #{$review->id} marcada como {$action}. {$note}");

        return redirect()->to('/super-admin/reviews')->with(
            'success',
            $action === 'approved' ? "Avaliação #{$review->id} aprovada e publicada!" : "Avaliação #{$review->id} ocultada da vitrine e do mapa."
        );
    }

    // Phase 6: Global Platform Email Queue & Audit Monitor
    public function emails()
    {
        $statusFilter = trim((string) $this->request->getGet('status'));
        $tenantFilter = trim((string) $this->request->getGet('tenant_id'));
        $categoryFilter = trim((string) $this->request->getGet('category'));

        $builder = $this->db->table('email_queue')
            ->select('email_queue.*, tenants.company_name')
            ->join('tenants', 'tenants.id = email_queue.tenant_id', 'left')
            ->orderBy('email_queue.id', 'DESC');

        if (in_array($statusFilter, ['pending', 'processing', 'sent', 'failed'], true)) {
            $builder->where('email_queue.status', $statusFilter);
        }
        if ($tenantFilter === 'platform') {
            $builder->where('email_queue.tenant_id IS NULL', null, false);
        } elseif (ctype_digit($tenantFilter) && (int) $tenantFilter > 0) {
            $builder->where('email_queue.tenant_id', (int) $tenantFilter);
        }
        if ($categoryFilter !== '') {
            $builder->where('email_queue.category', $categoryFilter);
        }

        $emails = $builder->limit(100)->get()->getResult();
        $tenants = $this->db->table('tenants')->select('id, company_name')->where('deleted_at', null)->orderBy('company_name', 'ASC')->get()->getResult();

        $counts = [
            'pending' => $this->db->table('email_queue')->where('status', 'pending')->countAllResults(),
            'sent'    => $this->db->table('email_queue')->where('status', 'sent')->countAllResults(),
            'failed'  => $this->db->table('email_queue')->where('status', 'failed')->countAllResults(),
        ];

        return view('super_admin/emails', [
            'emails'         => $emails,
            'tenants'        => $tenants,
            'counts'         => $counts,
            'statusFilter'   => $statusFilter,
            'tenantFilter'   => $tenantFilter,
            'categoryFilter' => $categoryFilter,
        ]);
    }

    public function emailPreview($id)
    {
        $email = $this->db->table('email_queue')
            ->select('email_queue.*, tenants.company_name')
            ->join('tenants', 'tenants.id = email_queue.tenant_id', 'left')
            ->where('email_queue.id', (int) $id)
            ->get()
            ->getRow();

        if (!$email) {
            return redirect()->to('/super-admin/emails')->with('error', 'E-mail não encontrado.');
        }

        return view('super_admin/email_preview', ['email' => $email]);
    }

    public function processEmailQueueNow()
    {
        $stats = EmailQueueService::processPending(50);
        AuditLogger::log('superadmin', $this->adminId(), null, 'process_email_queue', "Processamento manual da fila: {$stats['processed']} processados, {$stats['sent']} enviados, {$stats['failed']} falharam.");

        return redirect()->to('/super-admin/emails')->with(
            'success',
            "Fila processada: {$stats['processed']} verificado(s), {$stats['sent']} enviado(s), {$stats['failed']} com falha."
        );
    }

    public function resendEmail($id)
    {
        $email = $this->db->table('email_queue')->where('id', (int) $id)->get()->getRow();
        if (!$email) {
            return redirect()->to('/super-admin/emails')->with('error', 'E-mail não encontrado.');
        }

        $this->db->table('email_queue')->where('id', $email->id)->update([
            'status'       => 'pending',
            'attempts'     => 0,
            'last_error'   => null,
            'scheduled_at' => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/super-admin/emails')->with('success', "E-mail #{$email->id} recolocado na fila de envio!");
    }

    private function upsertSetting(string $key, ?string $value): void
    {
        $exists = $this->db->table('saas_settings')->where('setting_key', $key)->countAllResults() > 0;
        if ($exists) {
            $this->db->table('saas_settings')->where('setting_key', $key)->update([
                'setting_value' => $value,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        } else {
            $this->db->table('saas_settings')->insert([
                'setting_key'   => $key,
                'setting_value' => $value,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // Global Audit Logs
    public function auditLogs()
    {
        $logs = $this->db->table('audit_logs')
            ->select('audit_logs.*, tenants.company_name')
            ->join('tenants', 'tenants.id = audit_logs.tenant_id', 'left')
            ->orderBy('audit_logs.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResult();

        return view('super_admin/audit_logs', [
            'logs' => $logs,
        ]);
    }
}
