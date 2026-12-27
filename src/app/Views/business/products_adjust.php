<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Movimentar Estoque<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-arrows-up-down text-primary me-2"></i> Movimentar Estoque</h4>
            <p class="text-muted small mb-4">
                Produto: <strong class="text-dark"><?= esc($product->name) ?></strong> • Estoque Atual:
                <span class="badge bg-primary bg-opacity-10 text-primary"><?= (int) $product->stock_qty ?> <?= esc($product->unit) ?></span>
            </p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/products/adjust/<?= (int) $product->id ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo de Movimentação *</label>
                    <select name="type" class="form-control form-control-glass" required>
                        <option value="in">Entrada (Compra / Reposição de Fornecedor)</option>
                        <option value="out">Saída Manual (Uso Interno / Perda / Validade)</option>
                        <option value="adjustment">Balanço / Definir Novo Saldo Exato</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Quantidade (<?= esc($product->unit) ?>) *</label>
                    <input type="number" min="1" name="quantity" class="form-control form-control-glass" required placeholder="Ex: 10">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Motivo / Observação</label>
                    <input type="text" name="reason" class="form-control form-control-glass" placeholder="Ex: Nota fiscal #4521 fornecedor">
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/products" class="btn btn-outline-secondary px-4">Voltar</a>
                    <button type="submit" class="btn btn-premium px-4">Registrar Movimentação</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
