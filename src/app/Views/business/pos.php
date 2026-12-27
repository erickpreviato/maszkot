<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>PDV Rápido (Balcão)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-cart-shopping text-primary me-2"></i> PDV Rápido de Balcão</h3>
        <p class="text-muted small mb-0">Venda produtos e serviços em 1 tela — baixa o estoque e lança no caixa automaticamente.</p>
    </div>
    <a href="/business/products" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="fas fa-boxes-stacked me-1"></i> Gerenciar Estoque
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Catalog: Products & Services -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <ul class="nav nav-pills nav-sm" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabProducts" type="button">
                            <i class="fas fa-box me-1"></i> Produtos (<?= count($products) ?>)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabServices" type="button">
                            <i class="fas fa-bath me-1"></i> Serviços (<?= count($services) ?>)
                        </button>
                    </li>
                </ul>
                <input type="text" id="posSearch" class="form-control form-control-sm" style="max-width: 220px;" placeholder="Buscar item ou SKU...">
            </div>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tabProducts">
                    <div class="row g-2" id="posProductsGrid">
                        <?php foreach ($products as $p): ?>
                            <?php $outOfStock = (int) $p->stock_qty <= 0; ?>
                            <div class="col-md-6 pos-item-col" data-search="<?= esc(strtolower($p->name . ' ' . $p->sku . ' ' . $p->category)) ?>">
                                <button type="button"
                                    class="w-100 text-start p-3 rounded-3 border bg-white <?= $outOfStock ? 'opacity-50' : '' ?>"
                                    style="transition: border-color .15s;"
                                    <?= $outOfStock ? 'disabled' : '' ?>
                                    onclick="posAddItem('product', <?= (int) $p->id ?>, <?= esc(json_encode($p->name)) ?>, <?= (float) $p->sale_price ?>, <?= (int) $p->stock_qty ?>)">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="fw-bold text-dark small"><?= esc($p->name) ?></div>
                                        <span class="badge <?= (int) $p->stock_qty <= (int) $p->min_stock ? 'bg-danger bg-opacity-10 text-danger' : 'bg-light text-dark border' ?>">
                                            <?= (int) $p->stock_qty ?> <?= esc($p->unit) ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <span class="small text-muted"><?= esc($p->category) ?></span>
                                        <span class="fw-bold text-primary">R$ <?= number_format((float) $p->sale_price, 2, ',', '.') ?></span>
                                    </div>
                                </button>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($products) === 0): ?>
                            <div class="col-12 text-center text-muted py-4">Nenhum produto ativo. <a href="/business/products/new">Cadastrar produto</a>.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="tabServices">
                    <div class="row g-2" id="posServicesGrid">
                        <?php foreach ($services as $s): ?>
                            <div class="col-md-6 pos-item-col" data-search="<?= esc(strtolower($s->name)) ?>">
                                <button type="button"
                                    class="w-100 text-start p-3 rounded-3 border bg-white"
                                    onclick="posAddItem('service', <?= (int) $s->id ?>, <?= esc(json_encode($s->name)) ?>, <?= (float) $s->price ?>, 999)">
                                    <div class="fw-bold text-dark small"><?= esc($s->name) ?></div>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <span class="small text-muted"><?= (int) $s->duration ?> min</span>
                                        <span class="fw-bold text-success">R$ <?= number_format((float) $s->price, 2, ',', '.') ?></span>
                                    </div>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Checkout Cart -->
    <div class="col-lg-5">
        <div class="dashboard-card">
            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-receipt text-primary me-2"></i> Carrinho da Venda</h5>

            <form action="/business/pos" method="post" id="posCheckoutForm">
                <?= csrf_field() ?>
                <input type="hidden" name="cart_json" id="posCartJson" value="[]">

                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Cliente / Tutor (Opcional)</label>
                    <select name="client_id" class="form-control form-control-glass form-control-sm">
                        <option value="0">Venda Avulsa (Balcão sem cadastro)</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= (int) $c->id ?>"><?= esc($c->name) ?> <?= $c->phone ? '(' . esc($c->phone) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <input type="text" name="customer_name" class="form-control form-control-glass form-control-sm" placeholder="Nome do cliente avulso (opcional)">
                </div>

                <div id="posCartList" class="border rounded-3 p-2 mb-3 bg-light" style="min-height: 140px; max-height: 260px; overflow-y: auto;">
                    <div class="text-center text-muted small py-4">Clique nos produtos ou serviços ao lado para adicionar ao carrinho.</div>
                </div>

                <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background: #0f172a; color: #fff;">
                    <span class="small text-white-50">TOTAL A RECEBER</span>
                    <span class="fs-4 fw-bold" id="posTotalDisplay">R$ 0,00</span>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small mb-1">Forma de Pagamento</label>
                    <select name="payment_method" class="form-control form-control-glass" required>
                        <option value="pix">Pix (Recebimento Instantâneo)</option>
                        <option value="credit_card">Cartão de Crédito</option>
                        <option value="debit_card">Cartão de Débito</option>
                        <option value="cash">Dinheiro</option>
                    </select>
                </div>

                <button type="submit" id="posSubmitBtn" class="btn btn-premium w-100 py-3 fw-bold" disabled>
                    <i class="fas fa-check-circle me-2"></i> Finalizar Venda e Baixar Estoque
                </button>
            </form>
        </div>

        <?php if (count($todaySales) > 0): ?>
        <div class="dashboard-card mt-4">
            <h6 class="fw-bold text-dark mb-2"><i class="fas fa-bolt text-warning me-1"></i> Vendas PDV de Hoje</h6>
            <ul class="list-unstyled mb-0 small d-flex flex-column gap-2">
                <?php foreach ($todaySales as $sale): ?>
                    <li class="d-flex justify-content-between border-bottom pb-1">
                        <span class="text-secondary text-truncate pe-2"><?= esc($sale->description) ?></span>
                        <span class="fw-bold text-success text-nowrap">R$ <?= number_format((float) $sale->amount, 2, ',', '.') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
