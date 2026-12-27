<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Serviço<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Serviço: <?= esc($service->name) ?></h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/services/edit/<?= (int) $service->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label">Nome do Serviço</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Banho e Tosa Completa" value="<?= esc($service->name) ?>">
                </div>
                <div class="mb-3">
                    <label for="price" class="form-label">Valor (R$)</label>
                    <input type="number" step="0.01" min="0" name="price" id="price" class="form-control form-control-glass" required placeholder="80.00" value="<?= esc($service->price) ?>">
                </div>
                <div class="mb-3">
                    <label for="duration" class="form-label">Duração Estimada (minutos)</label>
                    <input type="number" min="0" name="duration" id="duration" class="form-control form-control-glass" required placeholder="60" value="<?= esc($service->duration) ?>">
                </div>
                <div class="mb-3">
                    <label for="type" class="form-label">Tipo do Serviço</label>
                    <select name="type" id="type" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="unit" <?= $service->type === 'unit' ? 'selected' : '' ?>>Avulso / Unitário (Banho, Tosa, Vet...)</option>
                        <option value="daily" <?= $service->type === 'daily' ? 'selected' : '' ?>>Diária (Hotel / Hospedagem / Creche)</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="recurrence" class="form-label">Tipo de Recorrência / Lançamento</label>
                    <select name="recurrence" id="recurrence" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="single" <?= $service->recurrence === 'single' ? 'selected' : '' ?>>Serviço Avulso (Lançado e Pago de imediato)</option>
                        <option value="monthly" <?= $service->recurrence === 'monthly' ? 'selected' : '' ?>>Serviço Mensal (Acumulado em Comanda Aberta)</option>
                    </select>
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/services" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
