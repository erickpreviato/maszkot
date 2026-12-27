<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Marca, Perfil & Página Pública<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $primary = \App\Libraries\TenantHelper::sanitizeHexColor($tenant->primary_color, '#4f46e5');
    $secondary = \App\Libraries\TenantHelper::sanitizeHexColor($tenant->secondary_color, '#7c3aed');
    $publicUrl = rtrim(base_url(), '/') . '/' . ($tenant->slug ?: '');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Identidade Visual & Página Pública</h3>
        <p class="text-muted small mb-0">Personalize o logo, cores e link exclusivo do seu estabelecimento para compartilhar com seus clientes.</p>
    </div>
    <?php if (!empty($tenant->slug)): ?>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-dark btn-sm" onclick="copyPublicLink()">
                <i class="fas fa-copy me-1"></i> Copiar Link
            </button>
            <a href="/<?= esc($tenant->slug) ?>" target="_blank" class="btn btn-premium btn-sm">
                <i class="fas fa-external-link-alt me-1"></i> Abrir Página Pública
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-7">
        <div class="dashboard-card">
            <form action="/business/branding" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <h5 class="text-dark fw-bold mb-3"><i class="fas fa-link text-primary me-2"></i> Endereço e Marca</h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="company_name" class="form-label fw-semibold">Nome Público (Loja ou Profissional)</label>
                        <input type="text" name="company_name" id="company_name" class="form-control form-control-glass" required value="<?= esc($tenant->company_name) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="slug" class="form-label fw-semibold">Link Personalizado da Sua Página</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">/</span>
                            <input type="text" name="slug" id="slug" class="form-control form-control-glass" required value="<?= esc($tenant->slug) ?>" placeholder="amicao">
                        </div>
                        <div class="form-text">Link: <code id="publicLinkCode"><?= esc($publicUrl) ?></code></div>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-4 bg-light border">
                    <div class="fw-bold text-dark small mb-2"><i class="fas fa-briefcase text-primary me-1"></i> Perfil de Atuação & Atendimento</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1">Área de Atuação</label>
                            <select name="segment" class="form-control form-control-glass form-control-sm">
                                <?php foreach (\App\Libraries\TenantHelper::SEGMENTS as $sk => $sv): ?>
                                    <option value="<?= esc($sk) ?>" <?= ($tenant->segment ?? 'petshop') === $sk ? 'selected' : '' ?>><?= esc($sv['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small mb-1">Tipo de Conta</label>
                            <select name="business_type" class="form-control form-control-glass form-control-sm">
                                <option value="establishment" <?= ($tenant->business_type ?? 'establishment') === 'establishment' ? 'selected' : '' ?>>Estabelecimento Físico (Empresa)</option>
                                <option value="autonomous" <?= ($tenant->business_type ?? '') === 'autonomous' ? 'selected' : '' ?>>Profissional Autônomo (CPF / MEI)</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold small mb-1">Modalidade de Atendimento</label>
                            <select name="service_mode" class="form-control form-control-glass form-control-sm">
                                <?php foreach (\App\Libraries\TenantHelper::SERVICE_MODES as $mk => $ml): ?>
                                    <option value="<?= esc($mk) ?>" <?= ($tenant->service_mode ?? 'local') === $mk ? 'selected' : '' ?>><?= esc($ml) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small mb-1">Raio a Domicílio (km)</label>
                            <input type="number" name="service_radius_km" min="1" max="150" class="form-control form-control-glass form-control-sm" value="<?= (int) ($tenant->service_radius_km ?? 10) ?>">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="hide_exact_address" value="1" id="brandHideAddr" <?= (int) ($tenant->hide_exact_address ?? 0) === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label small text-dark" for="brandHideAddr">
                                    <strong>Privacidade de endereço:</strong> ocultar rua/número exato na página pública e no mapa (mostrar apenas Cidade/Região e Raio de Atendimento).
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="logo" class="form-label fw-semibold">Logo do Estabelecimento (JPG, PNG, WEBP — máx. 3MB)</label>
                        <input type="file" name="logo" id="logo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-glass">
                    </div>
                    <div class="col-md-3">
                        <label for="primary_color" class="form-label fw-semibold">Cor Primária</label>
                        <input type="color" name="primary_color" id="primary_color" class="form-control form-control-color w-100" style="height: 44px;" value="<?= esc($primary) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="secondary_color" class="form-label fw-semibold">Cor Secundária</label>
                        <input type="color" name="secondary_color" id="secondary_color" class="form-control form-control-color w-100" style="height: 44px;" value="<?= esc($secondary) ?>">
                    </div>
                </div>

                <h5 class="text-dark fw-bold mb-3 pt-3 border-top"><i class="fas fa-address-card text-primary me-2"></i> Cartão de Visita Público</h5>

                <div class="mb-3">
                    <label for="bio" class="form-label fw-semibold">Descrição / Apresentação</label>
                    <textarea name="bio" id="bio" rows="3" class="form-control form-control-glass" placeholder="Conte aos tutores sobre os cuidados e diferenciais do seu espaço..."><?= esc($tenant->bio) ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-semibold">WhatsApp Comercial</label>
                        <input type="text" name="phone" id="phone" class="form-control form-control-glass" placeholder="11999998888" value="<?= esc($tenant->phone) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="opening_hours" class="form-label fw-semibold">Horário de Funcionamento</label>
                        <input type="text" name="opening_hours" id="opening_hours" class="form-control form-control-glass" placeholder="Seg a Sáb: 08h às 19h" value="<?= esc($tenant->opening_hours) ?>">
                    </div>
                </div>

                <h5 class="text-dark fw-bold mb-3 pt-3 border-top"><i class="fab fa-instagram text-danger me-2"></i> Redes Sociais (Credibilidade na Página Pública)</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="instagram" class="form-label fw-semibold small mb-1"><i class="fab fa-instagram text-danger me-1"></i> Instagram (Padrão)</label>
                        <input type="text" name="instagram" id="instagram" class="form-control form-control-glass" placeholder="@seuperfil" value="<?= esc($tenant->instagram ?? '') ?>">
                        <div class="form-text">Ex.: <code>@petshopamicao</code> — aparece na sua página e no Mapa Maszkot.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="tiktok" class="form-label fw-semibold small mb-1"><i class="fab fa-tiktok me-1"></i> TikTok (Opcional)</label>
                        <input type="text" name="tiktok" id="tiktok" class="form-control form-control-glass" placeholder="@seuperfil" value="<?= esc($tenant->tiktok ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="facebook" class="form-label fw-semibold small mb-1"><i class="fab fa-facebook text-primary me-1"></i> Facebook (Opcional)</label>
                        <input type="text" name="facebook" id="facebook" class="form-control form-control-glass" placeholder="https://facebook.com/suapagina" value="<?= esc($tenant->facebook ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="website" class="form-label fw-semibold small mb-1"><i class="fas fa-globe text-secondary me-1"></i> Site Próprio (Opcional)</label>
                        <input type="text" name="website" id="website" class="form-control form-control-glass" placeholder="https://sualoja.com.br" value="<?= esc($tenant->website ?? '') ?>">
                    </div>
                </div>

                <?= view('partials/geo_picker', [
                    'geoAddress'    => old('address') ?? $tenant->address ?? '',
                    'geoCity'       => old('city') ?? $tenant->city ?? '',
                    'geoState'      => old('state') ?? $tenant->state ?? '',
                    'geoLat'        => old('latitude') ?? $tenant->latitude ?? '',
                    'geoLng'        => old('longitude') ?? $tenant->longitude ?? '',
                    'geoInputClass' => 'form-control form-control-glass',
                ]) ?>

                <div class="d-flex justify-content-end pt-3 border-top">
                    <button type="submit" class="btn btn-premium px-4 py-2">
                        <i class="fas fa-save me-2"></i> Salvar Identidade Visual
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Whitelabel Preview -->
    <div class="col-lg-5">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-eye text-primary me-2"></i> Pré-visualização ao Vivo</h5>
            <p class="text-muted small mb-3">Assim ficará o topo da sua página pública e o tema do portal do tutor quando ele selecionar seu estabelecimento:</p>

            <div class="rounded-4 overflow-hidden border shadow-sm">
                <div id="previewHero" class="p-4 text-center" style="background: linear-gradient(135deg, <?= esc($primary) ?> 0%, <?= esc($secondary) ?> 100%); color: <?= esc(\App\Libraries\TenantHelper::contrastTextColor($primary)) ?>;">
                    <div class="mx-auto mb-3 rounded-circle bg-white d-flex align-items-center justify-content-center shadow-sm" style="width: 72px; height: 72px; overflow: hidden;">
                        <?php if (!empty($tenant->logo)): ?>
                            <img src="<?= esc($tenant->logo) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <i class="fas fa-paw fa-2x" id="previewIcon" style="color: <?= esc($primary) ?>;"></i>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-1" id="previewName"><?= esc($tenant->company_name) ?></h5>
                    <p class="small mb-3" id="previewBio" style="opacity: 0.9;"><?= esc($tenant->bio ?: 'Cuidamos do seu pet com todo carinho.') ?></p>
                    <span class="badge bg-white text-dark px-3 py-2 rounded-pill shadow-sm">
                        <i class="fab fa-whatsapp text-success me-1"></i> Falar no WhatsApp
                    </span>
                </div>
                <div class="p-3 bg-white">
                    <div class="small text-muted mb-2"><i class="fas fa-clock me-1"></i> <span id="previewHours"><?= esc($tenant->opening_hours ?: 'Horário não informado') ?></span></div>
                    <div class="small text-muted mb-3"><i class="fas fa-location-dot me-1"></i> <span id="previewAddress"><?= esc($tenant->address ?: 'Endereço não informado') ?></span></div>
                    <div class="d-grid">
                        <span id="previewBtn" class="btn btn-sm fw-semibold py-2 rounded-3" style="background: <?= esc($primary) ?>; color: <?= esc(\App\Libraries\TenantHelper::contrastTextColor($primary)) ?>;">
                            Sou Cliente / Cadastrar Meu Pet
                        </span>
                    </div>
                </div>
            </div>

            <!-- Verification Status Badge -->
            <div class="mt-4 p-3 rounded-3 border <?= (int) ($tenant->is_verified ?? 0) === 1 ? 'bg-primary bg-opacity-10 border-primary border-opacity-25' : 'bg-light' ?>">
                <?php if ((int) ($tenant->is_verified ?? 0) === 1): ?>
                    <div class="fw-bold text-primary small"><i class="fas fa-circle-check me-1"></i> Selo Parceiro Verificado Ativo!</div>
                    <div class="text-muted" style="font-size: 0.78rem;"><?= esc($tenant->verification_note ?: 'Sua conta possui selo oficial de verificação no Mapa e na Vitrine.') ?></div>
                <?php else: ?>
                    <div class="fw-bold text-dark small"><i class="fas fa-shield-halved text-secondary me-1"></i> Selo Parceiro Verificado</div>
                    <div class="text-muted" style="font-size: 0.78rem;">Complete seus dados, Instagram e fotos abaixo. Após validação da equipe Maszkot, o selo azul de confiança aparece no seu perfil e no Mapa!</div>
                <?php endif; ?>
            </div>

            <!-- Showcase / Portfolio Photo Gallery (up to 6 photos) -->
            <div class="mt-4 pt-3 border-top">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-dark mb-0"><i class="fas fa-images text-primary me-1"></i> Galeria da Página Pública</h6>
                    <span class="badge bg-light text-dark border"><?= count($gallery ?? []) ?>/6 fotos</span>
                </div>
                <p class="text-muted small mb-3">Mostre fotos do seu espaço, banhos, passeios ou estrutura para gerar confiança imediata nos tutores:</p>

                <?php if (count($gallery ?? []) < 6): ?>
                    <form action="/business/branding/gallery" method="post" enctype="multipart/form-data" class="mb-3">
                        <?= csrf_field() ?>
                        <div class="mb-2">
                            <input type="file" name="gallery_photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm form-control-glass" required>
                        </div>
                        <div class="d-flex gap-2">
                            <input type="text" name="caption" class="form-control form-control-sm form-control-glass" placeholder="Legenda opcional (ex: Área de recreação)...">
                            <button type="submit" class="btn btn-primary btn-sm px-3 text-nowrap"><i class="fas fa-upload me-1"></i> Enviar</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (!empty($gallery)): ?>
                    <div class="row g-2">
                        <?php foreach ($gallery as $gp): ?>
                            <div class="col-4">
                                <div class="position-relative rounded-3 overflow-hidden border">
                                    <img src="<?= esc($gp->photo_path) ?>" alt="Foto" style="width:100%;height:78px;object-fit:cover;display:block;">
                                    <form action="/business/branding/gallery/delete/<?= (int) $gp->id ?>" method="post" style="position:absolute;top:4px;right:4px;" onsubmit="return confirm('Remover esta foto?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm p-0 d-flex align-items-center justify-content-center" style="width:22px;height:22px;border-radius:50%;font-size:0.65rem;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const baseUrlStr = <?= json_encode(rtrim(base_url(), '/') . '/') ?>;
function calcContrast(hex) {
    hex = hex.replace('#', '');
    const r = parseInt(hex.substr(0, 2), 16);
    const g = parseInt(hex.substr(2, 2), 16);
    const b = parseInt(hex.substr(4, 2), 16);
    return ((r * 299) + (g * 587) + (b * 114)) / 1000 >= 150 ? '#0f172a' : '#ffffff';
}
function updatePreview() {
    const p = document.getElementById('primary_color').value;
    const s = document.getElementById('secondary_color').value;
    const fg = calcContrast(p);
    const hero = document.getElementById('previewHero');
    hero.style.background = `linear-gradient(135deg, ${p} 0%, ${s} 100%)`;
    hero.style.color = fg;
    const btn = document.getElementById('previewBtn');
    btn.style.background = p;
    btn.style.color = fg;
    const icon = document.getElementById('previewIcon');
    if (icon) icon.style.color = p;
    document.getElementById('previewName').textContent = document.getElementById('company_name').value || 'Seu Estabelecimento';
    document.getElementById('previewBio').textContent = document.getElementById('bio').value || 'Cuidamos do seu pet com todo carinho.';
    document.getElementById('previewHours').textContent = document.getElementById('opening_hours').value || 'Horário não informado';
    document.getElementById('previewAddress').textContent = document.getElementById('address').value || 'Endereço não informado';
    document.getElementById('publicLinkCode').textContent = baseUrlStr + document.getElementById('slug').value;
}
['primary_color', 'secondary_color', 'company_name', 'bio', 'opening_hours', 'address', 'slug'].forEach(id => {
    document.getElementById(id).addEventListener('input', updatePreview);
});
function copyPublicLink() {
    const text = document.getElementById('publicLinkCode').textContent;
    navigator.clipboard.writeText(text).then(() => alert('Link copiado: ' + text));
}
</script>
<?= $this->endSection() ?>
