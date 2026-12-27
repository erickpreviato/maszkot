<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa de Estabelecimentos Parceiros | Maszkot</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .mz-top-nav {
            height: 64px;
            background: #0f172a;
            border-bottom: 1px solid #1e293b;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .mz-map-page-body {
            flex: 1;
            padding: 14px;
        }
        @media (max-width: 991.98px) {
            .mz-top-nav {
                height: 56px;
                padding: 0 12px;
            }
            .mz-top-nav img {
                height: 26px !important;
            }
            .mz-map-page-body {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <header class="mz-top-nav">
        <div class="d-flex align-items-center gap-3">
            <a href="/" class="d-flex align-items-center text-decoration-none">
                <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 32px; width: auto;">
            </a>
            <span class="d-none d-md-inline-block text-white-50 small border-start border-secondary ps-3">
                <i class="fas fa-map-location-dot text-info me-1"></i> Mapa de Pet Shops, Hotéis, Creches e Clínicas Parceiras
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($isClient): ?>
                <a href="/meu-pet/dashboard" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fas fa-dog me-1"></i> <span class="d-none d-sm-inline">Meu Portal</span><span class="d-sm-none">Portal</span>
                </a>
            <?php else: ?>
                <a href="/meu-pet/login" class="btn btn-outline-light btn-sm rounded-pill px-2 px-sm-3">
                    <i class="fas fa-sign-in-alt me-1"></i> Entrar
                </a>
                <a href="/business/register" class="btn btn-primary btn-sm rounded-pill px-2 px-sm-3 fw-semibold">
                    <i class="fas fa-store me-1"></i> <span class="d-none d-sm-inline">Cadastrar Loja/Perfil</span><span class="d-sm-none">Cadastrar</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="mz-map-page-body">
        <?= view('partials/partner_map_widget', [
            'tenants'   => $tenants,
            'linkedIds' => $linkedIds,
            'states'    => $states,
            'segments'  => $segments,
            'isClient'  => $isClient,
            'mapHeight' => 'calc(100vh - 96px)',
        ]) ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
