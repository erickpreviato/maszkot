<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | Maszkot Tutor</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/icon-192.png">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Maszkot Pet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <?php
        $cliPrimary = \App\Libraries\TenantHelper::sanitizeHexColor(\App\Libraries\AuthSession::client('active_primary_color'), '#f43f5e');
        $cliSecondary = \App\Libraries\TenantHelper::sanitizeHexColor(\App\Libraries\AuthSession::client('active_secondary_color'), '#db2777');
        $cliContrast = \App\Libraries\TenantHelper::contrastTextColor($cliPrimary);
        $cliLogo = \App\Libraries\AuthSession::client('active_logo');
        $cliSlug = \App\Libraries\AuthSession::client('active_slug');
    ?>
    <style>
        :root {
            --bg-color: #f1f5f9;
            --navbar-bg: #ffffff;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --primary: <?= esc($cliPrimary) ?>;
            --primary-hover: <?= esc($cliSecondary) ?>;
            --primary-contrast: <?= esc($cliContrast) ?>;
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
            width: 260px;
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
            padding: 20px 22px;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .sidebar-menu {
            list-style: none;
            padding: 16px 10px 24px;
            margin: 0;
            flex: 1 1 auto;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
        }

        .sidebar-item {
            margin-bottom: 5px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar-link:hover, .sidebar-item.active .sidebar-link {
            color: #fff;
            background: rgba(244, 63, 94, 0.12);
            border-left: 4px solid var(--primary);
        }

        .sidebar-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* Main Content area */
        .main-wrapper {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        /* Top Navbar */
        .navbar-top {
            height: 75px;
            background: var(--navbar-bg);
            border-bottom: 1px solid var(--border-color);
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
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        }

        /* Table Contrast Fixes */
        .table-premium {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .table-premium th {
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-muted);
            font-weight: 600;
            padding: 15px 20px;
        }

        .table-premium td {
            padding: 15px 20px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main) !important;
            vertical-align: middle;
        }

        .btn-premium {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
            border: none;
            color: var(--primary-contrast);
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-premium:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.2);
            color: var(--primary-contrast);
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
            box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.15) !important;
        }

        .form-control-glass::placeholder {
            color: #94a3b8 !important;
            opacity: 1;
        }

        /* Mobile adjustments */
        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: -260px;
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

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand" style="-webkit-text-fill-color: initial; background: none;">
            <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 30px; width: auto;">
            <span class="badge bg-danger bg-opacity-75 text-white" style="font-size: 0.65rem;">TUTOR</span>
        </div>
        <ul class="sidebar-menu">
            <?php 
                $uri = service('uri');
                $segment = $uri->getSegment(2);
            ?>
            <li class="px-3 pb-1 text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.08em; color: #64748b;">Passaporte do Pet (Global)</li>
            <li class="sidebar-item <?= ($segment == 'dashboard' || $segment == '' || $segment == 'pet') ? 'active' : '' ?>">
                <a href="/meu-pet/dashboard" class="sidebar-link">
                    <i class="fas fa-shield-dog"></i> Meus Pets & Resumo
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'vaccines' ? 'active' : '' ?>">
                <a href="/meu-pet/vaccines" class="sidebar-link">
                    <i class="fas fa-syringe"></i> Vacinação Digital
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'mapa' ? 'active' : '' ?>">
                <a href="/meu-pet/mapa" class="sidebar-link">
                    <i class="fas fa-map-marked-alt"></i> Mapa de Parceiros
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'appointments' ? 'active' : '' ?>">
                <a href="/meu-pet/appointments" class="sidebar-link">
                    <i class="fas fa-calendar-check"></i> Meus Agendamentos
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'reviews' ? 'active' : '' ?>">
                <a href="/meu-pet/reviews" class="sidebar-link">
                    <i class="fas fa-star"></i> Avaliações
                </a>
            </li>
            <li class="px-3 pt-3 pb-1 text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.08em; color: #64748b;">Serviços & Financeiro</li>
            <li class="sidebar-item <?= $segment == 'timeline' ? 'active' : '' ?>">
                <a href="/meu-pet/timeline" class="sidebar-link">
                    <i class="fas fa-clock-rotate-left"></i> Linha do Tempo
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'spending' ? 'active' : '' ?>">
                <a href="/meu-pet/spending" class="sidebar-link">
                    <i class="fas fa-chart-pie"></i> Gastos do Pet
                </a>
            </li>
        </ul>
        <div class="p-3 border-top" style="border-color: #1e293b;">
            <button type="button" id="pwaInstallBtn" class="btn btn-primary btn-sm w-100 rounded-3 py-2 mb-2 d-none fw-semibold">
                <i class="fas fa-mobile-screen-button me-2"></i> Instalar App no Celular
            </button>
            <button type="button" id="pwaNotifyBtn" class="btn btn-outline-light btn-sm w-100 rounded-3 py-2" style="border-color: #334155;">
                <i class="fas fa-bell me-2"></i> Ativar Alertas
            </button>
        </div>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Top Navbar -->
        <nav class="navbar-top">
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-dark d-lg-none me-3" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <?php
                    $clientName = (string) \App\Libraries\AuthSession::client('client_name');
                    $clientEmail = (string) \App\Libraries\AuthSession::client('client_email');
                    $activeCompany = \App\Libraries\AuthSession::client('active_company_name');
                ?>
                <h5 class="mb-0 text-dark fw-bold d-none d-md-inline-block">Maszkot Tutor: <span class="text-secondary fw-normal"><?= esc($clientName) ?></span></h5>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <?php if ($activeCompany): ?>
                    <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-1 rounded-pill border" style="background: #f8fafc;">
                        <?php if (!empty($cliLogo)): ?>
                            <img src="<?= esc($cliLogo) ?>" alt="<?= esc($activeCompany) ?>" class="rounded-circle" style="width: 24px; height: 24px; object-fit: cover;">
                        <?php else: ?>
                            <span class="rounded-circle d-inline-block" style="width: 12px; height: 12px; background: var(--primary);"></span>
                        <?php endif; ?>
                        <span class="small text-dark fw-semibold"><?= esc($activeCompany) ?></span>
                        <?php if (!empty($cliSlug)): ?>
                            <a href="/<?= esc($cliSlug) ?>/agendar" class="badge bg-primary text-white text-decoration-none rounded-pill ms-1" title="Agendar Online">Agendar</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <a href="/meu-pet/mapa" class="d-none d-sm-inline-block badge bg-primary bg-opacity-10 text-primary text-decoration-none border px-3 py-2 rounded-pill">
                        <i class="fas fa-map-pin me-1"></i> Encontrar Parceiro
                    </a>
                <?php endif; ?>
                
                <button type="button" onclick="window.mzStartModuleTour && window.mzStartModuleTour()" class="btn btn-outline-primary btn-sm rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" title="Ver guia desta tela">
                    <i class="fas fa-question fa-xs"></i>
                </button>

                <div class="dropdown">
                    <button class="btn p-0 border-0 d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%); color: var(--primary-contrast);">
                            <?= esc(strtoupper(substr($clientName, 0, 2))) ?>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2" style="min-width: 235px;">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold text-dark small"><?= esc($clientName) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= esc($clientEmail) ?></div>
                        </li>
                        <li><a class="dropdown-item rounded-3 py-2 small" href="/meu-pet/account"><i class="fas fa-user-gear text-primary me-2"></i> Minha Conta & Privacidade</a></li>
                        <li><a class="dropdown-item rounded-3 py-2 small" href="/meu-pet/appointments"><i class="fas fa-calendar-check text-info me-2"></i> Meus Agendamentos</a></li>
                        <li><a class="dropdown-item rounded-3 py-2 small" href="/meu-pet/reviews"><i class="fas fa-star text-warning me-2"></i> Minhas Avaliações</a></li>
                        <li><a class="dropdown-item rounded-3 py-2 small" href="/meu-pet/help"><i class="fas fa-book-open text-primary me-2"></i> Guia Rápido & Ajuda</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item rounded-3 py-2 small text-danger fw-semibold" href="/meu-pet/logout"><i class="fas fa-sign-out-alt me-2"></i> Sair da Conta</a></li>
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

        // PWA Service Worker & Install Prompt
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }

        let deferredPwaPrompt = null;
        const installBtn = document.getElementById('pwaInstallBtn');
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPwaPrompt = e;
            if (installBtn) installBtn.classList.remove('d-none');
        });
        if (installBtn) {
            installBtn.addEventListener('click', async () => {
                if (!deferredPwaPrompt) return;
                deferredPwaPrompt.prompt();
                await deferredPwaPrompt.userChoice;
                deferredPwaPrompt = null;
                installBtn.classList.add('d-none');
            });
        }

        // Browser Notifications permission for Pet Ready / Reminder alerts
        const notifyBtn = document.getElementById('pwaNotifyBtn');
        if (notifyBtn) {
            if (!('Notification' in window)) {
                notifyBtn.classList.add('d-none');
            } else if (Notification.permission === 'granted') {
                notifyBtn.innerHTML = '<i class="fas fa-bell text-success me-2"></i> Alertas Ativos';
                notifyBtn.disabled = true;
            } else {
                notifyBtn.addEventListener('click', async () => {
                    const perm = await Notification.requestPermission();
                    if (perm === 'granted') {
                        notifyBtn.innerHTML = '<i class="fas fa-bell text-success me-2"></i> Alertas Ativos';
                        notifyBtn.disabled = true;
                        new Notification('Maszkot Tutor', {
                            body: 'Alertas ativados! Você será avisado quando seu pet estiver pronto para retirada.',
                            icon: '/img/icon-192.png'
                        });
                    }
                });
            }
        }
    </script>
    <?= view('partials/guided_tour', ['tourPortal' => 'client']) ?>
</body>
</html>
