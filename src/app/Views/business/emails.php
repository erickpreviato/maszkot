<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>E-mails Enviados pelo Estabelecimento<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-envelope-open-text text-primary me-2"></i> E-mails Enviados em Nome da Loja</h3>
        <p class="text-muted small mb-0">Todos os e-mails disparados para seus tutores com a sua marca, logo e paleta de cores (processados automaticamente a cada 1 minuto).</p>
    </div>
    <a href="/business/whatsapp" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="fas fa-sliders me-1"></i> Config. Notificações & WhatsApp
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="/business/emails?status=pending" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Na Fila (Aguardando Envio)</div>
                <div class="fs-3 fw-bold text-warning"><?= (int) $counts['pending'] ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/business/emails?status=sent" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Enviados com Sucesso</div>
                <div class="fs-3 fw-bold text-success"><?= (int) $counts['sent'] ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/business/emails?status=failed" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Com Falha</div>
                <div class="fs-3 fw-bold text-danger"><?= (int) $counts['failed'] ?></div>
            </div>
        </a>
    </div>
</div>

<div class="dashboard-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="btn-group btn-group-sm">
            <a href="/business/emails" class="btn <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Todos</a>
            <a href="/business/emails?status=pending" class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline-secondary' ?>">Na Fila</a>
            <a href="/business/emails?status=sent" class="btn <?= $statusFilter === 'sent' ? 'btn-primary' : 'btn-outline-secondary' ?>">Enviados</a>
            <a href="/business/emails?status=failed" class="btn <?= $statusFilter === 'failed' ? 'btn-primary' : 'btn-outline-secondary' ?>">Falhas</a>
        </div>
        <span class="small text-muted">Exibindo até 60 registros mais recentes</span>
    </div>

    <div class="table-responsive">
        <table class="table table-premium mb-0 small">
            <thead>
                <tr>
                    <th># / Data</th>
                    <th>Destinatário</th>
                    <th>Assunto / Categoria</th>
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
                                'processing' => ['Enviando...', 'info'],
                                'sent'       => ['Enviado', 'success'],
                                'failed'     => ['Falhou', 'danger'],
                            ];
                            $st = $stMap[$e->status] ?? [$e->status, 'secondary'];
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-bold text-dark">#<?= (int) $e->id ?></div>
                                <div class="text-muted"><?= date('d/m/Y H:i', strtotime($e->created_at)) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($e->to_name ?: 'Tutor') ?></div>
                                <div class="text-muted"><?= esc($e->to_email) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($e->subject) ?></div>
                                <span class="badge bg-light text-dark border"><?= esc($e->category) ?></span>
                                <?php if (!empty($e->last_error)): ?>
                                    <div class="text-danger mt-1"><?= esc(substr($e->last_error, 0, 110)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= $st[1] ?> bg-opacity-10 text-<?= $st[1] ?> border border-<?= $st[1] ?> border-opacity-25">
                                    <?= esc($st[0]) ?>
                                </span>
                                <div class="text-muted mt-1"><?= (int) $e->attempts ?>/<?= (int) $e->max_attempts ?> tent.</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/business/emails/preview/<?= (int) $e->id ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i> Visualizar
                                </a>
                                <form action="/business/emails/resend/<?= (int) $e->id ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Recolocar na fila para reenvio">
                                        <i class="fas fa-rotate-right"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Nenhum e-mail registrado para este estabelecimento ainda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
