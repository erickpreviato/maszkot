<?php

namespace App\Filters;

use App\Libraries\AuthSession;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class BusinessFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!AuthSession::isBusiness()) {
            return redirect()->to('/business/login')->with('error', 'Por favor, faça login com sua conta do Estabelecimento.');
        }

        $uriPath = trim($request->getUri()->getPath(), '/');
        $isOnboardingRoute = str_starts_with($uriPath, 'business/onboarding');

        $db = \Config\Database::connect();
        $userId = (int) AuthSession::business('user_id');

        // Verify user is still active in DB
        $user = $db->table('users')
            ->where('id', $userId)
            ->whereIn('role', ['admin', 'employee'])
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$user) {
            AuthSession::logoutBusiness();
            return redirect()->to('/business/login')->with('error', 'Sua conta de acesso foi desativada ou removida.');
        }

        // If user hasn't finished initial onboarding (needs password or first company)
        $tenantId = AuthSession::business('tenant_id');
        if ((int) ($user->must_set_password ?? 0) === 1 || empty($tenantId)) {
            AuthSession::setBusinessField('onboarding_pending', true);
            if (!$isOnboardingRoute) {
                return redirect()->to('/business/onboarding');
            }
            return;
        }

        // Verify user still has access to the active tenant via user_tenants (or legacy users.tenant_id)
        $ut = $db->table('user_tenants')
            ->where('user_id', $userId)
            ->where('tenant_id', (int) $tenantId)
            ->get()
            ->getRow();

        if (!$ut && (int) $user->tenant_id !== (int) $tenantId) {
            AuthSession::logoutBusiness();
            return redirect()->to('/business/login')->with('error', 'Você não tem mais acesso a este estabelecimento.');
        }

        $effectiveRole = $ut ? $ut->role : $user->role;
        $effectiveEmpRole = $ut ? $ut->employee_role : $user->employee_role;
        if ($effectiveRole !== AuthSession::business('role')) {
            AuthSession::setBusinessField('role', $effectiveRole);
        }
        if ($effectiveEmpRole !== AuthSession::business('employee_role')) {
            AuthSession::setBusinessField('employee_role', $effectiveEmpRole);
        }

        // Verify tenant active & trial expiration
        $tenant = $db->table('tenants')
            ->where('id', (int) $tenantId)
            ->where('deleted_at', null)
            ->get()
            ->getRow();

        if (!$tenant) {
            AuthSession::logoutBusiness();
            return redirect()->to('/business/login')->with('error', 'Estabelecimento não encontrado.');
        }

        // Check trial expiration automatically
        if ($tenant->subscription_status === 'trial' && !empty($tenant->trial_ends_at) && strtotime($tenant->trial_ends_at) < time()) {
            $db->table('tenants')->where('id', $tenant->id)->update([
                'subscription_status' => 'expired',
                'status'              => 'suspended',
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);
            AuthSession::logoutBusiness();
            return redirect()->to('/business/login')
                ->with('error', 'Seu período de teste gratuito de 14 dias encerrou. Entre em contato com o suporte para ativar um plano.');
        }

        if ($tenant->status !== 'active') {
            AuthSession::logoutBusiness();
            $msg = $tenant->status === 'suspended'
                ? 'Este estabelecimento está temporariamente suspenso por pendências financeiras. Entre em contato com o suporte.'
                : 'Este estabelecimento está desativado. Entre em contato com o suporte.';
            return redirect()->to('/business/login')->with('error', $msg);
        }

        // Sync fresh branding/trial info into session
        AuthSession::setBusinessField('company_name', $tenant->company_name);
        AuthSession::setBusinessField('slug', $tenant->slug);
        AuthSession::setBusinessField('logo', $tenant->logo);
        AuthSession::setBusinessField('primary_color', $tenant->primary_color ?: '#4f46e5');
        AuthSession::setBusinessField('secondary_color', $tenant->secondary_color ?: '#7c3aed');
        AuthSession::setBusinessField('subscription_status', $tenant->subscription_status ?? 'active');
        AuthSession::setBusinessField('trial_ends_at', $tenant->trial_ends_at ?? null);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
