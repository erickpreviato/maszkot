<?php

namespace App\Libraries;

/**
 * Modular Widget Catalog & Per-User Layout Engine for /business/dashboard.
 * Supports 18 real widgets across KPIs, Charts, and Live Operational Panels,
 * customizable column widths (col-3, col-4, col-6, col-8, col-12),
 * RBAC permission filtering, smart per-segment defaults, and lazy SQL loading.
 */
class DashboardWidgetCatalog
{
    public const VALID_COLS = [3, 4, 6, 8, 12];

    public const COL_LABELS = [
        3  => '1/4 (4 por linha)',
        4  => '1/3 (3 por linha)',
        6  => '1/2 (2 por linha)',
        8  => '2/3 da linha',
        12 => 'Largura total',
    ];

    /**
     * Full gallery of 18 real widgets.
     */
    public const WIDGETS = [
        // --- KPIs (Indicadores Rápidos) ---
        'kpi_active_checkins' => [
            'title'       => 'Pets no Estabelecimento Agora',
            'desc'        => 'Quantidade de pets com Check-in ativo no Hotel ou Creche.',
            'icon'        => 'fa-hotel',
            'color'       => 'primary',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'checkin.manage',
        ],
        'kpi_today_revenue' => [
            'title'       => 'Caixa de Hoje',
            'desc'        => 'Total de entradas recebidas no caixa hoje (vendas, comandas e pacotes).',
            'icon'        => 'fa-wallet',
            'color'       => 'success',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'cashier.manage',
        ],
        'kpi_month_revenue' => [
            'title'       => 'Faturamento do Mês',
            'desc'        => 'Soma total das entradas financeiras no mês atual.',
            'icon'        => 'fa-chart-line',
            'color'       => 'info',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'cashier.manage',
        ],
        'kpi_open_bills' => [
            'title'       => 'Comandas Abertas',
            'desc'        => 'Quantidade de comandas em aberto aguardando fechamento.',
            'icon'        => 'fa-file-invoice-dollar',
            'color'       => 'warning',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'billing.manage',
        ],
        'kpi_today_appointments' => [
            'title'       => 'Agendamentos de Hoje',
            'desc'        => 'Total de horários, visitas ou reservas marcados para hoje.',
            'icon'        => 'fa-calendar-check',
            'color'       => 'primary',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'appointments.manage',
        ],
        'kpi_total_pets' => [
            'title'       => 'Pets Cadastrados',
            'desc'        => 'Total de pets vinculados à sua base de clientes.',
            'icon'        => 'fa-paw',
            'color'       => 'danger',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'pets.manage',
        ],
        'kpi_low_stock' => [
            'title'       => 'Produtos em Estoque Baixo',
            'desc'        => 'Itens físicos abaixo ou no limite do estoque mínimo.',
            'icon'        => 'fa-boxes-stacked',
            'color'       => 'danger',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'products.manage',
        ],
        'kpi_rating_avg' => [
            'title'       => 'Nota Média no Mapa',
            'desc'        => 'Média das avaliações verificadas dos tutores (1 a 5 estrelas).',
            'icon'        => 'fa-star',
            'color'       => 'warning',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'reviews.manage',
        ],
        'kpi_due_reminders' => [
            'title'       => 'Lembretes de Retorno',
            'desc'        => 'Pets com banho/serviço recorrente ou vacina vencendo agora.',
            'icon'        => 'fa-wand-magic-sparkles',
            'color'       => 'primary',
            'category'    => 'kpi',
            'default_col' => 3,
            'permission'  => 'reminders.manage',
        ],
        'kpi_hotel_occupancy' => [
            'title'       => 'Ocupação de Vagas (Hotel/Creche)',
            'desc'        => 'Medidor visual de vagas ocupadas vs. capacidade diária.',
            'icon'        => 'fa-bed',
            'color'       => 'info',
            'category'    => 'kpi',
            'default_col' => 4,
            'permission'  => 'appointments.manage',
        ],

        // --- Gráficos Visuais (Chart.js) ---
        'chart_revenue_7d' => [
            'title'       => 'Gráfico: Faturamento (Últimos 7 Dias)',
            'desc'        => 'Evolução diária das entradas financeiras na última semana.',
            'icon'        => 'fa-chart-area',
            'color'       => 'primary',
            'category'    => 'chart',
            'default_col' => 8,
            'permission'  => 'cashier.manage',
        ],
        'chart_payment_methods' => [
            'title'       => 'Gráfico: Entradas por Forma de Pagamento',
            'desc'        => 'Distribuição do mês entre Pix, Cartão de Crédito, Débito e Dinheiro.',
            'icon'        => 'fa-chart-pie',
            'color'       => 'success',
            'category'    => 'chart',
            'default_col' => 4,
            'permission'  => 'cashier.manage',
        ],

        // --- Painéis Operacionais ao Vivo ---
        'panel_quick_actions' => [
            'title'       => 'Ações Rápidas',
            'desc'        => 'Atalhos de 1 clique para Novo Agendamento, Venda Rápida, Check-in e Novo Pet.',
            'icon'        => 'fa-bolt',
            'color'       => 'primary',
            'category'    => 'panel',
            'default_col' => 4,
            'permission'  => null,
        ],
        'panel_upcoming_appointments' => [
            'title'       => 'Próximos Agendamentos',
            'desc'        => 'Agenda viva com horários de hoje/amanhã, origem online e endereço domiciliar.',
            'icon'        => 'fa-calendar-days',
            'color'       => 'info',
            'category'    => 'panel',
            'default_col' => 8,
            'permission'  => 'appointments.manage',
        ],
        'panel_active_checkins' => [
            'title'       => 'Pets Hospedados / Creche Hoje',
            'desc'        => 'Lista dos pets presentes agora com botão de Check-out rápido.',
            'icon'        => 'fa-door-open',
            'color'       => 'success',
            'category'    => 'panel',
            'default_col' => 8,
            'permission'  => 'checkin.manage',
        ],
        'panel_low_stock' => [
            'title'       => 'Alertas de Estoque Baixo',
            'desc'        => 'Produtos que precisam de reposição com atalho direto para movimentação.',
            'icon'        => 'fa-triangle-exclamation',
            'color'       => 'danger',
            'category'    => 'panel',
            'default_col' => 6,
            'permission'  => 'products.manage',
        ],
        'panel_recent_reviews' => [
            'title'       => 'Últimas Avaliações de Tutores',
            'desc'        => 'Comentários recentes recebidos no Mapa e na sua página pública.',
            'icon'        => 'fa-comments',
            'color'       => 'warning',
            'category'    => 'panel',
            'default_col' => 6,
            'permission'  => 'reviews.manage',
        ],
        'panel_public_page' => [
            'title'       => 'Cartão da Sua Página Pública',
            'desc'        => 'Link direto /sua-loja, botão copiar, status do selo Verificado e Instagram.',
            'icon'        => 'fa-globe',
            'color'       => 'primary',
            'category'    => 'panel',
            'default_col' => 6,
            'permission'  => 'branding.manage',
        ],
    ];

