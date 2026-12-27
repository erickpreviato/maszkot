<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Cargo<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Cargo Customizado</h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/roles/edit/<?= (int) $role->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label text-dark fw-semibold">Nome do Cargo / Função</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required value="<?= esc($role->name) ?>">
                </div>
                
                <div class="mb-4">
                    <label for="description" class="form-label text-dark fw-semibold">Descrição / Responsabilidades (Opcional)</label>
                    <textarea name="description" id="description" class="form-control form-control-glass" rows="2"><?= esc($role->description) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label text-dark fw-bold d-block mb-2"><i class="fas fa-key text-primary me-1"></i> Permissões de Acesso do Cargo</label>
                    <div class="row g-2">
                        <?php foreach ($allPerms as $permKey => $meta): ?>
                            <?php $checked = in_array($permKey, $assignedPerms, true) || $permKey === 'dashboard.view'; ?>
                            <div class="col-md-6">
                                <label class="p-3 rounded-3 d-flex align-items-start gap-2 w-100" style="background: #f8fafc; border: 1px solid var(--border-color); cursor: pointer;">
                                    <input class="form-check-input mt-1" type="checkbox" name="permissions[]" value="<?= esc($permKey) ?>"
                                           <?= $checked ? 'checked' : '' ?>
                                           <?= $permKey === 'dashboard.view' ? 'onclick="return false;"' : '' ?>>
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
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
