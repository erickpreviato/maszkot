<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($tenant->company_name) ?> | Página Oficial</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: <?= esc($primary) ?>;
            --brand-secondary: <?= esc($secondary) ?>;
            --brand-contrast: <?= esc($contrastOnPrimary) ?>;
        }
        body {
            font-family: 'Outfit', sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .store-hero {
            background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);
            color: var(--brand-contrast);
            padding: 64px 0 88px;
        }
        .store-logo {
            width: 96px;
            height: 96px;
            border-radius: 24px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.16);
            overflow: hidden;
            margin: 0 auto 20px;
        }
        .store-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        }
        .btn-brand {
            --bs-btn-bg: var(--brand-primary);
            --bs-btn-border-color: var(--brand-primary);
            --bs-btn-color: var(--brand-contrast);
            --bs-btn-hover-bg: var(--brand-secondary);
            --bs-btn-hover-border-color: var(--brand-secondary);
            --bs-btn-hover-color: var(--brand-contrast);
            --bs-btn-active-bg: var(--brand-secondary);
            --bs-btn-active-color: var(--brand-contrast);
            background-color: var(--brand-primary) !important;
            color: var(--brand-contrast) !important;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            padding: 12px 22px;
            transition: opacity .2s, transform .2s, background-color .2s;
        }
        .btn-brand:hover, .btn-brand:focus, .btn-brand:active {
            background-color: var(--brand-secondary) !important;
            color: var(--brand-contrast) !important;
            opacity: .95;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.16);
        }
        .service-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px 18px;
            transition: border-color .2s;
        }
        .service-item:hover {
            border-color: var(--brand-primary);
        }
    </style>
</head>
<body>

