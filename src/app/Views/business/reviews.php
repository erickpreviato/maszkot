<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Avaliações Verificadas<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-star text-warning me-2"></i> Avaliações dos Tutores</h3>
        <p class="text-muted small mb-0">Suas avaliações aparecem automaticamente no Mapa Maszkot e na sua página pública.</p>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card text-center h-100 d-flex flex-column justify-content-center">
            <div class="display-4 fw-bold text-dark"><?= number_format((float) $avg, 1, ',', '.') ?></div>
            <div class="text-warning fs-5 my-1">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="<?= $i <= round($avg) ? 'fas' : 'far' ?> fa-star"></i>
                <?php endfor; ?>
            </div>
            <div class="small text-muted"><?= (int) $count ?> avaliação(ões) recebida(s)</div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="dashboard-card h-100">
            <h6 class="fw-bold text-dark mb-3">Distribuição de Estrelas</h6>
            <?php for ($s = 5; $s >= 1; $s--): ?>
                <?php $pct = $count > 0 ? round(($dist[$s] / $count) * 100) : 0; ?>
                <div class="d-flex align-items-center gap-3 mb-2 small">
                    <span class="text-nowrap fw-semibold" style="width: 65px;"><?= $s ?> <i class="fas fa-star text-warning"></i></span>
                    <div class="progress flex-grow-1" style="height: 8px;">
                        <div class="progress-bar bg-warning" style="width: <?= $pct ?>%;"></div>
                    </div>
                    <span class="text-muted text-end" style="width: 35px;"><?= (int) $dist[$s] ?></span>
                </div>
            <?php endfor; ?>
        </div>
    </div>
</div>

<div class="d-flex flex-column gap-3">
    <?php if (count($reviews) > 0): ?>
        <?php foreach ($reviews as $r): ?>
            <div class="dashboard-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <span class="fw-bold text-dark"><?= esc($r->tutor_name ?: 'Tutor Maszkot') ?></span>
                        <span class="small text-muted ms-1">(público LGPD: <strong><?= esc(\App\Libraries\ReviewModerator::maskAuthorName($r->tutor_name)) ?></strong>)</span>
                        <?php if ((int) $r->is_verified === 1): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 ms-1">
                                <i class="fas fa-check-circle me-1"></i> Cliente Verificado
                            </span>
                        <?php endif; ?>
                        <?php $mSt = $r->moderation_status ?? 'approved'; ?>
                        <?php if ($mSt === 'pending_review'): ?>
                            <span class="badge bg-warning bg-opacity-25 text-dark ms-1"><i class="fas fa-clock me-1"></i> Em Moderação</span>
                        <?php elseif ($mSt === 'rejected'): ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger ms-1"><i class="fas fa-eye-slash me-1"></i> Ocultada</span>
                        <?php endif; ?>
                        <div class="text-warning small mt-1">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="<?= $i <= (int) $r->rating ? 'fas' : 'far' ?> fa-star"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <span class="small text-muted"><?= date('d/m/Y H:i', strtotime($r->created_at)) ?></span>
                </div>

                <p class="text-dark mb-3"><?= esc($r->comment ?: 'Avaliação sem comentário escrito.') ?></p>

                <?php if (!empty($r->reply)): ?>
                    <div class="p-3 rounded-3 bg-light border-start border-4 border-primary mb-2">
                        <div class="small fw-bold text-primary mb-1"><i class="fas fa-reply me-1"></i> Sua Resposta Pública</div>
                        <div class="small text-dark"><?= esc($r->reply) ?></div>
                    </div>
                <?php endif; ?>

                <form action="/business/reviews/reply/<?= (int) $r->id ?>" method="post" class="d-flex gap-2 mt-2">
                    <?= csrf_field() ?>
                    <input type="text" name="reply" class="form-control form-control-glass form-control-sm" placeholder="<?= !empty($r->reply) ? 'Atualizar resposta pública...' : 'Responder publicamente a este tutor...' ?>" value="<?= esc($r->reply) ?>" required>
                    <button type="submit" class="btn btn-outline-primary btn-sm px-3 text-nowrap">
                        <i class="fas fa-paper-plane me-1"></i> Responder
                    </button>
                </form>

                <?php if ($mSt === 'approved'): ?>
                    <form action="/business/reviews/report/<?= (int) $r->id ?>" method="post" class="d-flex gap-2 align-items-center mt-2 pt-2 border-top" onsubmit="return confirm('Reportar esta avaliação por abuso/calúnia para análise da moderação Maszkot?');">
                        <?= csrf_field() ?>
                        <input type="text" name="report_reason" class="form-control form-control-sm" placeholder="Motivo da denúncia (ex: ofensa, spam, pessoa não atendida)..." style="max-width: 380px;">
                        <button type="submit" class="btn btn-outline-danger btn-sm text-nowrap">
                            <i class="fas fa-flag me-1"></i> Reportar Abuso
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="dashboard-card text-center text-muted py-5">
            <i class="far fa-star fa-2x mb-2 opacity-50"></i>
            <div class="fw-semibold text-dark">Nenhuma avaliação recebida ainda</div>
            <div class="small">Quando você concluir atendimentos, o Maszkot convida automaticamente o tutor a deixar uma avaliação verificada.</div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
