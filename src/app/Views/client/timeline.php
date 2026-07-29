<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Rotina & Histórico de Atendimentos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-clock-rotate-left text-primary me-2"></i> Rotina & Linha do Tempo de Consumo (Transparência)</h5>
            <p class="text-muted small mb-4">Veja tudo o que aconteceu na rotina dos seus pets dentro deste estabelecimento:</p>

            <!-- Gorgeous native-style Timeline -->
            <div class="position-relative ps-4 border-start" style="border-color: var(--border-color) !important; border-width: 3px !important; margin-left: 20px;">
                <?php if (count($timeline) > 0): ?>
                    <?php foreach ($timeline as $evt): ?>
                        <div class="mb-5 position-relative">
                            <!-- Bullet Icon anchor -->
                            <div class="position-absolute rounded-circle d-flex align-items-center justify-content-center fw-bold border" 
                                 style="width: 38px; height: 38px; left: -39px; top: -5px; z-index: 10;
                                        background: <?= $evt['event_type'] === 'checkin' ? 'rgba(16, 185, 129, 0.15)' : 'rgba(99, 102, 241, 0.15)' ?>;
                                        border-color: <?= $evt['event_type'] === 'checkin' ? 'var(--success)' : 'var(--primary)' ?> !important;
                                        color: <?= $evt['event_type'] === 'checkin' ? 'var(--success)' : 'var(--primary)' ?>;">
                                <i class="fas <?= $evt['event_type'] === 'checkin' ? 'fa-sign-in-alt' : 'fa-paw' ?>"></i>
                            </div>

                            <div class="p-4 rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="text-dark fw-bold mb-0">
                                        Pet: <span class="text-primary"><?= $evt['pet_name'] ?></span>
                                    </h6>
                                    <span class="text-muted small fw-semibold">
                                        <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y H:i', strtotime($evt['event_time'])) ?>
                                    </span>
                                </div>

                                <div class="text-muted small mt-2">
                                    <?php if ($evt['event_type'] === 'checkin'): ?>
                                        <div class="text-success fw-bold mb-1"><i class="fas fa-circle-check me-1"></i> Entrada na Creche / Hotel efetuada!</div>
                                        <span>O pet deu entrada no estabelecimento para recreação ou hospedagem.</span>
                                        <?php if ($evt['checkout_time']): ?>
                                            <div class="text-danger small mt-2 fw-semibold">
                                                <i class="fas fa-circle-xmark me-1"></i> Saída efetuada em: <?= date('d/m/Y H:i', strtotime($evt['checkout_time'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-warning small mt-2 fw-semibold">
                                                <i class="fas fa-circle-play me-1"></i> Ativo no hotel neste momento!
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="text-dark fw-semibold mb-1"><i class="fas fa-circle-dot text-primary me-1"></i> Serviço Realizado: *<?= $evt['service_name'] ?>*</div>
                                        <span>Consumo lançado na fatura mensal consolidada do tutor.</span>
                                        <?php if ($evt['employee_name']): ?>
                                            <div class="small mt-2" style="color: var(--text-muted);">
                                                <i class="fas fa-user-tie me-1"></i> Atendido por: <strong><?= $evt['employee_name'] ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="far fa-calendar-times fa-2x mb-3 text-secondary"></i>
                        <h5>Nenhuma atividade ou consumo registrado para seus pets recentemente.</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
