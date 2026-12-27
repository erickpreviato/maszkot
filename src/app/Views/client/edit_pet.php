<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Editar Perfil do Pet<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Perfil do Pet</h5>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/meu-pet/pet/edit/<?= (int) $pet->id ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="text-center mb-4">
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 d-flex align-items-center justify-content-center fw-bold fs-3 mx-auto mb-3" style="width: 80px; height: 80px;">
                        <?php if ($pet->photo): ?>
                            <img src="<?= esc($pet->photo) ?>" alt="<?= esc($pet->name) ?>" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            🐾
                        <?php endif; ?>
                    </div>
                    <h5 class="text-dark fw-bold"><?= esc($pet->name) ?></h5>
                    <span class="small text-muted">Porte: <?= $pet->size === 'small' ? 'Pequeno' : ($pet->size === 'medium' ? 'Médio' : 'Grande') ?></span>
                </div>

                <div class="mb-3">
                    <label for="breed" class="form-label text-dark fw-semibold">Raça</label>
                    <input type="text" name="breed" id="breed" class="form-control form-control-glass" placeholder="Golden Retriever" value="<?= esc($pet->breed) ?>">
                </div>

                <div class="mb-3">
                    <label for="temperament" class="form-label text-dark fw-semibold">Temperamento</label>
                    <input type="text" name="temperament" id="temperament" class="form-control form-control-glass" placeholder="Super dócil, brincalhão..." value="<?= esc($pet->temperament) ?>">
                </div>

                <div class="mb-3">
                    <label for="allergies" class="form-label text-dark fw-semibold">Alergias</label>
                    <textarea name="allergies" id="allergies" class="form-control form-control-glass" rows="2" placeholder="Sensibilidades, alergia alimentar..."><?= esc($pet->allergies) ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="medical_restrictions" class="form-label text-dark fw-semibold">Restrições Médicas / Cuidados</label>
                    <textarea name="medical_restrictions" id="medical_restrictions" class="form-control form-control-glass" rows="2" placeholder="Problemas cardíacos, evitar escadas..."><?= esc($pet->medical_restrictions) ?></textarea>
                </div>

                <div class="mb-4">
                    <label for="photo" class="form-label text-dark fw-semibold">Atualizar Foto de Perfil (JPG, PNG ou WEBP — máx. 3MB)</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-glass">
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/meu-pet" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
