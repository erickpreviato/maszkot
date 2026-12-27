<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Lembretes Automáticos de Retorno<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-wand-magic-sparkles text-primary me-2"></i> Motor de Retorno Automático</h3>
        <p class="text-muted small mb-0">Detecta serviços recorrentes vencendo (7/15/30 dias) e vacinas próximas do vencimento e convida o tutor para reagendar online.</p>
    </div>
    <?php if (count($due) > 0): ?>
        <form action="/business/reminders/send-all" method="post" onsubmit="return confirm('Disparar todos os <?= count($due) ?> lembretes pendentes agora?');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-premium btn-sm">
                <i class="fas fa-paper-plane me-1"></i> Disparar Todos (<?= count($due) ?>)
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Due Reminders -->
<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-dark mb-0"><i class="fas fa-bell text-warning me-2"></i> Oportunidades de Retorno Prontas para Envio</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3"><?= count($due) ?> pendente(s)</span>
    </div>

    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Pet & Tutor</th>
                    <th>Tipo / Referência</th>
                    <th>Último Atendimento</th>
                    <th>Data Prevista</th>
                    <th class="text-end">Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($due) > 0): ?>
                    <?php foreach ($due as $item): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($item['pet_name']) ?></div>
                                <div class="small text-muted"><?= esc($item['tutor_name']) ?> • <?= esc($item['tutor_email']) ?></div>
                            </td>
                            <td>
                                <?php if ($item['reminder_type'] === 'vaccine_expiring'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger me-1"><i class="fas fa-syringe"></i> Vacina</span>
                                <?php else: ?>
                                    <span class="badge bg-info bg-opacity-10 text-info me-1"><i class="fas fa-rotate"></i> Recorrência</span>
                                <?php endif; ?>
                                <span class="fw-semibold text-dark"><?= esc($item['reference_label']) ?></span>
                            </td>
                            <td class="text-secondary"><?= esc($item['last_date']) ?></td>
                            <td>
                                <span class="badge <?= $item['is_overdue'] ? 'bg-danger bg-opacity-10 text-danger' : 'bg-warning bg-opacity-10 text-warning' ?>">
                                    <?= date('d/m/Y', strtotime($item['due_date'])) ?> <?= $item['is_overdue'] ? '(Atrasado)' : '(Próximo)' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="/business/reminders/send" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="pet_id" value="<?= (int) $item['pet_id'] ?>">
                                    <input type="hidden" name="service_id" value="<?= (int) ($item['service_id'] ?? 0) ?>">
                                    <input type="hidden" name="reminder_type" value="<?= esc($item['reminder_type']) ?>">
                                    <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
                                        <i class="fas fa-paper-plane me-1"></i> Convidar Retorno
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="fas fa-check-circle text-success fa-lg mb-2 d-block"></i>
                            Todos os retornos recorrentes e vacinas estão em dia ou já foram notificados recentemente!
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3 p-3 rounded-3 bg-light border small text-muted">
        <i class="fas fa-terminal text-primary me-1"></i> <strong>Automação em Produção (Cron):</strong> Você pode agendar <code>php spark maszkot:reminders</code> diariamente no servidor para disparar todos esses lembretes automaticamente às 09h.
    </div>
</div>

<!-- Sent History -->
<div class="dashboard-card">
    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-history text-secondary me-2"></i> Histórico de Lembretes Enviados</h5>
    <div class="table-responsive">
        <table class="table table-premium mb-0 small">
            <thead>
                <tr>
                    <th>Enviado em</th>
                    <th>Tutor / Pet</th>
                    <th>Motivo</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($history) > 0): ?>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($h->sent_at ?: $h->created_at)) ?></td>
                            <td><strong><?= esc($h->pet_name) ?></strong> <span class="text-muted">(<?= esc($h->tutor_name) ?>)</span></td>
                            <td><?= esc($h->reference_label) ?></td>
                            <td><?= date('d/m/Y', strtotime($h->due_date)) ?></td>
                            <td><span class="badge bg-success bg-opacity-10 text-success">Enviado</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Nenhum lembrete disparado ainda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
