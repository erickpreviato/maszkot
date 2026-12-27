<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Meus Agendamentos<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-calendar-check text-primary me-2"></i> Meus Agendamentos</h3>
        <p class="text-muted small mb-0">Acompanhe horários marcados e reservas de Hotel/Creche em todos os parceiros Maszkot.</p>
    </div>
    <a href="/meu-pet/mapa" class="btn btn-premium btn-sm">
        <i class="fas fa-plus me-1"></i> Agendar em um Parceiro
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if (count($mappedTenants) > 0): ?>
<div class="dashboard-card mb-4">
    <div class="small fw-bold text-muted text-uppercase mb-2">Agendar rápido nos seus estabelecimentos vinculados:</div>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach ($mappedTenants as $mt): ?>
            <?php if (!empty($mt->slug)): ?>
                <a href="/<?= esc($mt->slug) ?>/agendar" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fas fa-calendar-plus me-1"></i> Agendar em <?= esc($mt->company_name) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Data & Horário</th>
                    <th>Estabelecimento</th>
                    <th>Pet & Serviço</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($appointments) > 0): ?>
                    <?php foreach ($appointments as $a): ?>
                        <?php
                            $statusMap = [
                                'scheduled'   => ['Agendado', 'primary'],
                                'in_progress' => ['Em Atendimento', 'warning'],
                                'ready'       => ['Pronto p/ Retirada!', 'info'],
                                'completed'   => ['Concluído', 'success'],
                                'cancelled'   => ['Cancelado', 'danger'],
                            ];
                            $st = $statusMap[$a->status] ?? [$a->status, 'secondary'];
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-bold text-dark"><?= date('d/m/Y H:i', strtotime($a->start_at)) ?></div>
                                <div class="small text-muted">até <?= date('H:i', strtotime($a->end_at)) ?></div>
                            </td>
                            <td>
                                <a href="/<?= esc($a->tenant_slug) ?>" target="_blank" class="fw-bold text-decoration-none text-dark">
                                    <?= esc($a->company_name) ?> <i class="fas fa-external-link-alt fa-xs text-muted"></i>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($a->service_name) ?></div>
                                <div class="small text-muted">Pet: <?= esc($a->pet_name) ?> • R$ <?= number_format((float) $a->service_price, 2, ',', '.') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-<?= $st[1] ?> bg-opacity-10 text-<?= $st[1] ?> border border-<?= $st[1] ?> border-opacity-25 px-2 py-1">
                                    <?= esc($st[0]) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($a->status === 'scheduled'): ?>
                                    <form action="/meu-pet/appointments/cancel/<?= (int) $a->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja cancelar este agendamento?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar</button>
                                    </form>
                                <?php elseif ($a->status === 'completed'): ?>
                                    <a href="/meu-pet/reviews" class="btn btn-outline-warning btn-sm fw-semibold text-dark">
                                        <i class="fas fa-star text-warning me-1"></i> Avaliar
                                    </a>
                                <?php else: ?>
                                    <span class="small text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            <i class="far fa-calendar fa-2x mb-2 opacity-50 d-block"></i>
                            Você ainda não tem agendamentos. Explore o <a href="/meu-pet/mapa">Mapa de Parceiros</a> e marque o primeiro horário online!
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