    /**
     * Returns only widgets the current logged-in business user has RBAC permission to see.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getAllowedCatalog(): array
    {
        $allowed = [];
        foreach (self::WIDGETS as $key => $meta) {
            if ($meta['permission'] === null || Rbac::can($meta['permission'])) {
                $allowed[$key] = $meta;
            }
        }
        return $allowed;
    }

    /**
     * Smart out-of-the-box layouts tailored by business segment (Establishment vs Autonomous).
     *
     * @return list<array{key: string, col: int}>
     */
    public static function defaultLayoutForSegment(?string $segment): array
    {
        $segDef = TenantHelper::SEGMENTS[$segment ?? 'petshop'] ?? null;
        $isAutonomous = ($segDef['group'] ?? 'establishment') === 'autonomous';

        if ($isAutonomous) {
            return [
                ['key' => 'kpi_today_appointments', 'col' => 3],
                ['key' => 'kpi_month_revenue', 'col' => 3],
                ['key' => 'kpi_rating_avg', 'col' => 3],
                ['key' => 'kpi_due_reminders', 'col' => 3],
                ['key' => 'panel_upcoming_appointments', 'col' => 8],
                ['key' => 'panel_quick_actions', 'col' => 4],
                ['key' => 'panel_public_page', 'col' => 6],
                ['key' => 'panel_recent_reviews', 'col' => 6],
            ];
        }

        if ($segment === 'hotel_creche') {
            return [
                ['key' => 'kpi_active_checkins', 'col' => 3],
                ['key' => 'kpi_today_revenue', 'col' => 3],
                ['key' => 'kpi_open_bills', 'col' => 3],
                ['key' => 'kpi_total_pets', 'col' => 3],
                ['key' => 'panel_active_checkins', 'col' => 8],
                ['key' => 'panel_quick_actions', 'col' => 4],
                ['key' => 'chart_revenue_7d', 'col' => 8],
                ['key' => 'kpi_hotel_occupancy', 'col' => 4],
            ];
        }

        // Default Pet Shop / Clinic / Full Center
        return [
            ['key' => 'kpi_today_appointments', 'col' => 3],
            ['key' => 'kpi_today_revenue', 'col' => 3],
            ['key' => 'kpi_open_bills', 'col' => 3],
            ['key' => 'kpi_low_stock', 'col' => 3],
            ['key' => 'chart_revenue_7d', 'col' => 8],
            ['key' => 'panel_quick_actions', 'col' => 4],
            ['key' => 'panel_upcoming_appointments', 'col' => 6],
            ['key' => 'panel_active_checkins', 'col' => 6],
        ];
    }

