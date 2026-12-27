<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Novo Produto<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-box-open text-primary me-2"></i> Cadastrar Novo Produto</h4>
            <p class="text-muted small mb-4">Adicione rações, petiscos, medicamentos ou acessórios para venda no PDV.</p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/products/new" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Nome do Produto *</label>
                        <input type="text" name="name" class="form-control form-control-glass" required placeholder="Ex: Ração Golden Cães Adultos 15kg" value="<?= esc(old('name')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">SKU / Código de Barras</label>
                        <input type="text" name="sku" class="form-control form-control-glass" placeholder="Ex: RAC-001" value="<?= esc(old('sku')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Categoria *</label>
                        <select name="category" class="form-control form-control-glass" required>
                            <?php foreach (['Ração', 'Petiscos', 'Medicamentos', 'Higiene', 'Acessórios', 'Brinquedos', 'Outros'] as $cat): ?>
                                <option value="<?= esc($cat) ?>" <?= old('category') === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Preço de Venda (R$) *</label>
                        <input type="number" step="0.01" min="0" name="sale_price" class="form-control form-control-glass" required value="<?= esc(old('sale_price')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Preço de Custo (R$)</label>
                        <input type="number" step="0.01" min="0" name="cost_price" class="form-control form-control-glass" value="<?= esc(old('cost_price') ?: '0.00') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estoque Inicial *</label>
                        <input type="number" min="0" name="stock_qty" class="form-control form-control-glass" required value="<?= esc(old('stock_qty') ?: '0') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estoque Mínimo (Alerta) *</label>
                        <input type="number" min="0" name="min_stock" class="form-control form-control-glass" required value="<?= esc(old('min_stock') ?: '5') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Unidade *</label>
                        <select name="unit" class="form-control form-control-glass" required>
                            <option value="un">Unidade (un)</option>
                            <option value="sc">Saco (sc)</option>
                            <option value="pct">Pacote (pct)</option>
                            <option value="cx">Caixa (cx)</option>
                            <option value="fr">Frasco (fr)</option>
                            <option value="kg">Quilo (kg)</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/products" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Produto</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
