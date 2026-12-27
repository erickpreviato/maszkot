<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Cadastrar Nova Empresa / Filial<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-1"><i class="fas fa-store text-primary me-2"></i> Nova Empresa / Filial</h4>
            <p class="text-muted small mb-4">Crie uma nova unidade sob a sua conta administrativa (14 dias grátis inclusos).</p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/companies/new" method="post">
                <?= csrf_field() ?>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="company_name" class="form-label fw-semibold">Nome da Unidade</label>
                        <input type="text" name="company_name" id="company_name" class="form-control form-control-glass" required placeholder="Ex: Amicão Filial Sul" value="<?= esc(old('company_name')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="slug" class="form-label fw-semibold">Link Público (Slug)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">/</span>
                            <input type="text" name="slug" id="slug" class="form-control form-control-glass" placeholder="amicao-sul" value="<?= esc(old('slug')) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="cnpj_cpf" class="form-label fw-semibold">CNPJ ou CPF</label>
                        <input type="text" name="cnpj_cpf" id="cnpj_cpf" class="form-control form-control-glass" required value="<?= esc(old('cnpj_cpf')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="phone" class="form-label fw-semibold">WhatsApp Comercial</label>
                        <input type="text" name="phone" id="phone" class="form-control form-control-glass" value="<?= esc(old('phone')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Paleta da Marca</label>
                        <div class="d-flex gap-2">
                            <input type="color" name="primary_color" class="form-control form-control-color" value="#0d9488">
                            <input type="color" name="secondary_color" class="form-control form-control-color" value="#0284c7">
                        </div>
                    </div>
                </div>

                <?= view('partials/geo_picker', ['geoInputClass' => 'form-control form-control-glass']) ?>

                <div class="mb-3">
                    <label for="segment" class="form-label fw-semibold">Área de Atuação (sugere serviços iniciais)</label>
                    <select name="segment" id="segment" class="form-control form-control-glass" required>
                        <optgroup label="Estabelecimentos Físicos">
                            <?php foreach ($segments as $k => $seg): ?>
                                <?php if (($seg['group'] ?? 'establishment') !== 'establishment') continue; ?>
                                <option value="<?= esc($k) ?>"><?= esc($seg['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Profissionais Autônomos (CPF / MEI)">
                            <?php foreach ($segments as $k => $seg): ?>
                                <?php if (($seg['group'] ?? 'establishment') !== 'autonomous') continue; ?>
                                <option value="<?= esc($k) ?>"><?= esc($seg['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Tipo de Atuação</label>
                        <select name="business_type" class="form-control form-control-glass form-control-sm">
                            <option value="establishment">Estabelecimento Físico</option>
                            <option value="autonomous">Profissional Autônomo (CPF/MEI)</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Modalidade de Atendimento</label>
                        <select name="service_mode" class="form-control form-control-glass form-control-sm">
                            <?php foreach (\App\Libraries\TenantHelper::SERVICE_MODES as $mk => $ml): ?>
                                <option value="<?= esc($mk) ?>"><?= esc($ml) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Raio (km)</label>
                        <input type="number" name="service_radius_km" min="1" max="150" value="10" class="form-control form-control-glass form-control-sm">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="hide_exact_address" value="1" id="newCompHideAddr">
                            <label class="form-check-label small" for="newCompHideAddr">Ocultar endereço exato no mapa/página pública (mostrar apenas Cidade e Raio)</label>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="fw-semibold text-dark small mb-2">Serviços sugeridos:</div>
                    <div id="newCompServices" class="row g-2"></div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/companies" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Criar Unidade</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const segs = <?= json_encode($segments) ?>;
const segSelect = document.getElementById('segment');
function renderNewCompServices(k) {
    const box = document.getElementById('newCompServices');
    box.innerHTML = '';
    (segs[k]?.services || []).forEach((s, i) => {
        const d = document.createElement('div');
        d.className = 'col-md-6';
        d.innerHTML = `<label class="d-flex align-items-center justify-content-between p-2 rounded-2 bg-white border small" style="cursor:pointer;">
            <span><input type="checkbox" class="form-check-input me-2" name="starter_services[]" value="${i}" checked>${s.name}</span>
            <span class="text-muted">R$ ${Number(s.price).toFixed(2).replace('.', ',')}</span>
        </label>`;
        box.appendChild(d);
    });
}
segSelect.addEventListener('change', e => renderNewCompServices(e.target.value));
renderNewCompServices(segSelect.value);
</script>
<?= $this->endSection() ?>
