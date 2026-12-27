<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Rotina & Histórico de Atendimentos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="text-dark fw-bold mb-0"><i class="fas fa-clock-rotate-left text-primary me-2"></i> Linha do Tempo de Atendimentos</h5>
                <div class="btn-group btn-group-sm" role="group">
                    <a href="/meu-pet/timeline" class="btn <?= empty($scopeAll) ? 'btn-dark' : 'btn-outline-dark' ?>">Estabelecimento Ativo</a>
                    <a href="/meu-pet/timeline?scope=all" class="btn <?= !empty($scopeAll) ? 'btn-dark' : 'btn-outline-dark' ?>">Todos os Estabelecimentos</a>
                </div>
            </div>
            <p class="text-muted small mb-4">Veja tudo o que aconteceu na rotina dos seus pets:</p>

            <div class="position-relative ps-4 border-start" style="border-color: var(--border-color) !important; border-width: 3px !important; margin-left: 20px;">
                <?php if (count($timeline) > 0): ?>
                    <?php foreach ($timeline as $evt): ?>
                        <div class="mb-5 position-relative">
                            <div class="position-absolute rounded-circle d-flex align-items-center justify-content-center fw-bold border" 
                                 style="width: 38px; height: 38px; left: -39px; top: -5px; z-index: 10;
                                        background: <?= $evt['event_type'] === 'checkin' ? 'rgba(16, 185, 129, 0.15)' : ($evt['event_type'] === 'diary' ? 'rgba(236, 72, 153, 0.15)' : 'rgba(99, 102, 241, 0.15)') ?>;
                                        border-color: <?= $evt['event_type'] === 'checkin' ? '#10b981' : ($evt['event_type'] === 'diary' ? '#ec4899' : 'var(--primary)') ?> !important;
                                        color: <?= $evt['event_type'] === 'checkin' ? '#10b981' : ($evt['event_type'] === 'diary' ? '#ec4899' : 'var(--primary)') ?>;">
                                <i class="fas <?= $evt['event_type'] === 'checkin' ? 'fa-sign-in-alt' : ($evt['event_type'] === 'diary' ? 'fa-camera-retro' : 'fa-paw') ?>"></i>
                            </div>

                            <div class="p-4 rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div>
                                        <h6 class="text-dark fw-bold mb-0">
                                            Pet: <span class="text-primary"><?= esc($evt['pet_name']) ?></span>
                                        </h6>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border mt-1"><?= esc($evt['company_name']) ?></span>
                                    </div>
                                    <span class="text-muted small fw-semibold">
                                        <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y H:i', strtotime($evt['event_time'])) ?>
                                    </span>
                                </div>

                                <div class="text-muted small mt-2">
                                    <?php if ($evt['event_type'] === 'diary'): ?>
                                        <?php $mInfo = \App\Libraries\TenantHelper::PET_UPDATE_MOODS[$evt['service_name']] ?? ['label' => 'Atualização ao Vivo', 'icon' => 'fa-paw', 'color' => 'primary']; ?>
                                        <div class="mb-2">
                                            <span class="badge bg-<?= esc($mInfo['color']) ?> bg-opacity-10 text-<?= esc($mInfo['color']) ?> border px-2 py-1">
                                                <i class="fas <?= esc($mInfo['icon']) ?> me-1"></i> <?= esc($mInfo['label']) ?>
                                            </span>
                                        </div>
                                        <div class="text-dark mb-2" style="font-size: 0.92rem;"><?= esc($evt['diary_message'] ?? '') ?></div>
                                        <?php if (!empty($evt['diary_photo'])): ?>
                                            <div class="mt-2">
                                                <a href="<?= esc($evt['diary_photo']) ?>" target="_blank">
                                                    <img src="<?= esc($evt['diary_photo']) ?>" alt="Foto do pet" class="rounded-3 border shadow-sm" style="max-width: 100%; max-height: 280px; object-fit: cover;">
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($evt['employee_name'])): ?>
                                            <div class="small mt-2 text-muted">
                                                <i class="fas fa-user-check me-1"></i> Enviado por: <strong><?= esc($evt['employee_name']) ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($evt['event_type'] === 'checkin'): ?>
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
                                        <div class="text-dark fw-semibold mb-1"><i class="fas fa-circle-dot text-primary me-1"></i> Serviço Realizado: <strong><?= esc($evt['service_name']) ?></strong></div>
                                        <span>Consumo registrado no histórico financeiro do tutor.</span>
                                        <?php if ($evt['employee_name']): ?>
                                            <div class="small mt-2" style="color: var(--text-muted);">
                                                <i class="fas fa-user-tie me-1"></i> Atendido por: <strong><?= esc($evt['employee_name']) ?></strong>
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
                        <h5>Nenhuma atividade ou consumo registrado recentemente.</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
