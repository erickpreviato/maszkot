<?php

namespace App\Libraries;

/**
 * Isolated session namespaces for the 3 portals so Super Admin, Business,
 * and Client (Tutor) can stay authenticated simultaneously without collisions.
 */
class AuthSession
{
    public const KEY_SUPERADMIN = 'auth_superadmin';
    public const KEY_BUSINESS   = 'auth_business';
    public const KEY_CLIENT     = 'auth_client';

    // --- SUPER ADMIN ---
    public static function loginSuperAdmin(array $data): void
    {
        $session = session();
        $session->regenerate(false);
        $session->set(self::KEY_SUPERADMIN, [
            'user_id'      => (int) $data['user_id'],
            'name'         => (string) $data['name'],
            'email'        => (string) $data['email'],
            'role'         => 'superadmin',
            'logged_in_at' => time(),
        ]);
    }

    public static function isSuperAdmin(): bool
    {
        $data = session()->get(self::KEY_SUPERADMIN);
        return is_array($data) && !empty($data['user_id']) && ($data['role'] ?? '') === 'superadmin';
    }

    public static function superAdmin(?string $field = null)
    {
        $data = session()->get(self::KEY_SUPERADMIN);
        if (!is_array($data)) {
            return null;
        }
        return $field === null ? $data : ($data[$field] ?? null);
    }

    public static function logoutSuperAdmin(): void
    {
        session()->remove(self::KEY_SUPERADMIN);
    }

    // --- BUSINESS (TENANT) ---
    public static function loginBusiness(array $data): void
    {
        $session = session();
        $session->regenerate(false);
        $session->set(self::KEY_BUSINESS, [
            'user_id'             => (int) $data['user_id'],
            'tenant_id'           => !empty($data['tenant_id']) ? (int) $data['tenant_id'] : null,
            'company_name'        => (string) ($data['company_name'] ?? ''),
            'slug'                => $data['slug'] ?? null,
            'logo'                => $data['logo'] ?? null,
            'primary_color'       => $data['primary_color'] ?? '#4f46e5',
            'secondary_color'     => $data['secondary_color'] ?? '#7c3aed',
            'subscription_status' => $data['subscription_status'] ?? 'trial',
            'trial_ends_at'       => $data['trial_ends_at'] ?? null,
            'name'                => (string) $data['name'],
            'email'               => (string) $data['email'],
            'role'                => (string) $data['role'],
            'employee_role'       => $data['employee_role'] ?? null,
            'onboarding_pending'  => !empty($data['onboarding_pending']),
            'logged_in_at'        => time(),
        ]);
    }

    public static function isBusiness(): bool
    {
        $data = session()->get(self::KEY_BUSINESS);
        return is_array($data)
            && !empty($data['user_id'])
            && in_array($data['role'] ?? '', ['admin', 'employee'], true);
    }

    public static function business(?string $field = null)
    {
        $data = session()->get(self::KEY_BUSINESS);
        if (!is_array($data)) {
            return null;
        }
        return $field === null ? $data : ($data[$field] ?? null);
    }

    public static function setBusinessField(string $field, $value): void
    {
        $data = session()->get(self::KEY_BUSINESS);
        if (is_array($data)) {
            $data[$field] = $value;
            session()->set(self::KEY_BUSINESS, $data);
        }
    }

    public static function logoutBusiness(): void
    {
        session()->remove(self::KEY_BUSINESS);
        session()->remove('whatsapp_simulated_logs');
    }

    // --- CLIENT (TUTOR) ---
    public static function loginClient(array $data): void
    {
        $session = session();
        $session->regenerate(false);
        $session->set(self::KEY_CLIENT, [
            'client_id'              => (int) $data['client_id'],
            'client_name'            => (string) $data['client_name'],
            'client_email'           => (string) $data['client_email'],
            'active_tenant_id'       => $data['active_tenant_id'] ?? null,
            'active_company_name'    => $data['active_company_name'] ?? null,
            'active_slug'            => $data['active_slug'] ?? null,
            'active_logo'            => $data['active_logo'] ?? null,
            'active_primary_color'   => $data['active_primary_color'] ?? '#f43f5e',
            'active_secondary_color' => $data['active_secondary_color'] ?? '#db2777',
            'logged_in_at'           => time(),
        ]);
    }

    public static function isClient(): bool
    {
        $data = session()->get(self::KEY_CLIENT);
        return is_array($data) && !empty($data['client_id']);
    }

    public static function client(?string $field = null)
    {
        $data = session()->get(self::KEY_CLIENT);
        if (!is_array($data)) {
            return null;
        }
        return $field === null ? $data : ($data[$field] ?? null);
    }

    public static function setClientField(string $field, $value): void
    {
        $data = session()->get(self::KEY_CLIENT);
        if (is_array($data)) {
            $data[$field] = $value;
            session()->set(self::KEY_CLIENT, $data);
        }
    }

    public static function logoutClient(): void
    {
        session()->remove(self::KEY_CLIENT);
    }
}
