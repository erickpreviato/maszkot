<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Visualizar E-mail #<?= (int) $email->id ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-envelope text-primary me-2"></i> E-mail #<?= (int) $email->id ?></h3>
        <p class="text-muted small mb-0">Prévia exata da mensagem enviada com a marca do seu estabelecimento.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/business/emails" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Voltar
        </a>
        <form action="/business/emails/resend/<?= (int) $email->id ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-premium btn-sm">
                <i class="fas fa-rotate-right me-1"></i> Reenviar E-mail
            </button>
        </form>
    </div>
</div>

<div class="dashboard-card mb-4">
    <div class="row g-3 small">
        <div class="col-md-4"><span class="text-muted">Remetente:</span><div class="fw-bold text-dark"><?= esc($email->from_name) ?></div></div>
        <div class="col-md-4"><span class="text-muted">Destinatário:</span><div class="fw-bold text-dark"><?= esc($email->to_email) ?></div></div>
        <div class="col-md-4"><span class="text-muted">Reply-To:</span><div class="fw-bold text-dark"><?= esc($email->reply_to ?: '-') ?></div></div>
        <div class="col-md-6"><span class="text-muted">Assunto:</span><div class="fw-bold text-dark"><?= esc($email->subject) ?></div></div>
        <div class="col-md-3"><span class="text-muted">Status:</span><div class="fw-bold text-dark text-uppercase"><?= esc($email->status) ?></div></div>
        <div class="col-md-3"><span class="text-muted">Enviado em:</span><div class="fw-bold text-dark"><?= $email->sent_at ? date('d/m/Y H:i:s', strtotime($email->sent_at)) : 'Aguardando fila' ?></div></div>
        <?php if (!empty($email->last_error)): ?>
            <div class="col-12"><div class="alert alert-danger mb-0 py-2"><strong>Último erro:</strong> <?= esc($email->last_error) ?></div></div>
        <?php endif; ?>
    </div>
</div>

<div class="dashboard-card p-0 overflow-hidden">
    <iframe sandbox="allow-same-origin" srcdoc="<?= esc($email->body_html, 'attr') ?>" style="width: 100%; height: 540px; border: 0; background: #f1f5f9;"></iframe>
</div>
<?= $this->endSection() ?>
