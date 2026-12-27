<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Dashboard Operacional<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-0">Visão Geral</h4>
        <div class="small text-muted">Seu painel personalizado com <?= count($layout) ?> widget(s) ativo(s).</div>
    </div>
    <a href="/business/dashboard/customize" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
        <i class="fas fa-sliders me-1"></i> Personalizar Dashboard
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php
    $hasChart = false;
    foreach ($layout as $w) {
        if (str_starts_with($w['key'], 'chart_')) {
            $hasChart = true;
            break;
        }
    }
    $d = $widgetData;
?>

<div class="row g-4">
    <?php foreach ($layout as $item): ?>
        <?php
            $wKey = $item['key'];
            $col = (int) $item['col'];
            $mdCol = $col <= 4 ? 6 : 12;
            $colClass = "col-12 col-md-{$mdCol} col-lg-{$col}";
        ?>
        <div class="<?= esc($colClass) ?>">

            <?php if ($wKey === 'kpi_active_checkins'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-hotel"></i></div>
                    <div class="text-muted small mb-1">Pets no Estabelecimento</div>
                    <h2 class="text-dark fw-bold mb-1"><?= (int) ($d['activeCheckinsCount'] ?? 0) ?></h2>
                    <div class="small text-success"><i class="fas fa-circle-check me-1"></i> Presentes agora</div>
                </div>

            <?php elseif ($wKey === 'kpi_today_revenue'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-wallet"></i></div>
                    <div class="text-muted small mb-1">Caixa de Hoje</div>
                    <h2 class="text-dark fw-bold mb-1">R$ <?= number_format((float) ($d['todayRevenue'] ?? 0), 2, ',', '.') ?></h2>
                    <div class="small text-muted">Entradas recebidas hoje</div>
                </div>

            <?php elseif ($wKey === 'kpi_month_revenue'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-chart-line"></i></div>
                    <div class="text-muted small mb-1">Faturamento do Mês</div>
                    <h2 class="text-dark fw-bold mb-1">R$ <?= number_format((float) ($d['monthRevenue'] ?? 0), 2, ',', '.') ?></h2>
                    <div class="small text-muted">Acumulado em <?= date('m/Y') ?></div>
                </div>

            <?php elseif ($wKey === 'kpi_open_bills'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div class="text-muted small mb-1">Comandas Abertas</div>
                    <h2 class="text-dark fw-bold mb-1"><?= (int) ($d['openBillsCount'] ?? 0) ?></h2>
                    <a href="/business/billing" class="small text-warning text-decoration-none fw-semibold">Ver comandas →</a>
                </div>

            <?php elseif ($wKey === 'kpi_today_appointments'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-calendar-check"></i></div>
                    <div class="text-muted small mb-1">Agendamentos de Hoje</div>
                    <h2 class="text-dark fw-bold mb-1"><?= (int) ($d['todayAppointmentsCount'] ?? 0) ?></h2>
                    <a href="/business/appointments" class="small text-primary text-decoration-none fw-semibold">Abrir agenda →</a>
                </div>

            <?php elseif ($wKey === 'kpi_total_pets'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-paw"></i></div>
                    <div class="text-muted small mb-1">Pets Cadastrados</div>
                    <h2 class="text-dark fw-bold mb-1"><?= (int) ($d['totalPets'] ?? 0) ?></h2>
                    <a href="/business/pets" class="small text-muted text-decoration-none">Ver todos os pets →</a>
                </div>

            <?php elseif ($wKey === 'kpi_low_stock'): ?>
                <?php $lowCnt = (int) ($d['lowStockCount'] ?? 0); ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-<?= $lowCnt > 0 ? 'danger' : 'success' ?> bg-opacity-10 text-<?= $lowCnt > 0 ? 'danger' : 'success' ?>"><i class="fas fa-boxes-stacked"></i></div>
                    <div class="text-muted small mb-1">Estoque Baixo</div>
                    <h2 class="fw-bold mb-1 <?= $lowCnt > 0 ? 'text-danger' : 'text-success' ?>"><?= $lowCnt ?></h2>
                    <a href="/business/products" class="small text-muted text-decoration-none"><?= $lowCnt > 0 ? 'Repor produtos →' : 'Estoque saudável ✓' ?></a>
                </div>

            <?php elseif ($wKey === 'kpi_rating_avg'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-star"></i></div>
                    <div class="text-muted small mb-1">Nota Média no Mapa</div>
                    <h2 class="text-dark fw-bold mb-1"><?= number_format((float) ($d['ratingAvg'] ?? 0), 1, ',', '.') ?> <span class="fs-5 text-warning">★</span></h2>
                    <a href="/business/reviews" class="small text-muted text-decoration-none"><?= (int) ($d['ratingCount'] ?? 0) ?> avaliação(ões) →</a>
                </div>

            <?php elseif ($wKey === 'kpi_due_reminders'): ?>
                <div class="dashboard-card h-100">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-wand-magic-sparkles"></i></div>
                    <div class="text-muted small mb-1">Lembretes de Retorno</div>
                    <h2 class="text-dark fw-bold mb-1"><?= (int) ($d['dueRemindersCount'] ?? 0) ?></h2>
                    <a href="/business/reminders" class="small text-primary text-decoration-none fw-semibold">Disparar convites →</a>
                </div>

            <?php elseif ($wKey === 'kpi_hotel_occupancy'): ?>
                <?php
                    $cap = max(1, (int) ($d['hotelCapacity'] ?? 15));
                    $occ = (int) ($d['hotelOccupied'] ?? 0);
                    $occPct = min(100, (int) round(($occ / $cap) * 100));
                    $barColor = $occPct >= 90 ? 'bg-danger' : ($occPct >= 70 ? 'bg-warning' : 'bg-success');
                ?>
                <div class="dashboard-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark"><i class="fas fa-bed text-info me-2"></i> Ocupação Hotel/Creche</span>
                            <span class="badge bg-light text-dark border"><?= $occ ?> / <?= $cap ?></span>
                        </div>
                        <div class="progress my-3" style="height: 12px; border-radius: 999px;">
                            <div class="progress-bar <?= $barColor ?>" style="width: <?= $occPct ?>%;"></div>
                        </div>
                        <div class="small text-muted"><?= $occPct ?>% ocupado hoje • <?= max(0, $cap - $occ) ?> vaga(s) livre(s)</div>
                    </div>
                    <div class="mt-3">
                        <a href="/business/appointments" class="btn btn-outline-primary btn-sm rounded-pill px-3">Gerenciar Vagas</a>
                    </div>
                </div>

            <?php elseif ($wKey === 'chart_revenue_7d'): ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-chart-area text-primary me-2"></i> Faturamento (Últimos 7 Dias)</h6>
                        <a href="/business/cashier" class="small text-decoration-none">Ver Caixa →</a>
                    </div>
                    <div style="height: 230px; position: relative;">
                        <canvas id="mzChartRevenue7d"></canvas>
                    </div>
                </div>

            <?php elseif ($wKey === 'chart_payment_methods'): ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-chart-pie text-success me-2"></i> Entradas por Forma (Mês)</h6>
                    </div>
                    <div style="height: 230px; position: relative;">
                        <?php if (!empty($d['chartPaymentMethods']['values'])): ?>
                            <canvas id="mzChartPayMethods"></canvas>
                        <?php else: ?>
                            <div class="h-100 d-flex align-items-center justify-content-center text-muted small text-center">
                                Nenhuma entrada registrada neste mês ainda.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($wKey === 'panel_quick_actions'): ?>
                <div class="dashboard-card h-100">
                    <h6 class="fw-bold text-dark mb-3"><i class="fas fa-bolt text-warning me-2"></i> Ações Rápidas</h6>
                    <div class="d-grid gap-2">
                        <?php if (\App\Libraries\Rbac::can('appointments.manage')): ?>
                            <a href="/business/appointments/new" class="btn btn-premium text-start py-2 px-3 d-flex align-items-center gap-2">
                                <i class="fas fa-calendar-plus"></i> Novo Agendamento
                            </a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\Rbac::can('products.manage')): ?>
                            <a href="/business/pos" class="btn btn-outline-primary text-start py-2 px-3 d-flex align-items-center gap-2 fw-semibold">
                                <i class="fas fa-cart-shopping"></i> Venda Rápida (Balcão)
                            </a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\Rbac::can('checkin.manage')): ?>
                            <a href="/business/checkin" class="btn btn-outline-success text-start py-2 px-3 d-flex align-items-center gap-2 fw-semibold">
                                <i class="fas fa-camera-retro"></i> Check-in / Diário com Foto
                            </a>
                        <?php endif; ?>
                        <?php if (\App\Libraries\Rbac::can('pets.manage')): ?>
                            <a href="/business/pets/new" class="btn btn-outline-dark text-start py-2 px-3 d-flex align-items-center gap-2 fw-semibold">
                                <i class="fas fa-paw"></i> Cadastrar Novo Pet
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($wKey === 'panel_upcoming_appointments'): ?>
                <?php $upApps = $d['upcomingAppointments'] ?? []; ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-calendar-days text-info me-2"></i> Próximos Agendamentos</h6>
                        <a href="/business/appointments" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Ver Agenda</a>
                    </div>
                    <?php if (count($upApps) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-premium mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Data / Hora</th>
                                        <th>Pet & Tutor</th>
                                        <th>Serviço</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($upApps as $ap): ?>
                                        <tr>
                                            <td class="text-nowrap fw-bold"><?= date('d/m H:i', strtotime($ap->start_at)) ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= esc($ap->pet_name) ?></div>
                                                <div class="text-muted"><?= esc($ap->tutor_name) ?></div>
                                                <?php if (!empty($ap->service_address)): ?>
                                                    <div class="text-primary"><i class="fas fa-house-user me-1"></i><?= esc($ap->service_address) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= esc($ap->service_name) ?>
                                                <?php if (($ap->source ?? '') === 'tutor_online'): ?>
                                                    <div><span class="badge bg-primary bg-opacity-10 text-primary">Online</span></div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4 small">Nenhum agendamento próximo.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($wKey === 'panel_active_checkins'): ?>
                <?php $actChecks = $d['activeCheckins'] ?? []; ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-door-open text-success me-2"></i> Pets Hospedados / Creche Hoje</h6>
                        <a href="/business/checkin" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Gerenciar</a>
                    </div>
                    <?php if (count($actChecks) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-premium mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Pet</th>
                                        <th>Tutor</th>
                                        <th>Entrada</th>
                                        <th class="text-end">Ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($actChecks as $chk): ?>
                                        <tr>
                                            <td class="fw-bold text-dark"><?= esc($chk->pet_name) ?> <span class="text-muted fw-normal">(<?= esc($chk->breed ?: 'S/R') ?>)</span></td>
                                            <td class="text-secondary"><?= esc($chk->tutor_name) ?></td>
                                            <td class="text-nowrap"><?= date('d/m H:i', strtotime($chk->checkin_time)) ?></td>
                                            <td class="text-end">
                                                <form action="/business/checkin/out/<?= (int) $chk->id ?>" method="post" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Check-out</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4 small">Nenhum pet hospedado neste momento.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($wKey === 'panel_low_stock'): ?>
                <?php $lowList = $d['lowStockItems'] ?? []; ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-triangle-exclamation text-danger me-2"></i> Alertas de Estoque Baixo</h6>
                        <a href="/business/products" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Ver Estoque</a>
                    </div>
                    <?php if (count($lowList) > 0): ?>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                            <?php foreach ($lowList as $pr): ?>
                                <li class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border">
                                    <div>
                                        <div class="fw-bold text-dark"><?= esc($pr->name) ?></div>
                                        <span class="text-danger fw-semibold">Restam <?= (int) $pr->stock_qty ?> <?= esc($pr->unit) ?></span>
                                        <span class="text-muted">(mín. <?= (int) $pr->min_stock ?>)</span>
                                    </div>
                                    <a href="/business/products/adjust/<?= (int) $pr->id ?>" class="btn btn-outline-primary btn-sm">Repor</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-center text-success py-4 small"><i class="fas fa-check-circle me-1"></i> Nenhum produto abaixo do estoque mínimo!</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($wKey === 'panel_recent_reviews'): ?>
                <?php $revs = $d['recentReviews'] ?? []; ?>
                <div class="dashboard-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-star text-warning me-2"></i> Últimas Avaliações</h6>
                        <a href="/business/reviews" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Ver Todas</a>
                    </div>
                    <?php if (count($revs) > 0): ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($revs as $rv): ?>
                                <div class="p-2 rounded-3 bg-light border small">
                                    <div class="d-flex justify-content-between">
                                        <strong class="text-dark"><?= esc(\App\Libraries\ReviewModerator::maskAuthorName($rv->tutor_name)) ?></strong>
                                        <span class="text-warning"><?= str_repeat('★', (int) $rv->rating) ?></span>
                                    </div>
                                    <div class="text-secondary mt-1"><?= esc(mb_strimwidth((string) ($rv->comment ?: 'Avaliação positiva'), 0, 110, '...')) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4 small">Nenhuma avaliação recebida ainda.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($wKey === 'panel_public_page'): ?>
                <?php $ti = $d['tenantInfo'] ?? null; ?>
                <div class="dashboard-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-globe text-primary me-2"></i> Sua Página Pública</h6>
                            <?php if ($ti && (int) ($ti->is_verified ?? 0) === 1): ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary"><i class="fas fa-circle-check me-1"></i> Verificado</span>
                            <?php endif; ?>
                        </div>
                        <p class="small text-muted mb-2">Compartilhe este link no WhatsApp e na bio do Instagram para receber agendamentos 24h:</p>
                        <?php $pubLink = rtrim(base_url(), '/') . '/' . ($ti->slug ?? ''); ?>
                        <div class="p-2 rounded-3 bg-light border d-flex justify-content-between align-items-center gap-2 mb-3">
                            <code class="small text-truncate"><?= esc($pubLink) ?></code>
                            <button type="button" class="btn btn-outline-dark btn-sm flex-shrink-0" onclick="navigator.clipboard.writeText(<?= esc(json_encode($pubLink)) ?>).then(() => alert('Link copiado!'))">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="/<?= esc($ti->slug ?? '') ?>" target="_blank" class="btn btn-premium btn-sm">Abrir Página</a>
                        <a href="/business/branding" class="btn btn-outline-secondary btn-sm">Personalizar Marca</a>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    <?php endforeach; ?>
</div>

<?php if ($hasChart): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    const revCtx = document.getElementById('mzChartRevenue7d');
    if (revCtx) {
        const revData = <?= json_encode($d['chartRevenue7d'] ?? ['labels' => [], 'values' => []]) ?>;
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: revData.labels,
                datasets: [{
                    label: 'Entradas (R$)',
                    data: revData.values,
                    backgroundColor: 'rgba(79, 70, 229, 0.78)',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const pmCtx = document.getElementById('mzChartPayMethods');
    if (pmCtx) {
        const pmData = <?= json_encode($d['chartPaymentMethods'] ?? ['labels' => [], 'values' => []]) ?>;
        new Chart(pmCtx, {
            type: 'doughnut',
            data: {
                labels: pmData.labels,
                datasets: [{
                    data: pmData.values,
                    backgroundColor: ['#10b981', '#4f46e5', '#06b6d4', '#f59e0b', '#ec4899']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
