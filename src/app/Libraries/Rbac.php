<?php

namespace App\Libraries;

/**
 * Real Role-Based Access Control (RBAC) for Business Tenant users.
 * Admins (owners) always have full access. Employees are checked against
 * per-tenant role_permissions with sensible defaults for built-in roles.
 */
class Rbac
{
    public const PERMISSIONS = [
        'dashboard.view'      => ['label' => 'Dashboard Operacional', 'desc' => 'Visualizar resumo do dia e pets presentes'],
        'appointments.manage' => ['label' => 'Agenda & Reservas', 'desc' => 'Agendar serviços e controlar vagas de Hotel/Creche'],
        'checkin.manage'      => ['label' => 'Check-in / Check-out', 'desc' => 'Registrar entrada e saída de pets (Hotel/Creche)'],
        'packages.manage'     => ['label' => 'Pacotes & Sessões', 'desc' => 'Vender e dar baixa em saldo de pacotes mensais'],
        'billing.manage'      => ['label' => 'Comandas & Faturas', 'desc' => 'Lançar serviços, gerar links de pagamento e receber'],
        'cashier.manage'      => ['label' => 'Caixa & Comissões', 'desc' => 'Fluxo de caixa, despesas e comissões da equipe'],
        'clients.manage'      => ['label' => 'Clientes (Tutores)', 'desc' => 'Cadastrar e editar dados de tutores'],
        'pets.manage'         => ['label' => 'Pets Cadastrados', 'desc' => 'Cadastrar, editar e remover pets do estabelecimento'],
        'services.manage'     => ['label' => 'Catálogo de Serviços', 'desc' => 'Gerenciar serviços, valores e recorrências'],
        'products.manage'     => ['label' => 'Produtos, Estoque & PDV', 'desc' => 'Gerenciar estoque físico e realizar vendas rápidas no balcão'],
        'reviews.manage'      => ['label' => 'Avaliações Verificadas', 'desc' => 'Visualizar e responder avaliações dos tutores'],
        'reminders.manage'    => ['label' => 'Lembretes de Retorno', 'desc' => 'Disparar lembretes automáticos de banho, tosa e vacinas'],
        'employees.manage'    => ['label' => 'Equipe (Colaboradores)', 'desc' => 'Cadastrar, editar e remover funcionários'],
        'roles.manage'        => ['label' => 'Cargos e Permissões', 'desc' => 'Criar, editar cargos e configurar permissões'],
        'whatsapp.view'       => ['label' => 'Central de Notificações', 'desc' => 'Histórico de e-mails e config Evolution API'],
        'reports.view'        => ['label' => 'Relatórios Gerenciais', 'desc' => 'Ver faturamento, ranking e inadimplência'],
        'branding.manage'     => ['label' => 'Marca & Página Pública', 'desc' => 'Configurar slug, logo, paleta de cores e mini-site'],
        'payments.manage'     => ['label' => 'Gateways de Pagamento', 'desc' => 'Configurar Asaas, Mercado Pago, Stripe, InfinitePay e Pix'],
    ];

    public const DEFAULT_ROLES = [
        'receptionist' => [
            'label'       => 'Recepcionista',
            'permissions' => ['dashboard.view', 'appointments.manage', 'checkin.manage', 'packages.manage', 'billing.manage', 'products.manage', 'reminders.manage', 'clients.manage', 'pets.manage', 'whatsapp.view'],
        ],
        'groomer' => [
            'label'       => 'Banhador / Tosador',
            'permissions' => ['dashboard.view', 'appointments.manage', 'checkin.manage', 'pets.manage'],
        ],
        'veterinarian' => [
            'label'       => 'Veterinário',
            'permissions' => ['dashboard.view', 'appointments.manage', 'checkin.manage', 'clients.manage', 'pets.manage'],
        ],
        'trainer' => [
            'label'       => 'Adestrador / Monitor',
            'permissions' => ['dashboard.view', 'appointments.manage', 'checkin.manage', 'pets.manage'],
        ],
    ];

    private static ?array $cachedPerms = null;
    private static ?string $cachedKey = null;

    public static function clearCache(): void
    {
        self::$cachedPerms = null;
        self::$cachedKey = null;
    }

    public static function can(string $permission): bool
    {
        if (!AuthSession::isBusiness()) {
            return false;
        }

        if (AuthSession::business('role') === 'admin') {
            return true;
        }

        $tenantId = (int) AuthSession::business('tenant_id');
        $roleKey = (string) (AuthSession::business('employee_role') ?? '');
        if ($roleKey === '') {
            return $permission === 'dashboard.view';
        }

        $cacheKey = $tenantId . ':' . $roleKey;
        if (self::$cachedKey !== $cacheKey) {
            self::$cachedPerms = self::getPermissionsForRole($tenantId, $roleKey);
            self::$cachedKey = $cacheKey;
        }

        return in_array($permission, self::$cachedPerms, true);
    }

    public static function getPermissionsForRole(int $tenantId, string $roleKey): array
    {
        $db = \Config\Database::connect();
        $rows = $db->table('role_permissions')
            ->select('permission')
            ->where('tenant_id', $tenantId)
            ->where('role_key', $roleKey)
            ->get()
            ->getResultArray();

        if (count($rows) > 0) {
            return array_values(array_unique(array_column($rows, 'permission')));
        }

        if (isset(self::DEFAULT_ROLES[$roleKey])) {
            return self::DEFAULT_ROLES[$roleKey]['permissions'];
        }

        return ['dashboard.view'];
    }

    public static function savePermissionsForRole(int $tenantId, string $roleKey, array $permissions): void
    {
        $db = \Config\Database::connect();
        $validKeys = array_keys(self::PERMISSIONS);
        $filtered = array_values(array_unique(array_intersect($permissions, $validKeys)));

        // Always keep dashboard.view so employee has a landing screen
        if (!in_array('dashboard.view', $filtered, true)) {
            array_unshift($filtered, 'dashboard.view');
        }

        $db->table('role_permissions')
            ->where('tenant_id', $tenantId)
            ->where('role_key', $roleKey)
            ->delete();

        $now = date('Y-m-d H:i:s');
        $batch = [];
        foreach ($filtered as $perm) {
            $batch[] = [
                'tenant_id'  => $tenantId,
                'role_key'   => $roleKey,
                'permission' => $perm,
                'created_at' => $now,
            ];
        }

        if (count($batch) > 0) {
            $db->table('role_permissions')->insertBatch($batch);
        }

        self::clearCache();
    }

    public static function getRoleLabel(?string $roleKey): string
    {
        if (empty($roleKey)) {
            return 'Sem cargo definido';
        }
        return self::DEFAULT_ROLES[$roleKey]['label'] ?? $roleKey;
    }
}
