<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Painel Geral<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Stat 1: Total Tenants -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="fas fa-store"></i>
            </div>
            <div class="text-muted small">Estabelecimentos</div>
            <h2 class="text-dark fw-bold mb-0 mt-1"><?= $totalTenants ?></h2>
            <div class="small text-success mt-2 fw-semibold">
                <i class="fas fa-circle-check"></i> <?= $activeTenantsCount ?> ativos
            </div>
        </div>
    </div>
    <!-- Stat 2: MRR -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-success bg-opacity-10 text-success">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="text-muted small">MRR (Recorrência)</div>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format($mrr, 2, ',', '.') ?></h2>
            <div class="small text-success mt-2 fw-semibold">
                <i class="fas fa-arrow-trend-up"></i> +12% este mês
            </div>
        </div>
    </div>
    <!-- Stat 3: New Tenants -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="fas fa-plus"></i>
            </div>
            <div class="text-muted small">Novos Cadastros (Mês)</div>
            <h2 class="text-dark fw-bold mb-0 mt-1">+<?= $newTenantsThisMonth ?></h2>
            <div class="small text-muted mt-2">
                Cadastrados nos últimos 30 dias
            </div>
        </div>
    </div>
    <!-- Stat 4: Churn -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                <i class="fas fa-user-slash"></i>
            </div>
            <div class="text-muted small">Churn Rate</div>
            <h2 class="text-dark fw-bold mb-0 mt-1"><?= $churnRate ?></h2>
            <div class="small text-success mt-2 fw-semibold">
                <i class="fas fa-arrow-trend-down"></i> -0.4% vs mês ant.
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Chart Section -->
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-chart-line text-primary me-2"></i> Crescimento de Faturamento SaaS</h5>
            <canvas id="mrrChart" style="max-height: 320px;"></canvas>
        </div>
    </div>

    <!-- Server Health -->
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-heartbeat text-danger me-2"></i> Status dos Servidores</h5>
            
            <div class="d-flex flex-column gap-3">
                <?php foreach ($servers as $srv): ?>
                    <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid var(--border-color);">
                        <div>
                            <div class="fw-bold text-dark small"><?= $srv['name'] ?></div>
                            <div class="small text-muted mt-1">Conexão estável</div>
                        </div>
                        <span class="badge bg-<?= $srv['class'] ?> bg-opacity-10 text-<?= $srv['class'] ?> border border-<?= $srv['class'] ?> border-opacity-25 px-3 py-2 rounded-2 fw-semibold"><?= $srv['status'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent tenants table -->
    <div class="col-12 mt-4">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="text-dark fw-bold mb-0"><i class="fas fa-clock text-warning me-2"></i> Estabelecimentos Registrados Recentemente</h5>
                <a href="/super-admin/tenants" class="btn btn-premium btn-sm"><i class="fas fa-list me-1"></i> Ver Todos</a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Razão Social / Nome Fantasia</th>
                            <th>CNPJ / CPF</th>
                            <th>Plano Contratado</th>
                            <th>Data de Cadastro</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentTenants) > 0): ?>
                            <?php foreach ($recentTenants as $tenant): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($tenant->company_name) ?></div>
                                    </td>
                                    <td class="text-secondary"><?= esc($tenant->cnpj_cpf) ?></td>
                                    <td>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 py-2 px-3 fw-semibold"><?= esc($tenant->plan_name ?? 'Nenhum') ?></span>
                                    </td>
                                    <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($tenant->created_at)) ?></td>
                                    <td>
                                        <?php if ($tenant->status === 'active'): ?>
                                            <span class="badge bg-success text-white px-2 py-1">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger text-white px-2 py-1">Suspenso</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Nenhum estabelecimento cadastrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('mrrChart').getContext('2d');
    
    let purpleGradient = ctx.createLinearGradient(0, 0, 0, 300);
    purpleGradient.addColorStop(0, 'rgba(79, 70, 229, 0.3)');
    purpleGradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels ?? ['Dez', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai']) ?>,
            datasets: [{
                label: 'Receita SaaS (R$)',
                data: <?= json_encode($chartValues ?? [0, 0, 0, 0, 0, $mrr]) ?>,
                backgroundColor: purpleGradient,
                borderColor: '#4f46e5',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#4f46e5',
                pointBorderColor: '#ffffff',
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    grid: {
                        color: '#f1f5f9'
                    },
                    ticks: {
                        color: '#64748b',
                        font: {
                            family: 'Outfit'
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#64748b',
                        font: {
                            family: 'Outfit'
                        }
                    }
                }
            }
        }
    });
</script>
<?= $this->endSection() ?>
