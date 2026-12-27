<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Recebimento Online (Pix e Cartão)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h3 class="text-dark fw-bold mb-1">Gateways de Pagamento para Cobrar Tutores</h3>
    <p class="text-muted small mb-0">Escolha um ou mais provedores abaixo e informe suas credenciais (criptografadas com AES-256). O dinheiro cai direto na sua conta.</p>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($providers as $key => $meta): ?>
        <?php $cfg = $configured[$key] ?? ['is_active' => false, 'environment' => 'sandbox', 'has_key' => false, 'masked_key' => '', 'extra' => []]; ?>
        <div class="col-lg-6">
            <div class="dashboard-card h-100">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-white" style="width: 46px; height: 46px; background: <?= esc($meta['color']) ?>;">
                            <i class="fas <?= esc($meta['icon']) ?> fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="text-dark fw-bold mb-0"><?= esc($meta['name']) ?></h5>
                            <span class="badge bg-light text-dark border small"><?= esc($meta['badge']) ?></span>
                        </div>
                    </div>
                    <span class="badge bg-<?= $cfg['is_active'] ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= $cfg['is_active'] ? 'success' : 'secondary' ?> border px-3 py-2">
                        <?= $cfg['is_active'] ? 'Ativo' : 'Inativo' ?>
                    </span>
                </div>

                <p class="small text-muted mb-3"><?= esc($meta['desc']) ?></p>

                <form action="/business/payments" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="provider" value="<?= esc($key) ?>">

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_<?= esc($key) ?>" <?= $cfg['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark small" for="active_<?= esc($key) ?>">Habilitar <?= esc($meta['name']) ?> nas comandas</label>
                    </div>

                    <?php if ($meta['needs_key']): ?>
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Ambiente</label>
                                <select name="environment" class="form-control form-control-glass py-2">
                                    <option value="sandbox" <?= $cfg['environment'] === 'sandbox' ? 'selected' : '' ?>>Sandbox (Teste)</option>
                                    <option value="production" <?= $cfg['environment'] === 'production' ? 'selected' : '' ?>>Produção</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold"><?= esc($meta['key_label']) ?></label>
                                <input type="password" name="api_key" class="form-control form-control-glass py-2"
                                       placeholder="<?= $cfg['has_key'] ? 'Salva: ' . esc($cfg['masked_key']) . ' (deixe vazio p/ manter)' : 'Cole sua chave aqui' ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($meta['extra_field'])): ?>
                        <?php $ef = $meta['extra_field']; ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= esc($ef['label']) ?></label>
                            <input type="text" name="<?= esc($ef['key']) ?>" class="form-control form-control-glass py-2"
                                   placeholder="<?= esc($ef['placeholder']) ?>"
                                   value="<?= esc($cfg['extra'][$ef['key']] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <div class="text-end pt-2 border-top">
                        <button type="submit" class="btn btn-outline-dark btn-sm px-4">
                            <i class="fas fa-save me-1"></i> Salvar <?= esc($meta['name']) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
