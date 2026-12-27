<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Gestão de Estabelecimentos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark font-weight-bold mb-0">Parceiros Credenciados</h3>
    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 rounded-2">Total: <?= count($tenants) ?></span>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Nome Fantasia / Razão Social</th>
                    <th>CNPJ / CPF</th>
                    <th>Plano Atual</th>
                    <th>Valor do Plano</th>
                    <th>Data Cadastro</th>
                    <th>Status</th>
                    <th class="text-end">Ações de Gestão</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tenants) > 0): ?>
                    <?php foreach ($tenants as $tenant): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark fs-6"><?= esc($tenant->company_name) ?></div>
                                <?php if (!empty($tenant->slug)): ?>
                                    <a href="/<?= esc($tenant->slug) ?>" target="_blank" class="small text-primary text-decoration-none">/<?= esc($tenant->slug) ?> <i class="fas fa-external-link-alt fa-xs"></i></a>
                                <?php endif; ?>
                                <?php if ((int) ($tenant->is_verified ?? 0) === 1): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary ms-1"><i class="fas fa-circle-check me-1"></i>Verificado</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary"><?= esc($tenant->cnpj_cpf) ?></td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 py-2 px-3 fw-semibold"><?= esc($tenant->plan_name ?? 'Sem Plano') ?></span>
                            </td>
                            <td class="fw-bold text-dark">R$ <?= number_format((float) ($tenant->plan_price ?? 0), 2, ',', '.') ?>/mês</td>
                            <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($tenant->created_at)) ?></td>
                            <td>
                                <?php if (($tenant->subscription_status ?? '') === 'trial' && $tenant->status === 'active'): ?>
                                    <span class="badge bg-info text-dark px-3 py-2 rounded-2">Trial (<?= \App\Libraries\TenantHelper::trialDaysRemaining($tenant->trial_ends_at ?? null) ?>d)</span>
                                <?php elseif ($tenant->status === 'active'): ?>
                                    <span class="badge bg-success text-white px-3 py-2 rounded-2">Ativo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger text-white px-3 py-2 rounded-2">Suspenso</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/super-admin/tenants/<?= (int) $tenant->id ?>" class="btn btn-outline-primary btn-sm me-1">
                                    <i class="fas fa-eye me-1"></i> Visão 360º
                                </a>
                                <form action="/super-admin/tenants/toggle/<?= (int) $tenant->id ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <?php if ($tenant->status === 'active'): ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Deseja realmente BLOQUEAR este estabelecimento por inadimplência?')">
                                            <i class="fas fa-lock me-1"></i> Bloquear Acesso
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-success btn-sm text-white" onclick="return confirm('Confirmar ATIVAÇÃO deste estabelecimento?')">
                                            <i class="fas fa-lock-open me-1"></i> Reativar / Desbloquear
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Nenhum estabelecimento cadastrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