<header class="store-hero text-center">
    <div class="container" style="max-width: 780px;">
        <div class="store-logo">
            <?php if (!empty($tenant->logo)): ?>
                <img src="<?= esc($tenant->logo) ?>" alt="<?= esc($tenant->company_name) ?>" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <i class="fas fa-paw fa-3x" style="color: var(--brand-primary);"></i>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2 mb-2">
            <span class="badge bg-white text-dark bg-opacity-75 px-3 py-2 rounded-pill fw-semibold">
                <?= esc($segmentLabel) ?>
            </span>
            <?php if (($tenant->business_type ?? 'establishment') === 'autonomous'): ?>
                <span class="badge bg-dark bg-opacity-50 text-white px-3 py-2 rounded-pill fw-semibold">
                    <i class="fas fa-user-check me-1"></i> Profissional Autônomo
                </span>
            <?php endif; ?>
            <span class="badge bg-white text-dark bg-opacity-75 px-3 py-2 rounded-pill fw-semibold">
                <i class="fas <?= ($tenant->service_mode ?? 'local') === 'home_visit' ? 'fa-house-chimney-user' : 'fa-store' ?> me-1"></i>
                <?= esc(\App\Libraries\TenantHelper::serviceModeBadge($tenant->service_mode ?? 'local', (int) ($tenant->service_radius_km ?? 10))) ?>
            </span>
        </div>

        <h1 class="fw-bold display-6 mb-2 d-inline-flex align-items-center justify-content-center gap-2 flex-wrap">
            <span><?= esc($tenant->company_name) ?></span>
            <?php if ((int) ($tenant->is_verified ?? 0) === 1): ?>
                <span class="badge bg-info text-dark fs-6 px-3 py-2 rounded-pill shadow-sm" title="<?= esc($tenant->verification_note ?: 'Parceiro verificado pela equipe Maszkot') ?>">
                    <i class="fas fa-circle-check text-primary me-1"></i> Verificado
                </span>
            <?php endif; ?>
        </h1>

        <?php if (!empty($reviewsCount)): ?>
            <div class="mb-2">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold shadow-sm">
                    <i class="fas fa-star me-1"></i> <?= number_format((float) $avgRating, 1, ',', '.') ?>
                    <span class="fw-normal">(<?= (int) $reviewsCount ?> avaliação<?= $reviewsCount > 1 ? 'ões' : '' ?> verificada<?= $reviewsCount > 1 ? 's' : '' ?>)</span>
                </span>
            </div>
        <?php endif; ?>

        <?php if (!empty($tenant->bio)): ?>
            <p class="lead fs-6 mb-4" style="opacity: 0.92;"><?= esc($tenant->bio) ?></p>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="/<?= esc($tenant->slug) ?>/agendar" class="btn btn-light fw-bold px-4 py-2 rounded-pill shadow-sm" style="color: var(--brand-primary);">
                <i class="fas fa-calendar-check me-2"></i> Agendar Online Agora
            </a>
            <?php if (!empty($tenant->phone)): ?>
                <?php $waPhone = preg_replace('/\D+/', '', (string) $tenant->phone); ?>
                <a href="https://api.whatsapp.com/send?phone=55<?= urlencode($waPhone) ?>&text=<?= urlencode('Olá! Vi a página do ' . $tenant->company_name . ' no Maszkot e gostaria de informações.') ?>"
                   target="_blank" rel="noopener noreferrer"
                   class="btn btn-light fw-semibold px-4 py-2 rounded-pill shadow-sm">
                    <i class="fab fa-whatsapp text-success me-2"></i> Chamar no WhatsApp
                </a>
            <?php endif; ?>

            <?php if ($isClient && $isLinked): ?>
                <a href="/meu-pet/dashboard" class="btn btn-dark fw-semibold px-4 py-2 rounded-pill shadow-sm">
                    <i class="fas fa-dog me-2"></i> Acessar Meu Portal de Tutor
                </a>
            <?php elseif ($isClient): ?>
                <form action="/<?= esc($tenant->slug) ?>/vincular" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-dark fw-semibold px-4 py-2 rounded-pill shadow-sm">
                        <i class="fas fa-link me-2"></i> Vincular Meus Pets a esta Loja
                    </button>
                </form>
            <?php else: ?>
                <a href="/meu-pet/register?store=<?= urlencode($tenant->slug) ?>" class="btn btn-dark fw-semibold px-4 py-2 rounded-pill shadow-sm">
                    <i class="fas fa-user-plus me-2"></i> Cadastrar Meu Pet Aqui
                </a>
                <a href="/meu-pet/login?store=<?= urlencode($tenant->slug) ?>" class="btn btn-outline-light fw-semibold px-4 py-2 rounded-pill">
                    <i class="fas fa-sign-in-alt me-2"></i> Já sou Cliente
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="container flex-grow-1" style="max-width: 920px; margin-top: -48px; margin-bottom: 48px;">
    <div class="row g-4">
        <!-- Info Card -->
        <div class="col-lg-4">
            <div class="store-card h-100">
                <h5 class="fw-bold mb-3"><i class="fas fa-circle-info me-2" style="color: var(--brand-primary);"></i> Informações</h5>

                <div class="d-flex flex-column gap-3 small">
                    <div>
                        <div class="text-muted">Horário de Funcionamento</div>
                        <div class="fw-semibold text-dark mt-1">
                            <i class="far fa-clock me-1" style="color: var(--brand-primary);"></i>
                            <?= esc($tenant->opening_hours ?: 'Consulte via WhatsApp') ?>
                        </div>
                    </div>
                    <div>
                        <div class="text-muted"><?= (int) ($tenant->hide_exact_address ?? 0) === 1 ? 'Região de Atendimento' : 'Endereço' ?></div>
                        <div class="fw-semibold text-dark mt-1">
                            <i class="fas fa-location-dot me-1" style="color: var(--brand-primary);"></i>
                            <?php if ((int) ($tenant->hide_exact_address ?? 0) === 1): ?>
                                <?= esc(trim(($tenant->city ?? '') . (!empty($tenant->state) ? '/' . $tenant->state : '')) ?: 'Consulte região') ?>
                                <div class="text-muted fw-normal mt-1"><?= esc(\App\Libraries\TenantHelper::serviceModeBadge($tenant->service_mode ?? 'home_visit', (int) ($tenant->service_radius_km ?? 10))) ?></div>
                            <?php else: ?>
                                <?= esc($tenant->address ?: 'Consulte via WhatsApp') ?>
                                <?php if (!empty($tenant->city) && !empty($tenant->state)): ?>
                                    <div class="text-muted fw-normal mt-1"><?= esc($tenant->city) ?>/<?= esc($tenant->state) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($tenant->latitude !== null && $tenant->longitude !== null): ?>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <?php if ((int) ($tenant->hide_exact_address ?? 0) !== 1): ?>
                                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($tenant->latitude . ',' . $tenant->longitude) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm rounded-pill">
                                        <i class="fas fa-route me-1"></i> Como Chegar
                                    </a>
                                <?php endif; ?>
                                <a href="/mapa" class="btn btn-outline-secondary btn-sm rounded-pill">
                                    <i class="fas fa-map-marked-alt me-1"></i> Ver Mapa Maszkot
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($tenant->phone)): ?>
                    <div>
                        <div class="text-muted">Telefone / WhatsApp</div>
                        <div class="fw-semibold text-success mt-1">
                            <i class="fab fa-whatsapp me-1"></i> <?= esc($tenant->phone) ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php
                        $igUrl = \App\Libraries\TenantHelper::instagramUrl($tenant->instagram ?? null);
                        $ttUrl = \App\Libraries\TenantHelper::tiktokUrl($tenant->tiktok ?? null);
                        $fbUrl = \App\Libraries\TenantHelper::safeExternalUrl($tenant->facebook ?? null);
                        $webUrl = \App\Libraries\TenantHelper::safeExternalUrl($tenant->website ?? null);
                    ?>
                    <?php if ($igUrl || $ttUrl || $fbUrl || $webUrl): ?>
                    <div>
                        <div class="text-muted mb-2">Redes Sociais & Site</div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($igUrl): ?>
                                <a href="<?= esc($igUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm rounded-pill fw-semibold text-white" style="background: linear-gradient(135deg, #f58529 0%, #dd2a7b 55%, #8134af 100%);">
                                    <i class="fab fa-instagram me-1"></i> <?= esc(\App\Libraries\TenantHelper::normalizeHandle($tenant->instagram)) ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($ttUrl): ?>
                                <a href="<?= esc($ttUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-dark btn-sm rounded-pill fw-semibold">
                                    <i class="fab fa-tiktok me-1"></i> <?= esc(\App\Libraries\TenantHelper::normalizeHandle($tenant->tiktok)) ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($fbUrl): ?>
                                <a href="<?= esc($fbUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold">
                                    <i class="fab fa-facebook me-1"></i> Facebook
                                </a>
                            <?php endif; ?>
                            <?php if ($webUrl): ?>
                                <a href="<?= esc($webUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-pill fw-semibold">
                                    <i class="fas fa-globe me-1"></i> Site
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ((int) ($tenant->is_verified ?? 0) === 1): ?>
                    <div class="p-2 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                        <div class="fw-bold text-primary"><i class="fas fa-circle-check me-1"></i> Parceiro Verificado Maszkot</div>
                        <div class="text-muted" style="font-size: 0.78rem;"><?= esc($tenant->verification_note ?: 'Identidade e dados cadastrais conferidos pela equipe Maszkot.') ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <hr class="my-4">
                <div class="small text-muted mb-2">Acompanhe vacinas, histórico de banhos, diárias e faturas direto no celular:</div>
                <?php if (!$isClient): ?>
                    <a href="/meu-pet/register?store=<?= urlencode($tenant->slug) ?>" class="btn btn-brand w-100">
                        Criar Passaporte do Meu Pet
                    </a>
                <?php else: ?>
                    <a href="/meu-pet/dashboard" class="btn btn-brand w-100">
                        Ir para Área do Tutor
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Services Catalog -->
        <div class="col-lg-8">
            <div class="store-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-list-check me-2" style="color: var(--brand-primary);"></i> Nossos Serviços</h5>
                    <span class="badge bg-light text-dark border"><?= count($services) ?> opções</span>
                </div>

                <?php if (count($services) > 0): ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($services as $srv): ?>
                            <div class="service-item d-flex justify-content-between align-items-center gap-3">
                                <div>
                                    <div class="fw-bold text-dark"><?= esc($srv->name) ?></div>
                                    <div class="small text-muted mt-1">
                                        <span class="me-3">
                                            <i class="fas fa-tag me-1"></i> <?= $srv->type === 'daily' ? 'Diária / Estadia' : 'Serviço Unitário' ?>
                                        </span>
                                        <?php if ((int) $srv->duration > 0): ?>
                                            <span><i class="far fa-clock me-1"></i> <?= (int) $srv->duration ?> min</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-end text-nowrap">
                                    <div class="fs-5 fw-bold" style="color: var(--brand-primary);">
                                        R$ <?= number_format((float) $srv->price, 2, ',', '.') ?>
                                    </div>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">
                                        <?= $srv->recurrence === 'monthly' ? 'Plano Mensal' : 'Avulso' ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-paw fa-2x mb-2 opacity-50"></i>
                        <p class="mb-0">Entre em contato pelo WhatsApp para consultar nossa tabela de serviços.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Portfolio / Showcase Gallery (when uploaded) -->
    <?php if (!empty($gallery)): ?>
    <div class="store-card mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="fas fa-images me-2" style="color: var(--brand-primary);"></i> Fotos do Espaço & Atendimentos</h5>
            <span class="badge bg-light text-dark border"><?= count($gallery) ?> foto(s)</span>
        </div>
        <div class="row g-3">
            <?php foreach ($gallery as $gp): ?>
                <div class="col-6 col-md-4">
                    <div class="rounded-4 overflow-hidden border bg-light h-100">
                        <a href="<?= esc($gp->photo_path) ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?= esc($gp->photo_path) ?>" alt="<?= esc($gp->caption ?: $tenant->company_name) ?>" style="width: 100%; height: 175px; object-fit: cover; display: block;">
                        </a>
                        <?php if (!empty($gp->caption)): ?>
                            <div class="p-2 small text-muted text-truncate"><?= esc($gp->caption) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Verified Reviews Section -->
    <div class="store-card mt-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-0"><i class="fas fa-star text-warning me-2"></i> Avaliações Verificadas</h5>
                <?php if (!empty($reviewsCount)): ?>
                    <div class="small text-muted">Nota média <strong><?= number_format((float) $avgRating, 1, ',', '.') ?> / 5,0</strong> baseada em <?= (int) $reviewsCount ?> cliente(s)</div>
                <?php endif; ?>
            </div>
            <a href="<?= $isClient ? '/meu-pet/reviews' : '/meu-pet/login?store=' . urlencode($tenant->slug) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                <i class="fas fa-pen me-1"></i> Deixar Avaliação
            </a>
        </div>

        <?php if (!empty($reviews)): ?>
            <div class="row g-3">
                <?php foreach ($reviews as $rv): ?>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-light border h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold small text-dark"><?= esc(\App\Libraries\ReviewModerator::maskAuthorName($rv->tutor_name)) ?></span>
                                <span class="text-warning small">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="<?= $i <= (int) $rv->rating ? 'fas' : 'far' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <?php if ((int) $rv->is_verified === 1): ?>
                                <div class="mb-2"><span class="badge bg-success bg-opacity-10 text-success" style="font-size: 0.7rem;"><i class="fas fa-check-circle me-1"></i> Cliente Verificado</span></div>
                            <?php endif; ?>
                            <p class="small text-secondary mb-2"><?= esc($rv->comment ?: 'Ótimo atendimento!') ?></p>
                            <?php if (!empty($rv->reply)): ?>
                                <div class="p-2 rounded-2 bg-white border-start border-3 small" style="border-color: var(--brand-primary) !important;">
                                    <strong style="color: var(--brand-primary);">Resposta da loja:</strong>
                                    <span class="text-muted"><?= esc($rv->reply) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-4 small">
                Ainda não há avaliações publicadas. Seja o primeiro tutor a avaliar este estabelecimento!
            </div>
        <?php endif; ?>
    </div>
</main>

<footer class="text-center py-3 border-top bg-white text-muted small">
    <span class="d-inline-flex align-items-center gap-2">
        Página oficial de <strong><?= esc($tenant->company_name) ?></strong> • Tecnologia
        <a href="/" class="text-decoration-none d-inline-flex align-items-center"><img src="/img/logo-light-bg.png" alt="Maszkot" style="height: 18px; width: auto;"></a>
    </span>
</footer>

</body>
</html>
