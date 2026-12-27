<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Gestão de Pets<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark font-weight-bold mb-0">Pets Atendidos</h3>
    <a href="/business/pets/new" class="btn btn-premium btn-sm">
        <i class="fas fa-plus me-1"></i> Cadastrar Pet
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php if (count($pets) > 0): ?>
        <?php foreach ($pets as $pet): ?>
            <div class="col-md-4">
                <div class="dashboard-card d-flex flex-column h-100 position-relative">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold fs-3 border border-primary border-opacity-25" style="width: 60px; height: 60px; min-width: 60px; background: rgba(99, 102, 241, 0.1) !important;">
                            <?php if ($pet->photo): ?>
                                <img src="<?= esc($pet->photo) ?>" alt="<?= esc($pet->name) ?>" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                🐾
                            <?php endif; ?>
                        </div>
                        <div>
                            <h5 class="text-dark fw-bold mb-0"><?= esc($pet->name) ?></h5>
                            <span class="small text-muted"><?= esc($pet->breed ?: 'Sem Raça') ?> • <?= $pet->size === 'small' ? 'Porte P' : ($pet->size === 'medium' ? 'Porte M' : 'Porte G') ?></span>
                        </div>
                    </div>

                    <hr class="my-3" style="border-color: var(--border-color);">

                    <div class="flex-grow-1" style="font-size: 0.85rem; line-height: 1.6; color: var(--text-main);">
                        <div><strong class="text-dark"><i class="fas fa-user text-primary me-2"></i>Tutor:</strong> <?= esc($pet->tutor_name) ?></div>
                        <div class="mt-2"><strong class="text-dark"><i class="fas fa-heart text-danger me-2"></i>Temperamento:</strong> <?= esc($pet->temperament ?: 'Não especificado') ?></div>
                        
                        <?php if ($pet->allergies): ?>
                            <div class="mt-2 text-warning fw-semibold"><strong class="text-dark"><i class="fas fa-hand-dots me-2"></i>Alergias:</strong> <?= esc($pet->allergies) ?></div>
                        <?php endif; ?>

                        <?php if ($pet->medical_restrictions): ?>
                            <div class="mt-2 text-danger fw-semibold"><strong class="text-dark"><i class="fas fa-file-medical me-2"></i>Restrições:</strong> <?= esc($pet->medical_restrictions) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($pet->internal_notes)): ?>
                            <div class="mt-2 p-2 rounded-2" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                <strong class="text-dark"><i class="fas fa-lock text-secondary me-1"></i> Notas Internas da Loja:</strong> <?= esc($pet->internal_notes) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2 justify-content-end mt-3 pt-3 border-top" style="border-color: var(--border-color);">
                        <a href="/business/pets/edit/<?= (int) $pet->id ?>" class="btn btn-outline-dark btn-sm" style="border-radius: 8px;">
                            <i class="fas fa-edit me-1"></i> Editar
                        </a>
                        <form action="/business/pets/delete/<?= (int) $pet->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja desvincular este pet do seu estabelecimento? O histórico financeiro será preservado.')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm" style="border-radius: 8px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="dashboard-card text-center py-5">
                <i class="fas fa-dog fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Nenhum pet cadastrado.</h5>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
