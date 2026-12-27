<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Pet<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Pet: <?= esc($pet->name) ?></h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/pets/edit/<?= (int) $pet->id ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="client_id" class="form-label">Tutor Responsável</label>
                    <select name="client_id" id="client_id" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="">Selecione o Tutor...</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= (int) $client->id ?>" <?= $pet->client_id == $client->id ? 'selected' : '' ?>><?= esc($client->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label">Nome do Pet</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Luke" value="<?= esc($pet->name) ?>">
                </div>
                <div class="mb-3">
                    <label for="breed" class="form-label">Raça</label>
                    <input type="text" name="breed" id="breed" class="form-control form-control-glass" placeholder="Golden Retriever" value="<?= esc($pet->breed) ?>">
                </div>
                <div class="mb-3">
                    <label for="size" class="form-label">Porte</label>
                    <select name="size" id="size" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="small" <?= $pet->size === 'small' ? 'selected' : '' ?>>Pequeno (Porte P)</option>
                        <option value="medium" <?= $pet->size === 'medium' ? 'selected' : '' ?>>Médio (Porte M)</option>
                        <option value="large" <?= $pet->size === 'large' ? 'selected' : '' ?>>Grande (Porte G)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="temperament" class="form-label">Temperamento</label>
                    <input type="text" name="temperament" id="temperament" class="form-control form-control-glass" placeholder="Super dócil, brincalhão..." value="<?= esc($pet->temperament) ?>">
                </div>
                <div class="mb-3">
                    <label for="allergies" class="form-label">Alergias</label>
                    <textarea name="allergies" id="allergies" class="form-control form-control-glass" rows="2" placeholder="Shampoos de coco, alergia alimentar..."><?= esc($pet->allergies) ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="medical_restrictions" class="form-label">Restrições Médicas / Recomendações</label>
                    <textarea name="medical_restrictions" id="medical_restrictions" class="form-control form-control-glass" rows="2" placeholder="Problemas cardíacos, problemas na coluna..."><?= esc($pet->medical_restrictions) ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="internal_notes" class="form-label">Notas Internas da Loja (Privado — não visível para outras lojas)</label>
                    <textarea name="internal_notes" id="internal_notes" class="form-control form-control-glass" rows="2" placeholder="Observações internas da equipe..."><?= esc($pet->internal_notes ?? '') ?></textarea>
                </div>
                <div class="mb-4">
                    <label for="photo" class="form-label">Atualizar Foto do Pet (JPG, PNG ou WEBP — máx. 3MB)</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="form-control form-control-glass">
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/pets" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
