<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Produto<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-edit text-primary me-2"></i> Editar Produto</h4>
            <p class="text-muted small mb-4">Para alterar a quantidade em estoque, use a opção "Estoque" (entrada/saída auditada).</p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/products/edit/<?= (int) $product->id ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Nome do Produto *</label>
                        <input type="text" name="name" class="form-control form-control-glass" required value="<?= esc($product->name) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">SKU / Código</label>
                        <input type="text" name="sku" class="form-control form-control-glass" value="<?= esc($product->sku) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Categoria *</label>
                        <select name="category" class="form-control form-control-glass" required>
                            <?php foreach (['Ração', 'Petiscos', 'Medicamentos', 'Higiene', 'Acessórios', 'Brinquedos', 'Outros'] as $cat): ?>
                                <option value="<?= esc($cat) ?>" <?= $product->category === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Preço de Venda (R$) *</label>
                        <input type="number" step="0.01" min="0" name="sale_price" class="form-control form-control-glass" required value="<?= esc($product->sale_price) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Preço de Custo (R$)</label>
                        <input type="number" step="0.01" min="0" name="cost_price" class="form-control form-control-glass" value="<?= esc($product->cost_price) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estoque Mínimo *</label>
                        <input type="number" min="0" name="min_stock" class="form-control form-control-glass" required value="<?= (int) $product->min_stock ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Unidade *</label>
                        <select name="unit" class="form-control form-control-glass" required>
                            <?php foreach (['un' => 'Unidade (un)', 'sc' => 'Saco (sc)', 'pct' => 'Pacote (pct)', 'cx' => 'Caixa (cx)', 'fr' => 'Frasco (fr)', 'kg' => 'Quilo (kg)'] as $u => $ul): ?>
                                <option value="<?= esc($u) ?>" <?= $product->unit === $u ? 'selected' : '' ?>><?= esc($ul) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="active" value="1" id="prodActive" <?= (int) $product->active === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="prodActive">Disponível no PDV</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="/business/products" class="btn btn-outline-secondary px-4">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
