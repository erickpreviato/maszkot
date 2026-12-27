<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | Maszkot Gestão</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/favicon.png">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <?php
        $bizPrimary = \App\Libraries\TenantHelper::sanitizeHexColor(\App\Libraries\AuthSession::business('primary_color'), '#6366f1');
        $bizSecondary = \App\Libraries\TenantHelper::sanitizeHexColor(\App\Libraries\AuthSession::business('secondary_color'), '#7c3aed');
        $bizContrast = \App\Libraries\TenantHelper::contrastTextColor($bizPrimary);
        $bizSlug = \App\Libraries\AuthSession::business('slug');
        $bizLogo = \App\Libraries\AuthSession::business('logo');
        $bizSubStatus = \App\Libraries\AuthSession::business('subscription_status');
        $bizTrialEnds = \App\Libraries\AuthSession::business('trial_ends_at');
        $bizTrialDays = \App\Libraries\TenantHelper::trialDaysRemaining($bizTrialEnds);
    ?>
    <style>
        :root {
            --bg-color: #f1f5f9;
            --navbar-bg: #ffffff;
            --card-bg: #ffffff;
            --border-color: #cbd5e1;
            --primary: <?= esc($bizPrimary) ?>;
            --primary-gradient: linear-gradient(135deg, <?= esc($bizPrimary) ?> 0%, <?= esc($bizSecondary) ?> 100%);
            --primary-contrast: <?= esc($bizContrast) ?>;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            margin: 0;
            overflow-x: hidden;
        }

        /* Sidebar styling - Elegant dark sidebar with guaranteed internal scroll */
        .sidebar {
            width: 256px;
            background: #0f172a;
            border-right: 1px solid #1e293b;
            height: 100vh;
            max-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            padding: 18px 22px;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-shrink: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 14px 10px 24px;
            margin: 0;
            flex: 1 1 auto;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-menu::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 8px;
        }

        .sidebar-section {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 12px 14px 4px;
            font-weight: 700;
        }

        .sidebar-item {
            margin-bottom: 2px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 14px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.92rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar-link:hover, .sidebar-item.active .sidebar-link {
            color: #fff;
            background: rgba(255, 255, 255, 0.07);
            box-shadow: inset 3px 0 0 var(--primary);
        }

        .sidebar-link i {
            width: 18px;
            text-align: center;
            font-size: 0.98rem;
        }

        /* Main Content area */
        .main-wrapper {
            margin-left: 256px;
            width: calc(100% - 256px);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 10;
        }

        .user-menu-btn {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 5px 12px 5px 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .user-menu-btn:hover {
            border-color: var(--primary);
            background: #ffffff;
        }
        .user-dropdown-menu {
            min-width: 265px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 8px;
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.14);
        }
        .user-dropdown-menu .dropdown-item {
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #1e293b;
        }
        .user-dropdown-menu .dropdown-item:hover {
            background: #f1f5f9;
        }
        .user-dropdown-menu .dropdown-item i {
            width: 20px;
            text-align: center;
        }

        /* Top Navbar */
        .navbar-top {
            height: 70px;
            background: var(--navbar-bg);
            border-bottom: 1px solid #e2e8f0;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .content-body {
            padding: 30px;
            flex-grow: 1;
        }

        .dashboard-card {
            background: var(--card-bg);
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        /* Table Contrast Fixes */
        .table-premium {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            color: var(--text-main);
        }

        .table-premium th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: var(--text-muted);
            font-weight: 600;
            padding: 15px 20px;
        }

        .table-premium td {
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            color: var(--text-main) !important;
            vertical-align: middle;
        }

        .btn-premium {
            background: var(--primary-gradient);
            border: none;
            color: var(--primary-contrast);
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-premium:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
            color: var(--primary-contrast);
        }

        .badge-active {
            background: rgba(16, 185, 129, 0.1);
            color: #065f46;
            border: 1px solid rgba(16, 185, 129, 0.2);
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Form Controls Contrast Fixes */
        .form-control-glass {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 10px;
            padding: 10px 14px;
        }

        .form-control-glass:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15) !important;
        }

        .form-control-glass::placeholder {
            color: #94a3b8 !important;
            opacity: 1;
        }

        /* Mobile adjustments */
        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: -256px;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-wrapper {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <!-- Sidebar (Focused on Daily Operations; Account & Settings moved to Top-Right User Menu) -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <a href="/business/dashboard" class="d-flex align-items-center text-decoration-none">
                <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 30px; width: auto;">
            </a>
        </div>
        <ul class="sidebar-menu">
            <?php 
                $uri = service('uri');
                $segment = $uri->getSegment(2);
                $can = static fn (string $perm): bool => \App\Libraries\Rbac::can($perm);
            ?>
            <li class="sidebar-section pt-1">Operação Diária</li>
            <li class="sidebar-item <?= ($segment == 'dashboard' || $segment == '') ? 'active' : '' ?>">
                <a href="/business/dashboard" class="sidebar-link">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
            </li>
            <?php if ($can('appointments.manage')): ?>
            <li class="sidebar-item <?= $segment == 'appointments' ? 'active' : '' ?>">
                <a href="/business/appointments" class="sidebar-link">
                    <i class="fas fa-calendar-days"></i> Agenda & Reservas
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('checkin.manage')): ?>
            <li class="sidebar-item <?= $segment == 'checkin' ? 'active' : '' ?>">
                <a href="/business/checkin" class="sidebar-link">
                    <i class="fas fa-sign-in-alt"></i> Check-In / Out
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('products.manage')): ?>
            <li class="sidebar-item <?= $segment == 'pos' ? 'active' : '' ?>">
                <a href="/business/pos" class="sidebar-link">
                    <i class="fas fa-cart-shopping"></i> Venda Rápida (Balcão)
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('billing.manage')): ?>
            <li class="sidebar-item <?= $segment == 'billing' ? 'active' : '' ?>">
                <a href="/business/billing" class="sidebar-link">
                    <i class="fas fa-file-invoice-dollar"></i> Comandas & Faturas
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('packages.manage')): ?>
            <li class="sidebar-item <?= $segment == 'packages' ? 'active' : '' ?>">
                <a href="/business/packages" class="sidebar-link">
                    <i class="fas fa-box-open"></i> Pacotes & Sessões
                </a>
            </li>
            <?php endif; ?>

            <li class="sidebar-section">Cadastros</li>
            <?php if ($can('clients.manage')): ?>
            <li class="sidebar-item <?= $segment == 'clients' ? 'active' : '' ?>">
                <a href="/business/clients" class="sidebar-link">
                    <i class="fas fa-users"></i> Clientes (Tutores)
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('pets.manage')): ?>
            <li class="sidebar-item <?= $segment == 'pets' ? 'active' : '' ?>">
                <a href="/business/pets" class="sidebar-link">
                    <i class="fas fa-dog"></i> Pets Cadastrados
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('services.manage')): ?>
            <li class="sidebar-item <?= $segment == 'services' ? 'active' : '' ?>">
                <a href="/business/services" class="sidebar-link">
                    <i class="fas fa-list-check"></i> Serviços
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('products.manage')): ?>
            <li class="sidebar-item <?= $segment == 'products' ? 'active' : '' ?>">
                <a href="/business/products" class="sidebar-link">
                    <i class="fas fa-boxes-stacked"></i> Produtos & Estoque
                </a>
            </li>
            <?php endif; ?>

            <li class="sidebar-section">Gestão & Retenção</li>
            <?php if ($can('reminders.manage')): ?>
            <li class="sidebar-item <?= $segment == 'reminders' ? 'active' : '' ?>">
                <a href="/business/reminders" class="sidebar-link">
                    <i class="fas fa-wand-magic-sparkles"></i> Lembretes de Retorno
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('reviews.manage')): ?>
            <li class="sidebar-item <?= $segment == 'reviews' ? 'active' : '' ?>">
                <a href="/business/reviews" class="sidebar-link">
                    <i class="fas fa-star"></i> Avaliações
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('cashier.manage')): ?>
            <li class="sidebar-item <?= $segment == 'cashier' ? 'active' : '' ?>">
                <a href="/business/cashier" class="sidebar-link">
                    <i class="fas fa-cash-register"></i> Caixa & Comissões
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('employees.manage')): ?>
            <li class="sidebar-item <?= $segment == 'employees' ? 'active' : '' ?>">
                <a href="/business/employees" class="sidebar-link">
                    <i class="fas fa-user-shield"></i> Equipe
                </a>
            </li>
            <?php endif; ?>
            <?php if ($can('reports.view')): ?>
            <li class="sidebar-item <?= $segment == 'reports' ? 'active' : '' ?>">
                <a href="/business/reports" class="sidebar-link">
                    <i class="fas fa-chart-pie"></i> Relatórios
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Top Navbar -->
        <nav class="navbar-top">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-outline-dark d-lg-none me-2" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <?php if (!empty($bizLogo)): ?>
                    <img src="<?= esc($bizLogo) ?>" alt="Logo" class="rounded-3 border flex-shrink-0" style="width: 36px; height: 36px; object-fit: cover;">
                <?php endif; ?>
                <h4 class="mb-0 text-dark fw-bold text-truncate"><?= esc(\App\Libraries\AuthSession::business('company_name')) ?></h4>
                <?php if ($bizSubStatus === 'trial'): ?>
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-2 d-none d-xl-inline-block flex-shrink-0">
                        <i class="fas fa-gift me-1"></i> Teste Grátis: <?= (int) $bizTrialDays ?> dias restantes
                    </span>
                <?php endif; ?>
            </div>
            
            <?php
                $bizName = (string) \App\Libraries\AuthSession::business('name');
                $bizEmail = (string) \App\Libraries\AuthSession::business('email');
                $bizRole = \App\Libraries\AuthSession::business('role') === 'admin'
                    ? 'Dono / Admin'
                    : \App\Libraries\Rbac::getRoleLabel(\App\Libraries\AuthSession::business('employee_role'));
            ?>
            <div class="d-flex align-items-center gap-2">
                <?php if (!empty($bizSlug)): ?>
                    <a href="/<?= esc($bizSlug) ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-none d-md-inline-flex align-items-center gap-1" title="Abrir sua página pública">
                        <i class="fas fa-globe fa-xs"></i> /<?= esc($bizSlug) ?>
                    </a>
                <?php endif; ?>

                <button type="button" onclick="window.mzStartModuleTour && window.mzStartModuleTour()" class="btn btn-outline-primary btn-sm rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" title="Ver tutorial desta tela">
                    <i class="fas fa-question fa-xs"></i>
                </button>

                <div class="dropdown">
                    <button class="user-menu-btn dropdown-toggle" type="button" id="businessUserMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar text-white rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 36px; height: 36px; font-size: 0.85rem; background: var(--primary-gradient) !important;">
                            <?= esc(strtoupper(substr($bizName, 0, 2))) ?>
                        </div>
                        <div class="d-none d-sm-block text-start lh-sm">
                            <div class="fw-semibold text-dark" style="font-size: 0.86rem;"><?= esc($bizName) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;"><?= esc($bizRole) ?></div>
                        </div>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end user-dropdown-menu" aria-labelledby="businessUserMenu">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold text-dark small"><?= esc($bizName) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= esc($bizEmail) ?></div>
                            <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.7rem;"><?= esc($bizRole) ?></span>
                        </li>

                        <?php if ($can('branding.manage')): ?>
                        <li>
                            <a class="dropdown-item" href="/business/branding">
                                <i class="fas fa-palette text-primary me-2"></i> Marca & Página Pública
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (!empty($bizSlug)): ?>
                        <li>
                            <a class="dropdown-item" href="/<?= esc($bizSlug) ?>" target="_blank">
                                <i class="fas fa-external-link-alt text-info me-2"></i> Ver Minha Página (/<?= esc($bizSlug) ?>)
                            </a>
                        </li>
                        <?php endif; ?>
                        <li>
                            <a class="dropdown-item" href="/business/companies">
                                <i class="fas fa-building text-secondary me-2"></i> Minhas Unidades / Filiais
                            </a>
                        </li>
                        <?php if ($can('payments.manage')): ?>
                        <li>
                            <a class="dropdown-item" href="/business/payments">
                                <i class="fas fa-credit-card text-success me-2"></i> Recebimento Online (Pix/Cartão)
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($can('roles.manage')): ?>
                        <li>
                            <a class="dropdown-item" href="/business/roles">
                                <i class="fas fa-key text-warning me-2"></i> Cargos & Permissões da Equipe
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if ($can('whatsapp.view')): ?>
                        <li>
                            <a class="dropdown-item" href="/business/emails">
                                <i class="fas fa-envelope-open-text text-primary me-2"></i> E-mails Enviados
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="/business/whatsapp">
                                <i class="fas fa-bell text-info me-2"></i> Config. Notificações & WA
                            </a>
                        </li>
                        <?php endif; ?>

                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item" href="/business/help">
                                <i class="fas fa-book-open text-primary me-2"></i> Manual Completo & Ajuda
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item text-danger fw-semibold" href="/business/logout">
                                <i class="fas fa-sign-out-alt me-2"></i> Sair da Conta
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Content Body -->
        <div class="content-body">
            <?= $this->renderSection('content') ?>
        </div>
    </div>

    <!-- Bootstrap Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        if (toggle && sidebar) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
        }
    </script>
    <?= view('partials/guided_tour', ['tourPortal' => 'business']) ?>
</body>
</html>