    /**
     * Loads user's saved layout from DB (or segment default), strictly filtering by RBAC & valid keys.
     *
     * @return list<array{key: string, col: int}>
     */
    public static function getUserLayout(int $userId, int $tenantId, ?string $segment): array
    {
        $allowed = self::getAllowedCatalog();
        $rawLayout = null;

        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('user_dashboard_layouts')) {
                $row = $db->table('user_dashboard_layouts')
                    ->where('user_id', $userId)
                    ->where('tenant_id', $tenantId)
                    ->get()
                    ->getRow();
                if ($row && !empty($row->layout_json)) {
                    $decoded = json_decode($row->layout_json, true);
                    if (is_array($decoded) && count($decoded) > 0) {
                        $rawLayout = $decoded;
                    }
                }
            }
        } catch (\Throwable $e) {
            $rawLayout = null;
        }

        $source = $rawLayout ?? self::defaultLayoutForSegment($segment);
        $clean = [];
        $seen = [];

        foreach ($source as $item) {
            $key = (string) ($item['key'] ?? '');
            if (!isset($allowed[$key]) || isset($seen[$key])) {
                continue;
            }
            $col = (int) ($item['col'] ?? $allowed[$key]['default_col']);
            if (!in_array($col, self::VALID_COLS, true)) {
                $col = $allowed[$key]['default_col'];
            }
            $seen[$key] = true;
            $clean[] = ['key' => $key, 'col' => $col];
        }

        // Guarantee at least Quick Actions if everything was filtered by RBAC
        if (count($clean) === 0 && isset($allowed['panel_quick_actions'])) {
            $clean[] = ['key' => 'panel_quick_actions', 'col' => 12];
        }

        return $clean;
    }

    /**
     * Saves validated layout JSON for (user_id, tenant_id).
     */
    public static function saveUserLayout(int $userId, int $tenantId, array $items): bool
    {
        $allowed = self::getAllowedCatalog();
        $clean = [];
        $seen = [];

        foreach ($items as $item) {
            $key = (string) ($item['key'] ?? '');
            if (!isset($allowed[$key]) || isset($seen[$key])) {
                continue;
            }
            $col = (int) ($item['col'] ?? $allowed[$key]['default_col']);
            if (!in_array($col, self::VALID_COLS, true)) {
                $col = $allowed[$key]['default_col'];
            }
            $seen[$key] = true;
            $clean[] = ['key' => $key, 'col' => $col];
        }

        if (count($clean) === 0) {
            return false;
        }

        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);

        $existing = $db->table('user_dashboard_layouts')
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->get()
            ->getRow();

        if ($existing) {
            $db->table('user_dashboard_layouts')->where('id', $existing->id)->update([
                'layout_json' => $json,
                'updated_at'  => $now,
            ]);
        } else {
            $db->table('user_dashboard_layouts')->insert([
                'user_id'     => $userId,
                'tenant_id'   => $tenantId,
                'layout_json' => $json,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        return true;
    }

    public static function resetUserLayout(int $userId, int $tenantId): void
    {
        $db = \Config\Database::connect();
        $db->table('user_dashboard_layouts')
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->delete();
    }

    /**
     * Lazy-loads ONLY the database queries required by the active widgets on this user's dashboard.
     *
     * @param list<string> $activeKeys
     * @return array<string, mixed>
     */
    public static function loadWidgetData(int $tenantId, array $activeKeys): array
    {
        $db = \Config\Database::connect();
        $keys = array_flip($activeKeys);
        $data = [];
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01 00:00:00');

        if (isset($keys['kpi_active_checkins'])) {
            $data['activeCheckinsCount'] = $db->table('checkins')
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->countAllResults();
        }

        if (isset($keys['kpi_today_revenue'])) {
            $cashToday = $db->table('cash_movements')
                ->selectSum('amount')
                ->where('tenant_id', $tenantId)
                ->where('type', 'in')
                ->where('occurred_at >=', $today . ' 00:00:00')
                ->get()
                ->getRow();
            $data['todayRevenue'] = (float) ($cashToday->amount ?? 0);
        }

        if (isset($keys['kpi_month_revenue'])) {
            $cashMonth = $db->table('cash_movements')
                ->selectSum('amount')
                ->where('tenant_id', $tenantId)
                ->where('type', 'in')
                ->where('occurred_at >=', $monthStart)
                ->get()
                ->getRow();
            $data['monthRevenue'] = (float) ($cashMonth->amount ?? 0);
        }

        if (isset($keys['kpi_open_bills'])) {
            $data['openBillsCount'] = $db->table('bills')
                ->where('tenant_id', $tenantId)
                ->where('status', 'open')
                ->countAllResults();
        }

        if (isset($keys['kpi_today_appointments'])) {
            $data['todayAppointmentsCount'] = $db->table('appointments')
                ->where('tenant_id', $tenantId)
                ->where('status !=', 'cancelled')
                ->where('start_at >=', $today . ' 00:00:00')
                ->where('start_at <=', $today . ' 23:59:59')
                ->countAllResults();
        }

        if (isset($keys['kpi_total_pets'])) {
            $data['totalPets'] = $db->table('pet_tenants')
                ->join('pets', 'pets.id = pet_tenants.pet_id')
                ->where('pet_tenants.tenant_id', $tenantId)
                ->where('pets.deleted_at', null)
                ->countAllResults();
        }

        if (isset($keys['kpi_low_stock']) || isset($keys['panel_low_stock'])) {
            $lowItems = $db->table('products')
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->where('active', 1)
                ->where('stock_qty <= min_stock', null, false)
                ->orderBy('stock_qty', 'ASC')
                ->limit(8)
                ->get()
                ->getResult();
            $data['lowStockItems'] = $lowItems;
            $data['lowStockCount'] = count($lowItems);
        }

        if (isset($keys['kpi_rating_avg'])) {
            $rStats = $db->table('reviews')
                ->select('ROUND(AVG(rating), 1) as avg_rating, COUNT(*) as cnt')
                ->where('tenant_id', $tenantId)
                ->where('moderation_status', 'approved')
                ->get()
                ->getRow();
            $data['ratingAvg'] = (float) ($rStats->avg_rating ?? 0);
            $data['ratingCount'] = (int) ($rStats->cnt ?? 0);
        }

        if (isset($keys['kpi_due_reminders'])) {
            $data['dueRemindersCount'] = count(ReminderEngine::getDueForTenant($tenantId));
        }

        if (isset($keys['kpi_hotel_occupancy'])) {
            $tenantRow = $db->table('tenants')->select('hotel_capacity')->where('id', $tenantId)->get()->getRow();
            $cap = max(1, (int) ($tenantRow->hotel_capacity ?? 15));
            $occ = $db->table('appointments')
                ->where('tenant_id', $tenantId)
                ->whereIn('type', ['hotel', 'daycare'])
                ->where('status !=', 'cancelled')
                ->where('start_at >=', $today . ' 00:00:00')
                ->where('start_at <=', $today . ' 23:59:59')
                ->countAllResults();
            $activeChk = $db->table('checkins')->where('tenant_id', $tenantId)->where('status', 'active')->countAllResults();
            $data['hotelCapacity'] = $cap;
            $data['hotelOccupied'] = max($occ, $activeChk);
        }

        if (isset($keys['chart_revenue_7d'])) {
            $labels = [];
            $values = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-{$i} days"));
                $labels[] = date('d/m', strtotime($d));
                $row = $db->table('cash_movements')
                    ->selectSum('amount')
                    ->where('tenant_id', $tenantId)
                    ->where('type', 'in')
                    ->where('occurred_at >=', $d . ' 00:00:00')
                    ->where('occurred_at <=', $d . ' 23:59:59')
                    ->get()
                    ->getRow();
                $values[] = round((float) ($row->amount ?? 0), 2);
            }
            $data['chartRevenue7d'] = ['labels' => $labels, 'values' => $values];
        }

        if (isset($keys['chart_payment_methods'])) {
            $pmRows = $db->table('cash_movements')
                ->select('payment_method, SUM(amount) as total')
                ->where('tenant_id', $tenantId)
                ->where('type', 'in')
                ->where('occurred_at >=', $monthStart)
                ->groupBy('payment_method')
                ->get()
                ->getResult();
            $pmLabelsMap = [
                'pix'         => 'Pix',
                'credit_card' => 'Crédito',
                'debit_card'  => 'Débito',
                'cash'        => 'Dinheiro',
                'gateway'     => 'Link Online',
            ];
            $pLabels = [];
            $pValues = [];
            foreach ($pmRows as $r) {
                $pLabels[] = $pmLabelsMap[$r->payment_method] ?? strtoupper((string) $r->payment_method);
                $pValues[] = round((float) $r->total, 2);
            }
            $data['chartPaymentMethods'] = ['labels' => $pLabels, 'values' => $pValues];
        }

        if (isset($keys['panel_upcoming_appointments'])) {
            $data['upcomingAppointments'] = $db->table('appointments')
                ->select('appointments.*, pets.name as pet_name, clients.name as tutor_name, services.name as service_name')
                ->join('pets', 'pets.id = appointments.pet_id')
                ->join('clients', 'clients.id = appointments.client_id')
                ->join('services', 'services.id = appointments.service_id')
                ->where('appointments.tenant_id', $tenantId)
                ->whereIn('appointments.status', ['scheduled', 'in_progress', 'ready'])
                ->where('appointments.start_at >=', $today . ' 00:00:00')
                ->orderBy('appointments.start_at', 'ASC')
                ->limit(6)
                ->get()
                ->getResult();
        }

        if (isset($keys['panel_active_checkins'])) {
            $data['activeCheckins'] = $db->table('checkins')
                ->select('checkins.*, pets.name as pet_name, pets.breed, clients.name as tutor_name')
                ->join('pets', 'pets.id = checkins.pet_id')
                ->join('clients', 'clients.id = pets.client_id')
                ->where('checkins.tenant_id', $tenantId)
                ->where('checkins.status', 'active')
                ->orderBy('checkins.checkin_time', 'DESC')
                ->limit(8)
                ->get()
                ->getResult();
        }

        if (isset($keys['panel_recent_reviews'])) {
            $data['recentReviews'] = $db->table('reviews')
                ->select('reviews.*, clients.name as tutor_name')
                ->join('clients', 'clients.id = reviews.client_id', 'left')
                ->where('reviews.tenant_id', $tenantId)
                ->orderBy('reviews.created_at', 'DESC')
                ->limit(4)
                ->get()
                ->getResult();
        }

        if (isset($keys['panel_public_page'])) {
            $data['tenantInfo'] = $db->table('tenants')
                ->select('company_name, slug, segment, business_type, service_mode, service_radius_km, is_verified, instagram, primary_color, secondary_color, city, state')
                ->where('id', $tenantId)
                ->get()
                ->getRow();
        }

        return $data;
    }
}
