<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | Maszkot Tutor</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-color: #f1f5f9;
            --navbar-bg: #ffffff;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --primary: #f43f5e;
            --primary-hover: #e11d48;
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

        /* Sidebar styling - Elegant dark sidebar */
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
            background: linear-gradient(to right, #f43f5e, #c084fc);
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
            background: linear-gradient(135deg, var(--primary) 0%, #db2777 100%);
            border: none;
            color: white;
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-premium:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(244, 63, 94, 0.4);
            color: #fff;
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
        <div class="sidebar-brand">
            <i class="fas fa-paw"></i> Meu Pet
        </div>
        <ul class="sidebar-menu">
            <?php 
                $uri = service('uri');
                $segment = $uri->getSegment(2);
            ?>
            <li class="sidebar-item <?= ($segment == 'dashboard' || $segment == '') ? 'active' : '' ?>">
                <a href="/meu-pet/dashboard" class="sidebar-link">
                    <i class="fas fa-shield-dog"></i> Dashboard & Pets
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'vaccines' ? 'active' : '' ?>">
                <a href="/meu-pet/vaccines" class="sidebar-link">
                    <i class="fas fa-syringe"></i> Vacinação Digital
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'timeline' ? 'active' : '' ?>">
                <a href="/meu-pet/timeline" class="sidebar-link">
                    <i class="fas fa-clock-rotate-left"></i> Histórico / Linha do Tempo
                </a>
            </li>
            <li class="sidebar-item <?= $segment == 'spending' ? 'active' : '' ?>">
                <a href="/meu-pet/spending" class="sidebar-link">
                    <i class="fas fa-chart-pie"></i> Gastos do Pet
                </a>
            </li>
        </ul>
        <div class="p-3 border-top" style="border-color: #1e293b;">
            <a href="/logout" class="btn btn-outline-danger w-100 rounded-3 py-2">
                <i class="fas fa-sign-out-alt me-2"></i> Sair do Portal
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
                <h5 class="mb-0 text-dark fw-bold d-none d-md-inline-block">Maszkot Tutor: <span class="text-secondary fw-normal"><?= session()->get('client_name') ?></span></h5>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <span class="d-none d-sm-inline-block text-secondary small">Estabelecimento Ativo: <strong class="text-dark"><?= session()->get('active_company_name') ?></strong></span>
                
                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary) 0%, #db2777 100%) !important;">
                    <?= strtoupper(substr(session()->get('client_name'), 0, 2)) ?>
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
