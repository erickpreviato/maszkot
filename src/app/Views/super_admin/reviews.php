<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Moderação de Avaliações<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-shield-cat text-primary me-2"></i> Moderação de Avaliações (Reviews)</h3>
        <p class="text-muted small mb-0">Avaliações retidas pelo filtro anti-palavrão/LGPD, pela IA opcional ou reportadas por estabelecimentos.</p>
    </div>
    <a href="/super-admin/settings" class="btn btn-outline-primary btn-sm rounded-pill px-3">
        <i class="fas fa-robot me-1"></i> Config. IA de Moderação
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
        <a href="/super-admin/reviews?status=pending_review" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Aguardando Moderação</div>
                <div class="fs-3 fw-bold text-warning"><?= (int) $counts['pending_review'] ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/super-admin/reviews?status=approved" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Aprovadas (Publicadas)</div>
                <div class="fs-3 fw-bold text-success"><?= (int) $counts['approved'] ?></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/super-admin/reviews?status=rejected" class="text-decoration-none">
            <div class="dashboard-card">
                <div class="small text-muted">Rejeitadas / Ocultadas</div>
                <div class="fs-3 fw-bold text-danger"><?= (int) $counts['rejected'] ?></div>
            </div>
        </a>
    </div>
</div>

<div class="mb-3 btn-group btn-group-sm">
    <a href="/super-admin/reviews" class="btn <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Todas</a>
    <a href="/super-admin/reviews?status=pending_review" class="btn <?= $statusFilter === 'pending_review' ? 'btn-primary' : 'btn-outline-secondary' ?>">Pendentes (<?= (int) $counts['pending_review'] ?>)</a>
    <a href="/super-admin/reviews?status=approved" class="btn <?= $statusFilter === 'approved' ? 'btn-primary' : 'btn-outline-secondary' ?>">Aprovadas</a>
    <a href="/super-admin/reviews?status=rejected" class="btn <?= $statusFilter === 'rejected' ? 'btn-primary' : 'btn-outline-secondary' ?>">Rejeitadas</a>
</div>

<div class="d-flex flex-column gap-3">
    <?php if (count($reviews) > 0): ?>
        <?php foreach ($reviews as $r): ?>
            <?php
                $mSt = $r->moderation_status ?? 'approved';
                $badgeCls = $mSt === 'pending_review' ? 'bg-warning text-dark' : ($mSt === 'rejected' ? 'bg-danger text-white' : 'bg-success text-white');
                $badgeLbl = $mSt === 'pending_review' ? 'Aguardando Análise' : ($mSt === 'rejected' ? 'Ocultada' : 'Publicada');
            ?>
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <span class="badge <?= $badgeCls ?> me-2"><?= $badgeLbl ?></span>
                        <strong class="text-dark"><?= esc($r->company_name) ?></strong>
                        <span class="text-muted small mx-1">•</span>
                        <span class="small text-secondary">Autor: <?= esc($r->tutor_name) ?> (público: <strong><?= esc(\App\Libraries\ReviewModerator::maskAuthorName($r->tutor_name)) ?></strong>)</span>
                    </div>
                    <span class="small text-muted">#<?= (int) $r->id ?> • <?= date('d/m/Y H:i', strtotime($r->created_at)) ?></span>
                </div>

                <div class="text-warning small mb-2">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="<?= $i <= (int) $r->rating ? 'fas' : 'far' ?> fa-star"></i>
                    <?php endfor; ?>
                    <span class="badge bg-light text-dark border ms-2">Origem: <?= esc($r->moderation_source ?? 'auto_clean') ?></span>
                </div>

                <div class="p-3 rounded-3 bg-light border mb-2 text-dark">
                    <?= esc($r->comment ?: '(Avaliação apenas com nota, sem texto)') ?>
                </div>

                <?php if (!empty($r->moderation_reason)): ?>
                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="fas fa-triangle-exclamation me-1"></i> <strong>Motivo da sinalização:</strong> <?= esc($r->moderation_reason) ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2">
                    <form action="/super-admin/reviews/moderate/<?= (int) $r->id ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approved">
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="fas fa-check me-1"></i> Aprovar & Publicar
                        </button>
                    </form>
                    <form action="/super-admin/reviews/moderate/<?= (int) $r->id ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rejected">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                            <i class="fas fa-ban me-1"></i> Ocultar / Rejeitar
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="dashboard-card text-center text-muted py-5">Nenhuma avaliação encontrada neste filtro.</div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
