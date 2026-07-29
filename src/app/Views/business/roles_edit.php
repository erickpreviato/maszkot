<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Cargo<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Cargo Customizado</h4>

            <form action="/business/roles/edit/<?= $role->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label text-dark fw-semibold">Nome do Cargo / Função</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ex: Monitor de Daycare" value="<?= esc($role->name) ?>">
                </div>
                
                <div class="mb-4">
                    <label for="description" class="form-label text-dark fw-semibold">Descrição / Responsabilidades (Opcional)</label>
                    <textarea name="description" id="description" class="form-control form-control-glass" rows="4" placeholder="Descreva brevemente as atribuições deste cargo no seu estabelecimento..."><?= esc($role->description) ?></textarea>
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/roles" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
