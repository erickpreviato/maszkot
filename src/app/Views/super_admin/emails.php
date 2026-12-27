<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Fila Global de E-mails<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-envelopes-bulk text-primary me-2"></i> Central Global de E-mails (Outbox & Cron)</h3>
        <p class="text-muted small mb-0">Auditoria completa de 100% dos e-mails da plataforma Maszkot e de todos os estabelecimentos. Cron executa <code>php spark maszkot:emails</code> a cada 1 min.</p>
    </div>
    <form action="/super-admin/emails/process" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-premium btn-sm">
            <i class="fas fa-play me-1"></i> Processar Fila Agora
        </button>
    </form>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Na Fila (Pendentes)</div>
            <div class="fs-3 fw-bold text-warning"><?= (int) $counts['pending'] ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Enviados</div>
            <div class="fs-3 fw-bold text-success"><?= (int) $counts['sent'] ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Falhas Permanentes</div>
            <div class="fs-3 fw-bold text-danger"><?= (int) $counts['failed'] ?></div>
        </div>
    </div>
</div>

<div class="dashboard-card">
    <form action="/super-admin/emails" method="get" class="row g-2 mb-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Origem / Estabelecimento</label>
            <select name="tenant_id" class="form-control form-control-glass form-control-sm">
                <option value="">Todos (Plataforma + Lojas)</option>
                <option value="platform" <?= $tenantFilter === 'platform' ? 'selected' : '' ?>>Somente Plataforma Maszkot (OTP / SaaS)</option>
                <?php foreach ($tenants as $t): ?>
                    <option value="<?= (int) $t->id ?>" <?= $tenantFilter === (string) $t->id ? 'selected' : '' ?>><?= esc($t->company_name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status</label>
            <select name="status" class="form-control form-control-glass form-control-sm">
                <option value="">Todos</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Na Fila (pending)</option>
                <option value="sent" <?= $statusFilter === 'sent' ? 'selected' : '' ?>>Enviados (sent)</option>
                <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>Falhas (failed)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Categoria</label>
            <select name="category" class="form-control form-control-glass form-control-sm">
                <option value="">Todas</option>
                <?php foreach (['otp', 'review_moderation', 'system_error', 'appointment', 'pet_ready', 'invoice', 'reminder', 'review_invite', 'saas_billing', 'general'] as $cat): ?>
                    <option value="<?= esc($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-dark btn-sm w-100">Filtrar</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-premium mb-0 small">
            <thead>
                <tr>
                    <th># / Data</th>
                    <th>Origem</th>
                    <th>Destinatário</th>
                    <th>Assunto / Prioridade</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($emails) > 0): ?>
                    <?php foreach ($emails as $e): ?>
                        <?php
                            $stMap = [
                                'pending'    => ['Na Fila', 'warning'],
                                'processing' => ['Enviando', 'info'],
                                'sent'       => ['Enviado', 'success'],
                                'failed'     => ['Falhou', 'danger'],
                            ];
                            $st = $stMap[$e->status] ?? [$e->status, 'secondary'];
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-bold text-dark">#<?= (int) $e->id ?></div>
                                <div class="text-muted"><?= date('d/m H:i', strtotime($e->created_at)) ?></div>
                            </td>
                            <td>
                                <?php if (!empty($e->company_name)): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary"><?= esc($e->company_name) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-dark text-white">Maszkot (Plataforma)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($e->to_email) ?></div>
                                <div class="text-muted"><?= esc($e->to_name ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($e->subject) ?></div>
                                <span class="badge bg-light text-dark border"><?= esc($e->category) ?></span>
                                <?php if ($e->priority === 'critical'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Crítico (Imediato)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">Fila (Cron)</span>
                                <?php endif; ?>
                                <?php if (!empty($e->last_error)): ?>
                                    <div class="text-danger mt-1"><?= esc(substr($e->last_error, 0, 100)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= $st[1] ?> bg-opacity-10 text-<?= $st[1] ?> border border-<?= $st[1] ?> border-opacity-25">
                                    <?= esc($st[0]) ?>
                                </span>
                                <div class="text-muted"><?= (int) $e->attempts ?>/<?= (int) $e->max_attempts ?> tent.</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/super-admin/emails/preview/<?= (int) $e->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form action="/super-admin/emails/resend/<?= (int) $e->id ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Recolocar na fila">
                                        <i class="fas fa-rotate-right"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Nenhum e-mail encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
