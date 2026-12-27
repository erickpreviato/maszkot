<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Produtos & Estoque<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-boxes-stacked text-primary me-2"></i> Produtos & Controle de Estoque</h3>
        <p class="text-muted small mb-0">Gerencie rações, petiscos, medicamentos e acessórios com baixa automática no PDV.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/business/pos" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fas fa-cart-shopping me-1"></i> Abrir PDV Balcão
        </a>
        <a href="/business/products/new" class="btn btn-premium btn-sm">
            <i class="fas fa-plus me-1"></i> Novo Produto
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Itens Cadastrados</div>
            <div class="fs-3 fw-bold text-dark"><?= count($products) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Alertas de Estoque Baixo</div>
            <div class="fs-3 fw-bold <?= $lowStockCount > 0 ? 'text-danger' : 'text-success' ?>"><?= (int) $lowStockCount ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="small text-muted">Valor Estimado em Estoque (Venda)</div>
            <div class="fs-3 fw-bold text-primary">R$ <?= number_format((float) $totalStockValue, 2, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="dashboard-card mb-4">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Produto / SKU</th>
                    <th>Categoria</th>
                    <th>Preço Venda</th>
                    <th>Estoque Atual</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $p): ?>
                        <?php $isLow = ((int) $p->stock_qty <= (int) $p->min_stock); ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($p->name) ?></div>
                                <?php if (!empty($p->sku)): ?>
                                    <div class="small text-muted">SKU: <?= esc($p->sku) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= esc($p->category) ?></span></td>
                            <td class="fw-bold text-dark">R$ <?= number_format((float) $p->sale_price, 2, ',', '.') ?></td>
                            <td>
                                <span class="badge <?= $isLow ? 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> px-2 py-1">
                                    <?= (int) $p->stock_qty ?> <?= esc($p->unit) ?>
                                    <?php if ($isLow): ?> (Mín: <?= (int) $p->min_stock ?>) <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <?= (int) $p->active === 1
                                    ? '<span class="badge bg-success bg-opacity-10 text-success">Ativo</span>'
                                    : '<span class="badge bg-secondary bg-opacity-10 text-secondary">Inativo</span>' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/business/products/adjust/<?= (int) $p->id ?>" class="btn btn-outline-primary btn-sm" title="Entrada / Saída / Ajuste">
                                    <i class="fas fa-arrows-up-down me-1"></i> Estoque
                                </a>
                                <a href="/business/products/edit/<?= (int) $p->id ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="/business/products/delete/<?= (int) $p->id ?>" method="post" class="d-inline" onsubmit="return confirm('Remover este produto?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Nenhum produto cadastrado ainda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Stock Movements -->
<div class="dashboard-card">
    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-clock-rotate-left text-secondary me-2"></i> Últimas Movimentações de Estoque</h5>
    <div class="table-responsive">
        <table class="table table-premium mb-0 small">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Produto</th>
                    <th>Tipo</th>
                    <th>Qtd</th>
                    <th>Motivo</th>
                    <th>Operador</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($recentMovements) > 0): ?>
                    <?php foreach ($recentMovements as $m): ?>
                        <tr>
                            <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($m->created_at)) ?></td>
                            <td class="fw-semibold text-dark"><?= esc($m->product_name) ?></td>
                            <td>
                                <?php if ($m->type === 'in'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Entrada</span>
                                <?php elseif ($m->type === 'out'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Saída</span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning">Ajuste</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold"><?= (int) $m->quantity ?></td>
                            <td class="text-secondary"><?= esc($m->reason) ?></td>
                            <td class="text-muted"><?= esc($m->user_name ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Nenhuma movimentação registrada ainda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
