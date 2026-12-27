<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Visão 360º: <?= esc($tenant->company_name) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <a href="/super-admin/tenants" class="small text-muted text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Voltar para Estabelecimentos</a>
        <h3 class="text-dark fw-bold mb-0 mt-1 d-flex align-items-center gap-2">
            <span><?= esc($tenant->company_name) ?></span>
            <?php if ((int) ($tenant->is_verified ?? 0) === 1): ?>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-6">
                    <i class="fas fa-circle-check me-1"></i> Verificado
                </span>
            <?php endif; ?>
        </h3>
        <div class="small text-muted">
            CNPJ/CPF: <?= esc($tenant->cnpj_cpf) ?>
            <?php if (!empty($tenant->slug)): ?>
                • Página Pública: <a href="/<?= esc($tenant->slug) ?>" target="_blank" class="text-primary">/<?= esc($tenant->slug) ?></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form action="/super-admin/tenants/verify/<?= (int) $tenant->id ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-<?= (int) ($tenant->is_verified ?? 0) === 1 ? 'secondary' : 'primary' ?> btn-sm">
                <i class="fas fa-circle-check me-1"></i>
                <?= (int) ($tenant->is_verified ?? 0) === 1 ? 'Remover Selo Verificado' : 'Conceder Selo Verificado' ?>
            </button>
        </form>
        <?php if ($tenant->status === 'active'): ?>
            <form action="/super-admin/tenants/impersonate/<?= (int) $tenant->id ?>" method="post" onsubmit="return confirm('Acessar o painel deste estabelecimento em Modo Suporte? Esta ação será registrada nos logs de auditoria.')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-premium btn-sm">
                    <i class="fas fa-user-secret me-1"></i> Acessar como Cliente (Suporte)
                </button>
            </form>
        <?php endif; ?>
        <form action="/super-admin/tenants/toggle/<?= (int) $tenant->id ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-<?= $tenant->status === 'active' ? 'danger' : 'success' ?> btn-sm">
                <i class="fas fa-<?= $tenant->status === 'active' ? 'lock' : 'lock-open' ?> me-1"></i>
                <?= $tenant->status === 'active' ? 'Suspender Acesso' : 'Reativar Estabelecimento' ?>
            </button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Health Score & Usage Metrics -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="small text-muted">Health Score (Engajamento)</div>
            <h2 class="fw-bold mb-1 text-<?= $healthScore >= 70 ? 'success' : ($healthScore >= 40 ? 'warning' : 'danger') ?>"><?= (int) $healthScore ?>/100</h2>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar bg-<?= $healthScore >= 70 ? 'success' : ($healthScore >= 40 ? 'warning' : 'danger') ?>" style="width: <?= (int) $healthScore ?>%;"></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="small text-muted">Base Cadastrada</div>
            <h4 class="fw-bold text-dark mb-0 mt-1"><?= (int) $petsCount ?> pets • <?= (int) $clientsCount ?> tutores</h4>
            <div class="small text-muted mt-1"><?= (int) $usersCount ?> usuários ativos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="small text-muted">Atividade no Mês</div>
            <h4 class="fw-bold text-dark mb-0 mt-1"><?= (int) $monthBills ?> vendas • <?= (int) $monthAppointments ?> agendas</h4>
            <div class="small text-muted mt-1">Responsável: <?= esc($owner->email ?? 'N/A') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="dashboard-card">
            <div class="small text-muted">Assinatura & Plano</div>
            <h5 class="fw-bold text-dark mb-0 mt-1"><?= esc($tenant->plan_name ?: 'Sem Plano') ?></h5>
            <div class="small text-muted mt-1">
                <?php if ($tenant->subscription_status === 'trial'): ?>
                    <span class="badge bg-info text-dark">Trial (<?= \App\Libraries\TenantHelper::trialDaysRemaining($tenant->trial_ends_at) ?>d restantes)</span>
                <?php else: ?>
                    Status: <strong><?= esc(strtoupper((string) $tenant->subscription_status)) ?></strong>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Actions: Extend Trial & Emit Asaas Charge -->
    <div class="col-lg-5">
        <div class="dashboard-card mb-4">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-gift text-info me-2"></i> Estender Período de Trial</h5>
            <form action="/super-admin/tenants/extend-trial/<?= (int) $tenant->id ?>" method="post" class="d-flex gap-2">
                <?= csrf_field() ?>
                <select name="days" class="form-control form-control-glass">
                    <option value="7">+7 dias de teste</option>
                    <option value="14" selected>+14 dias de teste</option>
                    <option value="30">+30 dias de teste</option>
                </select>
                <button type="submit" class="btn btn-outline-dark text-nowrap">Aplicar Trial</button>
            </form>
        </div>

        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> Gerar Cobrança SaaS (Asaas)</h5>
            <form action="/super-admin/tenants/charge-asaas/<?= (int) $tenant->id ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Descrição</label>
                    <input type="text" name="description" class="form-control form-control-glass" required value="Mensalidade Maszkot - <?= esc($tenant->plan_name ?: 'Assinatura') ?>">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Valor (R$)</label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control form-control-glass" required value="<?= esc($tenant->plan_price ?: '99.00') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Vencimento</label>
                        <input type="date" name="due_date" class="form-control form-control-glass" required value="<?= date('Y-m-d', strtotime('+5 days')) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-premium w-100">
                    <i class="fas fa-paper-plane me-1"></i> Emitir Cobrança via Asaas
                </button>
            </form>
        </div>
    </div>

    <!-- SaaS Invoices History for this Tenant -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-receipt text-success me-2"></i> Histórico de Faturas SaaS (Asaas)</h5>
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th># / Descrição</th>
                            <th>Vencimento</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($invoices) > 0): ?>
                            <?php foreach ($invoices as $inv): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark small">#<?= (int) $inv->id ?> — <?= esc($inv->description) ?></div>
                                        <?php if (!empty($inv->gateway_invoice_id)): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;">Asaas ID: <?= esc($inv->gateway_invoice_id) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= date('d/m/Y', strtotime($inv->due_date)) ?></td>
                                    <td class="fw-bold text-dark">R$ <?= number_format((float) $inv->amount, 2, ',', '.') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $inv->status === 'paid' ? 'success' : ($inv->status === 'overdue' ? 'danger' : 'warning') ?> text-<?= $inv->status === 'pending' ? 'dark' : 'white' ?>">
                                            <?= esc(strtoupper($inv->status)) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?php if (!empty($inv->payment_url)): ?>
                                            <a href="<?= esc($inv->payment_url) ?>" target="_blank" class="btn btn-outline-primary btn-sm me-1"><i class="fas fa-external-link-alt"></i></a>
                                        <?php endif; ?>
                                        <?php if ($inv->status !== 'paid'): ?>
                                            <form action="/super-admin/invoices/mark-paid/<?= (int) $inv->id ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-success btn-sm text-white">Quitar</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma fatura SaaS emitida para este estabelecimento ainda.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
