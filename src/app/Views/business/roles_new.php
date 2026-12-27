<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Criar Novo Cargo<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-plus text-primary me-2"></i> Criar Cargo Customizado</h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/roles/new" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label text-dark fw-semibold">Nome do Cargo / Função</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ex: Monitor de Daycare" value="<?= esc(old('name')) ?>">
                </div>
                
                <div class="mb-4">
                    <label for="description" class="form-label text-dark fw-semibold">Descrição / Responsabilidades (Opcional)</label>
                    <textarea name="description" id="description" class="form-control form-control-glass" rows="2" placeholder="Descreva brevemente as atribuições deste cargo..."><?= esc(old('description')) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label text-dark fw-bold d-block mb-2"><i class="fas fa-key text-primary me-1"></i> Permissões de Acesso do Cargo</label>
                    <div class="row g-2">
                        <?php foreach ($allPerms as $permKey => $meta): ?>
                            <div class="col-md-6">
                                <label class="p-3 rounded-3 d-flex align-items-start gap-2 w-100" style="background: #f8fafc; border: 1px solid var(--border-color); cursor: pointer;">
                                    <input class="form-check-input mt-1" type="checkbox" name="permissions[]" value="<?= esc($permKey) ?>"
                                           <?= $permKey === 'dashboard.view' ? 'checked onclick="return false;"' : '' ?>>
                                    <div>
                                        <div class="fw-semibold text-dark small"><?= esc($meta['label']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= esc($meta['desc']) ?></div>
                                    </div>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/roles" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Criar Cargo</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
