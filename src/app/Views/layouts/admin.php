<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | Maszkot SaaS Admin</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/favicon.png">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-color: #f8fafc;
            --navbar-bg: #ffffff;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text-main: #1e293b;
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

        /* Sidebar styling - Dark sleek sidebar combined with light theme dashboard (highly professional) */
        .sidebar {
            width: 260px;
            background: #0f172a;
            border-right: 1px solid #1e293b;
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar-brand {
            padding: 24px;
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(to right, #818cf8, #f43f5e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 10px;
            margin: 0;
            flex-grow: 1;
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
            background: rgba(99, 102, 241, 0.15);
            border-left: 4px solid var(--primary);
        }

        .sidebar-link i {
            width: 20px;
            text-align: center;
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
            height: 70px;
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
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -2px rgba(0,0,0,0.05);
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

        /* Tables Contrast Fix */
        .table-premium {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .table-premium th {
            background: #f1f5f9;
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
            color: white;
            border-radius: 10px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-premium:hover {
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            color: #fff;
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

        .badge-suspended {
            background: rgba(239, 68, 68, 0.1);
            color: #991b1b;
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Form Controls Contrast Fix */
        .form-control-glass {
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 10px;
            padding: 10px 14px;
        }

        .form-control-glass:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15) !important;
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
            <span class="badge bg-warning text-dark" style="font-size: 0.65rem; letter-spacing: 0.05em;">SAAS</span>
        </div>
        <ul class="sidebar-menu">
            <?php 
                $uri = service('uri');
                $segment = $uri->getSegment(2);
            ?>
            <li class="sidebar-item <?= ($segment == 'dashboard' || $segment == '') ? 'active' : '' ?>">
                <a href="/super-admin/dashboard" class="sidebar-link">
                    <i class="fas fa-chart-line"></i> Dashboard
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'tenants' ? 'active' : '' ?>">
                <a href="/super-admin/tenants" class="sidebar-link">
                    <i class="fas fa-store"></i> Estabelecimentos
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'plans' ? 'active' : '' ?>">
                <a href="/super-admin/plans" class="sidebar-link">
                    <i class="fas fa-gem"></i> Planos & Limites
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'financial' ? 'active' : '' ?>">
                <a href="/super-admin/financial" class="sidebar-link">
                    <i class="fas fa-wallet"></i> Financeiro SaaS
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'settings' ? 'active' : '' ?>">
                <a href="/super-admin/settings" class="sidebar-link">
                    <i class="fas fa-building-columns"></i> Asaas & IA Moderação
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'reviews' ? 'active' : '' ?>">
                <a href="/super-admin/reviews" class="sidebar-link">
                    <i class="fas fa-shield-cat"></i> Moderação Reviews
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'emails' ? 'active' : '' ?>">
                <a href="/super-admin/emails" class="sidebar-link">
                    <i class="fas fa-envelopes-bulk"></i> Fila de E-mails
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'audit' ? 'active' : '' ?>">
                <a href="/super-admin/audit" class="sidebar-link">
                    <i class="fas fa-shield-halved"></i> Auditoria Global
                </a>
            </li>
        </ul>
        <div class="p-3 border-top" style="border-color: #1e293b;">
            <a href="/super-admin/logout" class="btn btn-outline-danger w-100 rounded-3 py-2">
                <i class="fas fa-sign-out-alt me-2"></i> Sair do Super Admin
            </a>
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
                <h4 class="mb-0 text-dark fw-bold">Administração Global</h4>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <span class="d-none d-sm-inline-block text-muted small">Status do Sistema: <strong class="text-success"><i class="fas fa-circle fa-xs me-1"></i> Operacional</strong></span>
                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                    SA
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
</body>
</html>
