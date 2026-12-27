<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Extrato Anual de Gastos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-0">Extrato de Gastos do Pet</h3>
        <span class="small text-muted">Acompanhe quanto você investe em estética, estadia e saúde.</span>
    </div>
    <div class="btn-group btn-group-sm" role="group">
        <a href="/meu-pet/spending" class="btn <?= empty($scopeAll) ? 'btn-dark' : 'btn-outline-dark' ?>">Estabelecimento Ativo</a>
        <a href="/meu-pet/spending?scope=all" class="btn <?= !empty($scopeAll) ? 'btn-dark' : 'btn-outline-dark' ?>">Consolidado (Todas as Lojas)</a>
    </div>
</div>

<div class="row g-4 justify-content-center">
    <!-- Graph -->
    <div class="col-lg-6">
        <div class="dashboard-card h-100 text-center">
            <h5 class="text-dark fw-bold text-start mb-4"><i class="fas fa-chart-pie text-primary me-2"></i> Divisão de Investimentos por Categoria</h5>
            
            <div style="max-height: 280px; position: relative;" class="my-4">
                <canvas id="spendingChart"></canvas>
            </div>
            
            <p class="text-muted small mt-3">Gráfico com base nas faturas pagas e comandas consolidadas.</p>
        </div>
    </div>

    <!-- Cards detailing categories -->
    <div class="col-lg-5">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-wallet text-danger me-2"></i> Extrato de Bem-Estar do Pet</h5>
            <div class="text-muted small mb-4">Veja onde você mais investe na felicidade e bem-estar do seu pet:</div>

            <div class="d-flex flex-column gap-3">
                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-soap"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Estética (Banho & Tosa)</div>
                            <div class="small text-muted mt-1">Higiene e tosa completa</div>
                        </div>
                    </div>
                    <span class="fw-bold text-dark">R$ <?= number_format((float) $spendData['esthetic'], 2, ',', '.') ?></span>
                </div>

                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center">
                        <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Estadia (Hotel & Creche)</div>
                            <div class="small text-muted mt-1">Diárias e pacotes mensais</div>
                        </div>
                    </div>
                    <span class="fw-bold text-dark">R$ <?= number_format((float) $spendData['hotel'], 2, ',', '.') ?></span>
                </div>

                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center">
                        <div class="bg-warning bg-opacity-10 text-warning rounded-3 p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark small">Saúde & Outros</div>
                            <div class="small text-muted mt-1">Consultas, vacinas e extras</div>
                        </div>
                    </div>
                    <span class="fw-bold text-dark">R$ <?= number_format((float) $spendData['other'], 2, ',', '.') ?></span>
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--border-color);">

            <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-bold">Total Acumulado:</span>
                <span class="fs-4 fw-bold text-success">
                    R$ <?= number_format((float) ($spendData['esthetic'] + $spendData['hotel'] + $spendData['other']), 2, ',', '.') ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('spendingChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Estética', 'Estadia', 'Saúde & Outros'],
            datasets: [{
                data: [
                    <?= json_encode((float) $spendData['esthetic']) ?>,
                    <?= json_encode((float) $spendData['hotel']) ?>,
                    <?= json_encode((float) $spendData['other']) ?>
                ],
                backgroundColor: ['#f43f5e', '#10b981', '#f59e0b'],
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#64748b',
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            }
        }
    });
</script>
<?= $this->endSection() ?>
