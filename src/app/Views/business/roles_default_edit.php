<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Permissões do Cargo Padrão<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-2"><i class="fas fa-sliders text-primary me-2"></i> Permissões: <?= esc($roleLabel) ?></h4>
            <p class="text-muted small mb-4">Escolha quais módulos os colaboradores com o cargo <strong><?= esc($roleLabel) ?></strong> podem acessar neste estabelecimento.</p>

            <form action="/business/roles/default/<?= esc($roleKey) ?>" method="post">
                <?= csrf_field() ?>

                <div class="mb-4">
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
                    <button type="submit" class="btn btn-premium px-4">Salvar Permissões</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
