<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Minhas Avaliações<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h3 class="text-dark fw-bold mb-1"><i class="fas fa-star text-warning me-2"></i> Avaliações de Estabelecimentos</h3>
    <p class="text-muted small mb-0">Compartilhe sua experiência! Suas avaliações verificadas aparecem no Mapa de Parceiros e ajudam outros tutores.</p>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <!-- New / Update Review Form -->
    <div class="col-lg-5">
        <div class="dashboard-card">
            <h5 class="fw-bold text-dark mb-3">Avaliar um Parceiro</h5>

            <?php if (count($mappedTenants) === 0): ?>
                <div class="text-muted small">
                    Você ainda não está vinculado a nenhum estabelecimento. Encontre um parceiro no <a href="/meu-pet/mapa">Mapa Maszkot</a> para começar!
                </div>
            <?php else: ?>
                <form action="/meu-pet/reviews" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Estabelecimento *</label>
                        <select name="tenant_id" class="form-control form-control-glass" required>
                            <?php foreach ($mappedTenants as $t): ?>
                                <option value="<?= (int) $t->tenant_id ?>"><?= esc($t->company_name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Sua Nota *</label>
                        <div class="d-flex gap-2 fs-3" id="starPicker">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star text-warning star-opt" data-val="<?= $i ?>" style="cursor:pointer;"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="5" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Comentário (Opcional)</label>
                        <textarea name="comment" rows="3" class="form-control form-control-glass" placeholder="Conte como foi o cuidado com seu pet, pontualidade, carinho da equipe..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-premium w-100 py-2">
                        <i class="fas fa-paper-plane me-2"></i> Publicar Avaliação
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tutor's Past Reviews -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100">
            <h5 class="fw-bold text-dark mb-3">Suas Avaliações Publicadas</h5>
            <?php if (count($myReviews) > 0): ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($myReviews as $r): ?>
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <a href="/<?= esc($r->slug) ?>" target="_blank" class="fw-bold text-dark text-decoration-none">
                                    <?= esc($r->company_name) ?>
                                </a>
                                <span class="small text-muted"><?= date('d/m/Y', strtotime($r->updated_at ?: $r->created_at)) ?></span>
                            </div>
                            <div class="text-warning small mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?= $i <= (int) $r->rating ? 'fas' : 'far' ?> fa-star"></i>
                                <?php endfor; ?>
                                <?php if ((int) $r->is_verified === 1): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success ms-2">Atendimento Verificado</span>
                                <?php endif; ?>
                                <?php $mSt = $r->moderation_status ?? 'approved'; ?>
                                <?php if ($mSt === 'pending_review'): ?>
                                    <span class="badge bg-warning bg-opacity-25 text-dark ms-1"><i class="fas fa-clock me-1"></i> Em Análise pela Moderação</span>
                                <?php elseif ($mSt === 'rejected'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger ms-1"><i class="fas fa-ban me-1"></i> Não Aprovada</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted mb-2"><i class="fas fa-user-shield me-1"></i> Privacidade LGPD: na página pública seu nome aparece como <strong><?= esc(\App\Libraries\ReviewModerator::maskAuthorName(\App\Libraries\AuthSession::client('client_name'))) ?></strong>.</div>
                            <p class="small text-dark mb-2"><?= esc($r->comment ?: 'Sem comentário escrito.') ?></p>
                            <?php if (!empty($r->reply)): ?>
                                <div class="p-2 rounded-2 bg-white border-start border-3 border-primary small">
                                    <strong class="text-primary">Resposta de <?= esc($r->company_name) ?>:</strong>
                                    <span class="text-secondary"><?= esc($r->reply) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-5 small">
                    Você ainda não publicou nenhuma avaliação.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const stars = document.querySelectorAll('.star-opt');
const ratingInput = document.getElementById('ratingInput');
stars.forEach(st => {
    st.addEventListener('click', () => {
        const val = Number(st.dataset.val);
        ratingInput.value = val;
        stars.forEach(s => {
            const v = Number(s.dataset.val);
            s.classList.toggle('fas', v <= val);
            s.classList.toggle('far', v > val);
        });
    });
});
</script>
<?= $this->endSection() ?>
