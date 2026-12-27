<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Minhas Empresas / Unidades<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Minhas Empresas / Unidades</h3>
        <p class="text-muted small mb-0">Gerencie e alterne entre seus estabelecimentos com o mesmo login.</p>
    </div>
    <?php if (!empty($canCreateNew)): ?>
        <a href="/business/companies/new" class="btn btn-premium btn-sm">
            <i class="fas fa-plus me-1"></i> Nova Empresa / Filial
        </a>
    <?php endif; ?>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($companies as $comp): ?>
        <?php $isCurrent = ((int) $comp->id === (int) $activeTenantId); ?>
        <div class="col-md-6">
            <div class="dashboard-card h-100 d-flex flex-column <?= $isCurrent ? 'border-primary' : '' ?>" style="<?= $isCurrent ? 'border-width: 2px;' : '' ?>">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold"
                             style="width: 52px; height: 52px; overflow: hidden; background: <?= esc(\App\Libraries\TenantHelper::sanitizeHexColor($comp->primary_color)) ?>; color: <?= esc(\App\Libraries\TenantHelper::contrastTextColor($comp->primary_color ?: '#4f46e5')) ?>;">
                            <?php if (!empty($comp->logo)): ?>
                                <img src="<?= esc($comp->logo) ?>" alt="<?= esc($comp->company_name) ?>" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <i class="fas fa-store fa-lg"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h5 class="text-dark fw-bold mb-0"><?= esc($comp->company_name) ?></h5>
                            <div class="small text-muted">
                                <?php if (!empty($comp->slug)): ?>
                                    <a href="/<?= esc($comp->slug) ?>" target="_blank" class="text-decoration-none">/<?= esc($comp->slug) ?> <i class="fas fa-external-link-alt fa-xs"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($isCurrent): ?>
                        <span class="badge bg-success">Em uso</span>
                    <?php endif; ?>
                </div>

                <div class="small text-muted flex-grow-1 mb-3">
                    <div><strong>CNPJ/CPF:</strong> <?= esc($comp->cnpj_cpf) ?></div>
                    <div class="mt-1">
                        <strong>Status:</strong>
                        <?php if ($comp->subscription_status === 'trial'): ?>
                            <span class="badge bg-info bg-opacity-10 text-info border">Trial (<?= \App\Libraries\TenantHelper::trialDaysRemaining($comp->trial_ends_at) ?> dias restantes)</span>
                        <?php elseif ($comp->status === 'active'): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border">Ativo</span>
                        <?php else: ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger border">Suspenso</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <?php if (!empty($comp->slug)): ?>
                        <a href="/<?= esc($comp->slug) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-globe me-1"></i> Página Pública
                        </a>
                    <?php endif; ?>
                    <?php if (!$isCurrent && $comp->status === 'active'): ?>
                        <form action="/business/companies/switch" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tenant_id" value="<?= (int) $comp->id ?>">
                            <button type="submit" class="btn btn-premium btn-sm">
                                <i class="fas fa-right-left me-1"></i> Acessar esta Unidade
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