let posCart = [];

function posAddItem(kind, id, name, price, maxQty) {
    const existing = posCart.find(i => i.kind === kind && i.id === id);
    if (existing) {
        if (existing.qty >= maxQty) {
            alert('Estoque máximo atingido para este item (' + maxQty + ').');
            return;
        }
        existing.qty++;
    } else {
        posCart.push({ kind, id, name, price: Number(price), qty: 1, maxQty: Number(maxQty) });
    }
    posRenderCart();
}

function posChangeQty(idx, delta) {
    const item = posCart[idx];
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) {
        posCart.splice(idx, 1);
    } else if (item.qty > item.maxQty) {
        item.qty = item.maxQty;
    }
    posRenderCart();
}

function posRenderCart() {
    const list = document.getElementById('posCartList');
    const totalEl = document.getElementById('posTotalDisplay');
    const jsonEl = document.getElementById('posCartJson');
    const btn = document.getElementById('posSubmitBtn');

    if (posCart.length === 0) {
        list.innerHTML = '<div class="text-center text-muted small py-4">Clique nos produtos ou serviços ao lado para adicionar ao carrinho.</div>';
        totalEl.textContent = 'R$ 0,00';
        jsonEl.value = '[]';
        btn.disabled = true;
        return;
    }

    let total = 0;
    list.innerHTML = '';
    posCart.forEach((item, idx) => {
        const sub = item.price * item.qty;
        total += sub;
        const row = document.createElement('div');
        row.className = 'd-flex justify-content-between align-items-center bg-white border rounded-2 p-2 mb-2 small';
        row.innerHTML = `
            <div class="min-w-0 pe-2">
                <div class="fw-semibold text-dark text-truncate"></div>
                <div class="text-muted">R$ ${item.price.toFixed(2).replace('.', ',')} × ${item.qty} = <strong>R$ ${sub.toFixed(2).replace('.', ',')}</strong></div>
            </div>
            <div class="btn-group btn-group-sm flex-shrink-0">
                <button type="button" class="btn btn-outline-secondary" onclick="posChangeQty(${idx}, -1)">-</button>
                <button type="button" class="btn btn-outline-secondary" onclick="posChangeQty(${idx}, 1)">+</button>
            </div>
        `;
        row.querySelector('.fw-semibold').textContent = item.name;
        list.appendChild(row);
    });

    totalEl.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    jsonEl.value = JSON.stringify(posCart.map(i => ({ kind: i.kind, id: i.id, qty: i.qty })));
    btn.disabled = false;
}

document.getElementById('posSearch').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.pos-item-col').forEach(col => {
        col.style.display = (!q || col.dataset.search.includes(q)) ? '' : 'none';
    });
});
</script>
<?= $this->endSection() ?>
