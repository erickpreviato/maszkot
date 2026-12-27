<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Relatórios Operacionais e Analíticos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Occupancy rate -->
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-chart-line text-primary me-2"></i> Taxa de Ocupação de Creche / Hotel (Sazonalidade)</h5>
            <canvas id="occupancyChart" style="max-height: 280px;"></canvas>
        </div>
    </div>

    <!-- Ranking card -->
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-trophy text-warning me-2"></i> Ranking de Serviços</h5>
            
            <div class="d-flex flex-column gap-3">
                <?php if (count($ranking) > 0): ?>
                    <?php foreach (array_slice($ranking, 0, 3) as $idx => $rank): ?>
                        <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid var(--border-color);">
                            <div class="d-flex align-items-center">
                                <div class="avatar bg-light border rounded-3 d-flex align-items-center justify-content-center fw-bold me-3 text-dark" style="width: 36px; height: 36px;">
                                    #<?= $idx + 1 ?>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small"><?= esc($rank->name) ?></div>
                                    <div class="small text-muted mt-1"><?= (int) $rank->volume ?> atendimentos</div>
                                </div>
                            </div>
                            <span class="fw-bold text-success">R$ <?= number_format((float) $rank->total_revenue, 2, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        Sem dados suficientes de faturamento.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Overdue invoices / Inadimplência -->
    <div class="col-12 mt-4">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-hand-holding-dollar text-danger me-2"></i> Relatório de Inadimplência (Faturas em Atraso)</h5>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Tutor Responsável</th>
                            <th>Contato</th>
                            <th>Período Cobrança</th>
                            <th>Valor em Atraso</th>
                            <th>Status</th>
                            <th class="text-end">Ações de Cobrança</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($overdueBills) > 0): ?>
                            <?php foreach ($overdueBills as $bill): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($bill->tutor_name) ?></div>
                                    </td>
                                    <td class="text-success"><i class="fab fa-whatsapp me-1"></i> <?= esc($bill->phone) ?></td>
                                    <td class="text-secondary"><?= date('d/m/Y', strtotime($bill->cycle_start)) ?> a <?= date('d/m/Y', strtotime($bill->cycle_end)) ?></td>
                                    <td class="fw-bold text-danger">R$ <?= number_format((float) $bill->total_amount, 2, ',', '.') ?></td>
                                    <td>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-2">Vencida / Atrasada</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="https://api.whatsapp.com/send?phone=<?= urlencode(preg_replace('/\D+/', '', (string) $bill->phone)) ?>&text=Ol%C3%A1%2C+precisamos+conversar+sobre+a+sua+fatura+em+atraso+no+Maszkot." target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm">
                                            <i class="fab fa-whatsapp me-1"></i> Cobrar WhatsApp
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Excelente! Nenhuma inadimplência pendente neste mês.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('occupancyChart').getContext('2d');
    
    let purpleGrad = ctx.createLinearGradient(0, 0, 0, 260);
    purpleGrad.addColorStop(0, 'rgba(167, 139, 250, 0.4)');
    purpleGrad.addColorStop(1, 'rgba(167, 139, 250, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'],
            datasets: [{
                label: 'Taxa de Ocupação (%)',
                data: [30, 42, 50, 48, 76, 92, 60],
                backgroundColor: purpleGrad,
                borderColor: '#a78bfa',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: '#a78bfa',
                pointBorderColor: '#ffffff'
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
                        color: '#e2e8f0'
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
