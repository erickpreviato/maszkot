<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Relatório Financeiro Global<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Stat 1: Total Active Billing -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="stat-icon bg-success bg-opacity-10 text-success">
                <i class="fas fa-money-bill-trend-up"></i>
            </div>
            <div class="text-muted small">Faturamento Ativo (Mensal)</div>
            <?php 
                $activeSum = 0;
                foreach ($activeTenants as $t) { $activeSum += $t->amount; }
            ?>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format($activeSum, 2, ',', '.') ?></h2>
            <div class="small text-success mt-2">
                Receita Recorrente do mês corrente
            </div>
        </div>
    </div>
    
    <!-- Stat 2: Total Suspended Billing -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
            <div class="text-muted small">Inadimplência Suspensa</div>
            <?php 
                $suspendedSum = 0;
                foreach ($suspendedTenants as $t) { $suspendedSum += $t->amount; }
            ?>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format($suspendedSum, 2, ',', '.') ?></h2>
            <div class="small text-danger mt-2">
                Inadimplências sob bloqueio
            </div>
        </div>
    </div>

    <!-- Stat 3: Conversion Projection -->
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="text-muted small">Projeção Anual Global</div>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format($activeSum * 12, 2, ',', '.') ?></h2>
            <div class="small text-success mt-2">
                Baseado no MRR atual acumulado
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Active Payments Table -->
    <div class="col-lg-6">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-circle-check text-success me-2"></i> Receitas Recorrentes Ativas (Mensalidades)</h5>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Estabelecimento</th>
                            <th>Plano Contratado</th>
                            <th>Valor Cobrado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($activeTenants) > 0): ?>
                            <?php foreach ($activeTenants as $tenant): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= $tenant->company_name ?></div>
                                    </td>
                                    <td class="text-secondary"><?= $tenant->plan_name ?></td>
                                    <td class="fw-bold text-success">R$ <?= number_format($tenant->amount, 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Nenhuma cobrança ativa cadastrada.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Blocked/Suspended Incomes -->
    <div class="col-lg-6">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-hand-holding-hand text-danger me-2"></i> Mensalidades em Atraso (Bloqueados)</h5>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Estabelecimento</th>
                            <th>Plano Contratado</th>
                            <th>Valor Atraso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($suspendedTenants) > 0): ?>
                            <?php foreach ($suspendedTenants as $tenant): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= $tenant->company_name ?></div>
                                    </td>
                                    <td class="text-secondary"><?= $tenant->plan_name ?></td>
                                    <td class="fw-bold text-danger">R$ <?= number_format($tenant->amount, 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Nenhum estabelecimento inadimplente! Excelente!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
