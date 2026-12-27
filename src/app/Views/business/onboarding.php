<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuração Inicial | Maszkot</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; }
        .onb-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 32px; box-shadow: 0 10px 25px -5px rgba(15,23,42,0.08); }
        .seg-card { border: 2px solid #e2e8f0; border-radius: 14px; padding: 14px; cursor: pointer; transition: all .2s; background: #f8fafc; }
        .seg-card.active { border-color: #4f46e5; background: rgba(79,70,229,0.06); }
        .btn-premium { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border: none; color: #fff; border-radius: 12px; font-weight: 600; }
        .btn-premium:hover { color: #fff; opacity: .95; }
    </style>
</head>
<body class="py-5">
<div class="container" style="max-width: 860px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="mb-2"><img src="/img/logo-light-bg.png" alt="Maszkot" style="height: 36px; width: auto;"></div>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill mb-2">
                <i class="fas fa-gift me-1"></i> Período de Teste Gratuito: 14 dias liberados
            </span>
            <h2 class="fw-bold mb-1">Bem-vindo(a), <?= esc($userName) ?>!</h2>
            <p class="text-muted mb-0">Vamos configurar sua conta e deixar seu estabelecimento pronto para uso.</p>
        </div>
        <a href="/business/logout" class="btn btn-outline-secondary btn-sm">Sair</a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success mb-4"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-4"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <div class="onb-card">
        <form action="/business/onboarding" method="post">
            <?= csrf_field() ?>

            <?php if ($needsPassword): ?>
                <h5 class="fw-bold mb-3"><i class="fas fa-lock text-primary me-2"></i> 1. Defina sua senha de acesso</h5>
                <div class="row g-3 mb-4 pb-4 border-bottom">
                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold">Nova Senha (mín. 6 caracteres)</label>
                        <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="••••••">
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirm" class="form-label fw-semibold">Confirmar Senha</label>
                        <input type="password" name="password_confirm" id="password_confirm" class="form-control" required minlength="6" placeholder="••••••">
                    </div>
                </div>
            <?php endif; ?>

            <h5 class="fw-bold mb-3"><i class="fas fa-store text-primary me-2"></i> <?= $needsPassword ? '2.' : '1.' ?> Dados do seu Negócio ou Perfil Profissional</h5>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="company_name" class="form-label fw-semibold">Nome da Loja ou Seu Nome Profissional</label>
                    <input type="text" name="company_name" id="company_name" class="form-control" required placeholder="Ex: Petshop Amicão ou Ana — Pet Sitter" value="<?= esc(old('company_name')) ?>">
                </div>
                <div class="col-md-6">
                    <label for="slug" class="form-label fw-semibold">Link Personalizado da Sua Página</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">/</span>
                        <input type="text" name="slug" id="slug" class="form-control" placeholder="amicao" value="<?= esc(old('slug')) ?>">
                    </div>
                    <div class="form-text">Ex: <code><?= esc(base_url()) ?><span id="slugPreview">amicao</span></code></div>
                </div>
                <div class="col-md-4">
                    <label for="cnpj_cpf" class="form-label fw-semibold">CPF ou CNPJ</label>
                    <input type="text" name="cnpj_cpf" id="cnpj_cpf" class="form-control" required placeholder="000.000.000-00 ou CNPJ" value="<?= esc(old('cnpj_cpf')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="phone" class="form-label fw-semibold">WhatsApp de Atendimento</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="11999998888" value="<?= esc(old('phone')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="instagram" class="form-label fw-semibold"><i class="fab fa-instagram text-danger me-1"></i> Instagram (Opcional)</label>
                    <input type="text" name="instagram" id="instagram" class="form-control" placeholder="@seuperfil" value="<?= esc(old('instagram')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Cores da Sua Marca</label>
                    <div class="d-flex gap-2 align-items-center">
                        <input type="color" name="primary_color" id="primary_color" class="form-control form-control-color" value="<?= esc(old('primary_color') ?: '#4f46e5') ?>" title="Cor Primária">
                        <input type="color" name="secondary_color" id="secondary_color" class="form-control form-control-color" value="<?= esc(old('secondary_color') ?: '#7c3aed') ?>" title="Cor Secundária">
                        <span class="small text-muted">Primária & Secundária</span>
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-3 mb-4 bg-light border">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="business_type" class="form-label fw-semibold small mb-1">Tipo de Atuação</label>
                        <select name="business_type" id="business_type" class="form-select">
                            <option value="establishment" <?= old('business_type') === 'establishment' ? 'selected' : '' ?>>Estabelecimento Físico (Empresa)</option>
                            <option value="autonomous" <?= old('business_type') === 'autonomous' ? 'selected' : '' ?>>Profissional Autônomo (CPF / MEI)</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="service_mode" class="form-label fw-semibold small mb-1">Como você atende seus clientes?</label>
                        <select name="service_mode" id="service_mode" class="form-select">
                            <?php foreach (\App\Libraries\TenantHelper::SERVICE_MODES as $mk => $ml): ?>
                                <option value="<?= esc($mk) ?>" <?= old('service_mode') === $mk ? 'selected' : '' ?>><?= esc($ml) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="service_radius_km" class="form-label fw-semibold small mb-1">Raio a Domicílio (km)</label>
                        <input type="number" name="service_radius_km" id="service_radius_km" min="1" max="150" class="form-control" value="<?= esc(old('service_radius_km') ?: '10') ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="hide_exact_address" value="1" id="hide_exact_address" <?= old('hide_exact_address') ? 'checked' : '' ?>>
                            <label class="form-check-label small text-dark" for="hide_exact_address">
                                <strong>Privacidade de endereço:</strong> ocultar rua/número exato no mapa e na página pública (exibir apenas Cidade/Região e Raio de Atendimento — ideal para Pet Sitters, Dog Walkers e autônomos).
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <?= view('partials/geo_picker', ['geoInputClass' => 'form-control']) ?>

            <h5 class="fw-bold mb-2"><i class="fas fa-wand-magic-sparkles text-primary me-2"></i> <?= $needsPassword ? '3.' : '2.' ?> Qual a sua área de atuação?</h5>
            <p class="text-muted small mb-3">Escolha seu perfil (Estabelecimento ou Profissional Autônomo) para já deixarmos serviços iniciais prontos.</p>

            <?php $defaultSeg = old('segment') ?: 'petshop'; ?>
            <div class="small fw-bold text-uppercase text-muted mb-2">Estabelecimentos Físicos</div>
            <div class="row g-3 mb-3">
                <?php foreach ($segments as $segKey => $seg): ?>
                    <?php if (($seg['group'] ?? 'establishment') !== 'establishment') continue; ?>
                    <div class="col-md-6">
                        <label class="seg-card d-flex align-items-start gap-3 w-100 <?= $defaultSeg === $segKey ? 'active' : '' ?>" data-seg="<?= esc($segKey) ?>">
                            <input type="radio" name="segment" value="<?= esc($segKey) ?>" class="form-check-input mt-1" <?= $defaultSeg === $segKey ? 'checked' : '' ?> required>
                            <div>
                                <div class="fw-bold text-dark"><i class="fas <?= esc($seg['icon']) ?> text-primary me-1"></i> <?= esc($seg['label']) ?></div>
                                <div class="small text-muted"><?= esc($seg['desc']) ?></div>
                            </div>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="small fw-bold text-uppercase text-muted mb-2">Profissionais Autônomos (Pet Sitter, Passeador, Adestrador, Domiciliar)</div>
            <div class="row g-3 mb-4">
                <?php foreach ($segments as $segKey => $seg): ?>
                    <?php if (($seg['group'] ?? 'establishment') !== 'autonomous') continue; ?>
                    <div class="col-md-6">
                        <label class="seg-card d-flex align-items-start gap-3 w-100 <?= $defaultSeg === $segKey ? 'active' : '' ?>" data-seg="<?= esc($segKey) ?>">
                            <input type="radio" name="segment" value="<?= esc($segKey) ?>" class="form-check-input mt-1" <?= $defaultSeg === $segKey ? 'checked' : '' ?> required>
                            <div>
                                <div class="fw-bold text-dark"><i class="fas <?= esc($seg['icon']) ?> text-danger me-1"></i> <?= esc($seg['label']) ?></div>
                                <div class="small text-muted"><?= esc($seg['desc']) ?></div>
                            </div>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                <div class="fw-bold text-dark mb-2"><i class="fas fa-list-check text-success me-1"></i> Serviços sugeridos para iniciar já cadastrados:</div>
                <div id="suggestedServicesContainer" class="row g-2"></div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-premium px-5 py-3 fs-6">
                    <i class="fas fa-rocket me-2"></i> Concluir e Acessar Meu Painel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const segmentsData = <?= json_encode($segments) ?>;
const companyInput = document.getElementById('company_name');
const slugInput = document.getElementById('slug');
const slugPreview = document.getElementById('slugPreview');
let slugManuallyEdited = false;

function toSlug(str) {
    return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

companyInput.addEventListener('input', () => {
    if (!slugManuallyEdited) {
        const s = toSlug(companyInput.value);
        slugInput.value = s;
        slugPreview.textContent = s || 'amicao';
    }
});

slugInput.addEventListener('input', () => {
    slugManuallyEdited = slugInput.value.trim() !== '';
    slugPreview.textContent = toSlug(slugInput.value) || 'amicao';
});

function renderSuggestedServices(segKey) {
    const container = document.getElementById('suggestedServicesContainer');
    const seg = segmentsData[segKey];
    if (!seg) return;
    container.innerHTML = '';
    seg.services.forEach((srv, idx) => {
        const col = document.createElement('div');
        col.className = 'col-md-6';
        col.innerHTML = `
            <label class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-white border" style="cursor:pointer;">
                <span class="d-flex align-items-center gap-2">
                    <input type="checkbox" class="form-check-input m-0" name="starter_services[]" value="${idx}" checked>
                    <span class="small fw-semibold text-dark">${srv.name}</span>
                </span>
                <span class="badge bg-light text-dark border">R$ ${Number(srv.price).toFixed(2).replace('.', ',')}</span>
            </label>
        `;
        container.appendChild(col);
    });
}

document.querySelectorAll('input[name="segment"]').forEach(radio => {
    radio.addEventListener('change', (e) => {
        document.querySelectorAll('.seg-card').forEach(c => c.classList.remove('active'));
        e.target.closest('.seg-card').classList.add('active');
        const segInfo = segmentsData[e.target.value];
        if (segInfo) {
            const bt = document.getElementById('business_type');
            const sm = document.getElementById('service_mode');
            const ha = document.getElementById('hide_exact_address');
            if (bt && segInfo.group) bt.value = segInfo.group;
            if (sm && segInfo.default_mode) sm.value = segInfo.default_mode;
            if (ha) ha.checked = (segInfo.group === 'autonomous' && segInfo.default_mode === 'home_visit');
        }
        renderSuggestedServices(e.target.value);
    });
});

renderSuggestedServices(document.querySelector('input[name="segment"]:checked').value);
</script>
</body>
</html>
