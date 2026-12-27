<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Editar Plano<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-gem text-primary me-2"></i> Editar Plano: <?= esc($plan->name) ?></h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/super-admin/plans/edit/<?= (int) $plan->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label">Nome do Plano</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ex: Plano Standard" value="<?= esc($plan->name) ?>">
                </div>
                <div class="mb-3">
                    <label for="price" class="form-label">Preço Mensal (R$)</label>
                    <input type="number" step="0.01" min="0" name="price" id="price" class="form-control form-control-glass" required placeholder="199.90" value="<?= esc($plan->price) ?>">
                </div>
                <div class="mb-3">
                    <label for="limit_pets" class="form-label">Limite de Pets Cadastrados</label>
                    <input type="number" min="0" name="limit_pets" id="limit_pets" class="form-control form-control-glass" required placeholder="100 (Use 0 para Ilimitados)" value="<?= esc($plan->limit_pets) ?>">
                    <div class="form-text text-muted">Defina 0 para pets ilimitados.</div>
                </div>
                <div class="mb-4">
                    <label for="limit_users" class="form-label">Limite de Usuários por Estabelecimento</label>
                    <input type="number" min="0" name="limit_users" id="limit_users" class="form-control form-control-glass" required placeholder="5 (Use 0 para Ilimitados)" value="<?= esc($plan->limit_users) ?>">
                    <div class="form-text text-muted">Defina 0 para usuários ilimitados.</div>
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/super-admin/plans" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
