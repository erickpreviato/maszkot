<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Cadastrar Meu Pet<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-paw text-primary me-2"></i> Novo Pet no Passaporte Digital</h5>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/meu-pet/pet/new" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="name" class="form-label text-dark fw-semibold">Nome do Pet</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ex: Luke" value="<?= esc(old('name')) ?>">
                </div>

                <div class="mb-3">
                    <label for="breed" class="form-label text-dark fw-semibold">Raça</label>
                    <input type="text" name="breed" id="breed" class="form-control form-control-glass" placeholder="Ex: Golden Retriever" value="<?= esc(old('breed')) ?>">
                </div>

                <div class="mb-3">
                    <label for="size" class="form-label text-dark fw-semibold">Porte</label>
                    <select name="size" id="size" class="form-control form-control-glass" required>
                        <option value="small" <?= old('size') === 'small' ? 'selected' : '' ?>>Pequeno (Porte P)</option>
                        <option value="medium" <?= old('size') === 'medium' || !old('size') ? 'selected' : '' ?>>Médio (Porte M)</option>
                        <option value="large" <?= old('size') === 'large' ? 'selected' : '' ?>>Grande (Porte G)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="temperament" class="form-label text-dark fw-semibold">Temperamento</label>
                    <input type="text" name="temperament" id="temperament" class="form-control form-control-glass" placeholder="Ex: Dócil, brincalhão..." value="<?= esc(old('temperament')) ?>">
                </div>

                <div class="mb-3">
                    <label for="allergies" class="form-label text-dark fw-semibold">Alergias</label>
                    <textarea name="allergies" id="allergies" class="form-control form-control-glass" rows="2" placeholder="Sensibilidades, alergia alimentar..."><?= esc(old('allergies')) ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="medical_restrictions" class="form-label text-dark fw-semibold">Restrições Médicas / Cuidados</label>
                    <textarea name="medical_restrictions" id="medical_restrictions" class="form-control form-control-glass" rows="2" placeholder="Problemas cardíacos, evitar escadas..."><?= esc(old('medical_restrictions')) ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="photo" class="form-label text-dark fw-semibold">Foto de Perfil (JPG, PNG ou WEBP — máx. 3MB)</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-glass">
                </div>

                <?php if (count($mappedTenants) > 0): ?>
                    <div class="mb-4 p-3 rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                        <label class="form-label text-dark fw-semibold d-block mb-2">Compartilhar ficha com meus estabelecimentos:</label>
                        <?php foreach ($mappedTenants as $t): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="tenant_ids[]" value="<?= (int) $t->tenant_id ?>" id="tenant_<?= (int) $t->tenant_id ?>" checked>
                                <label class="form-check-label text-dark small" for="tenant_<?= (int) $t->tenant_id ?>">
                                    <?= esc($t->company_name) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/meu-pet" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Pet</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
