<?php

namespace App\Libraries;

/**
 * Persists per-user guided tour progress ("Não mostrar novamente") in DB
 * and builds the live activation checklist for the Business Manual (/business/help).
 */
class TourService
{
    /**
     * @return list<string>
     */
    public static function getDismissedModules(string $actorType, int $actorId): array
    {
        if ($actorId <= 0) {
            return [];
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('user_tour_progress')) {
                return [];
            }

            $rows = $db->table('user_tour_progress')
                ->select('module_key')
                ->where('actor_type', $actorType)
                ->where('actor_id', $actorId)
                ->where('dismissed', 1)
                ->get()
                ->getResultArray();

            return array_values(array_unique(array_column($rows, 'module_key')));
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function dismiss(string $actorType, int $actorId, string $moduleKey): void
    {
        $cleanKey = preg_replace('/[^a-z0-9_*:-]/i', '', strtolower(trim($moduleKey)));
        if ($actorId <= 0 || $cleanKey === '') {
            return;
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $existing = $db->table('user_tour_progress')
            ->where('actor_type', $actorType)
            ->where('actor_id', $actorId)
            ->where('module_key', $cleanKey)
            ->get()
            ->getRow();

        if ($existing) {
            $db->table('user_tour_progress')->where('id', $existing->id)->update([
                'dismissed'  => 1,
                'updated_at' => $now,
            ]);
        } else {
            $db->table('user_tour_progress')->insert([
                'actor_type' => $actorType,
                'actor_id'   => $actorId,
                'module_key' => $cleanKey,
                'dismissed'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public static function reset(string $actorType, int $actorId, ?string $moduleKey = null): void
    {
        if ($actorId <= 0) {
            return;
        }

        $db = \Config\Database::connect();
        $builder = $db->table('user_tour_progress')
            ->where('actor_type', $actorType)
            ->where('actor_id', $actorId);

        if ($moduleKey !== null && trim($moduleKey) !== '') {
            $builder->where('module_key', trim($moduleKey));
        }

        $builder->delete();
    }

    /**
     * Live activation checklist shown inside /business/help so the owner sees
     * exactly what is already configured and what is missing during the 14-day trial.
     *
     * @return list<array{title: string, desc: string, done: bool, url: string, action: string}>
     */
    public static function getBusinessChecklist(int $tenantId): array
    {
        $db = \Config\Database::connect();
        $tenant = $db->table('tenants')->where('id', $tenantId)->get()->getRow();

        $hasBrandingAndGeo = $tenant
            && !empty($tenant->slug)
            && $tenant->latitude !== null
            && $tenant->longitude !== null
            && !empty($tenant->city);

        $hasServices = $db->table('services')->where('tenant_id', $tenantId)->where('deleted_at', null)->countAllResults() > 0;
        $hasProducts = $db->table('products')->where('tenant_id', $tenantId)->where('deleted_at', null)->countAllResults() > 0;
        $hasGateway = $db->table('tenant_payment_gateways')->where('tenant_id', $tenantId)->where('is_active', 1)->countAllResults() > 0;
        $hasPets = $db->table('pet_tenants')->where('tenant_id', $tenantId)->countAllResults() > 0;
        $hasActivity = $db->table('appointments')->where('tenant_id', $tenantId)->countAllResults() > 0
            || $db->table('bills')->where('tenant_id', $tenantId)->countAllResults() > 0;

        return [
            [
                'title'  => 'Marca, Página Pública & Localização no Mapa',
                'desc'   => 'Defina seu logo, cores, link /sua-loja e marque o pino no mapa para aparecer para tutores da região.',
                'done'   => $hasBrandingAndGeo,
                'url'    => '/business/branding',
                'action' => 'Configurar Marca',
            ],
            [
                'title'  => 'Catálogo de Serviços (Banho, Tosa, Hotel, Creche)',
                'desc'   => 'Cadastre valores, duração e recorrência (7/15/30 dias) para ativar o auto-agendamento e lembretes.',
                'done'   => $hasServices,
                'url'    => '/business/services',
                'action' => 'Ver Serviços',
            ],
            [
                'title'  => 'Produtos & Controle de Estoque',
                'desc'   => 'Adicione rações, petiscos e medicamentos para vender rápido no balcão (PDV) com baixa automática.',
                'done'   => $hasProducts,
                'url'    => '/business/products',
                'action' => 'Gerenciar Produtos',
            ],
            [
                'title'  => 'Gateway de Pagamento Online (Pix / Cartão)',
                'desc'   => 'Ative Pix Manual, InfinitePay (Pix Grátis), Asaas, Mercado Pago ou Stripe para cobrar clientes direto na conta.',
                'done'   => $hasGateway,
                'url'    => '/business/payments',
                'action' => 'Ativar Pagamentos',
            ],
            [
                'title'  => 'Primeiro Cliente (Tutor) & Pet',
                'desc'   => 'Cadastre seu primeiro tutor/pet ou compartilhe sua página /sua-loja para o tutor se cadastrar sozinho.',
                'done'   => $hasPets,
                'url'    => '/business/clients',
                'action' => 'Cadastrar Cliente',
            ],
            [
                'title'  => 'Primeiro Agendamento ou Venda no PDV',
                'desc'   => 'Faça um agendamento na Agenda ou uma venda de teste no PDV Rápido para ver o Caixa funcionando.',
                'done'   => $hasActivity,
                'url'    => '/business/pos',
                'action' => 'Abrir PDV',
            ],
        ];
    }
}
