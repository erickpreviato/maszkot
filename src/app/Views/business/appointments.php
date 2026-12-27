<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Agenda & Reservas<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Agenda de Serviços & Reservas</h3>
        <p class="text-muted small mb-0">Controle horários por profissional e vagas diárias de Hotel/Creche.</p>
    </div>
    <a href="/business/appointments/new" class="btn btn-premium btn-sm">
        <i class="fas fa-calendar-plus me-1"></i> Novo Agendamento / Reserva
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Filter Bar -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <form action="/business/appointments" method="get" class="d-flex flex-wrap align-items-center gap-2">
                <input type="date" name="date" class="form-control form-control-glass py-1" style="width: auto;" value="<?= esc($selectedDate) ?>">
                <select name="scope" class="form-control form-control-glass py-1" style="width: auto;">
                    <option value="day" <?= $filterScope === 'day' ? 'selected' : '' ?>>Dia Selecionado</option>
                    <option value="week" <?= $filterScope === 'week' ? 'selected' : '' ?>>Próximos 7 Dias</option>
                    <option value="all" <?= $filterScope === 'all' ? 'selected' : '' ?>>Todos</option>
                </select>
                <button type="submit" class="btn btn-outline-dark btn-sm px-3">Filtrar</button>
            </form>
            <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-2"><?= count($appointments) ?> agendamentos</span>
        </div>
    </div>

    <!-- Hotel / Daycare Capacity Meter -->
    <div class="col-lg-5">
        <?php
            $pct = $hotelCapacity > 0 ? min(100, (int) round(($occupiedSpots / $hotelCapacity) * 100)) : 0;
            $barClass = $pct >= 90 ? 'bg-danger' : ($pct >= 70 ? 'bg-warning' : 'bg-success');
        ?>
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark small"><i class="fas fa-hotel text-primary me-1"></i> Vagas Hotel / Creche (<?= date('d/m', strtotime($selectedDate)) ?>)</span>
                <span class="fw-bold small text-dark"><?= (int) $occupiedSpots ?> / <?= (int) $hotelCapacity ?></span>
            </div>
            <div class="progress mb-2" style="height: 8px;">
                <div class="progress-bar <?= $barClass ?>" style="width: <?= $pct ?>%;"></div>
            </div>
            <form action="/business/appointments/capacity" method="post" class="d-flex align-items-center justify-content-end gap-2">
                <?= csrf_field() ?>
                <span class="small text-muted">Capacidade máx.:</span>
                <input type="number" name="hotel_capacity" min="1" max="500" value="<?= (int) $hotelCapacity ?>" class="form-control form-control-sm" style="width: 72px;">
                <button type="submit" class="btn btn-outline-dark btn-sm">Salvar</button>
            </form>
        </div>
    </div>
</div>

<!-- Appointments Table -->
<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Data / Horário</th>
                    <th>Pet & Tutor</th>
                    <th>Serviço / Tipo</th>
                    <th>Profissional</th>
                    <th>Status</th>
                    <th class="text-end">Avançar Fluxo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($appointments) > 0): ?>
                    <?php foreach ($appointments as $a): ?>
                        <?php
                            $statusMap = [
                                'scheduled'   => ['Agendado', 'primary'],
                                'in_progress' => ['Em Atendimento', 'warning'],
                                'ready'       => ['Pronto p/ Retirada', 'info'],
                                'completed'   => ['Concluído', 'success'],
                                'cancelled'   => ['Cancelado', 'danger'],
                            ];
                            $st = $statusMap[$a->status] ?? [$a->status, 'secondary'];
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-bold text-dark"><?= date('d/m/Y H:i', strtotime($a->start_at)) ?></div>
                                <div class="small text-muted">até <?= date('d/m H:i', strtotime($a->end_at)) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($a->pet_name) ?></div>
                                <div class="small text-muted"><?= esc($a->tutor_name) ?></div>
                                <?php if (!empty($a->service_address)): ?>
                                    <div class="small text-primary mt-1"><i class="fas fa-house-user me-1"></i> <?= esc($a->service_address) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($a->service_name) ?></div>
                                <span class="badge bg-light text-dark border small">
                                    <?= $a->type === 'hotel' ? 'Hotel' : ($a->type === 'daycare' ? 'Creche' : 'Serviço') ?>
                                </span>
                                <?php if (($a->source ?? 'business') === 'tutor_online'): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 small">
                                        <i class="fas fa-globe fa-xs me-1"></i> Agendado pelo Tutor
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary"><?= esc($a->employee_name ?: 'Qualquer disponível') ?></td>
                            <td>
                                <span class="badge bg-<?= $st[1] ?> bg-opacity-10 text-<?= $st[1] ?> border border-<?= $st[1] ?> border-opacity-25 px-2 py-1">
                                    <?= esc($st[0]) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($a->status === 'scheduled'): ?>
                                    <form action="/business/appointments/status/<?= (int) $a->id ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="btn btn-outline-warning btn-sm">Iniciar</button>
                                    </form>
                                <?php elseif ($a->status === 'in_progress'): ?>
                                    <form action="/business/appointments/status/<?= (int) $a->id ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="ready">
                                        <button type="submit" class="btn btn-outline-info btn-sm">Pronto (Avisar)</button>
                                    </form>
                                <?php elseif ($a->status === 'ready'): ?>
                                    <form action="/business/appointments/status/<?= (int) $a->id ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn btn-success btn-sm text-white">Concluir</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!in_array($a->status, ['completed', 'cancelled'], true)): ?>
                                    <form action="/business/appointments/status/<?= (int) $a->id ?>" method="post" class="d-inline ms-1" onsubmit="return confirm('Cancelar este agendamento?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-times"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">Nenhum agendamento para o filtro selecionado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
