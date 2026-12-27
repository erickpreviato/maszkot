<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Caixa & Comissões<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $methodLabels = [
        'pix'         => 'Pix',
        'cash'        => 'Dinheiro',
        'credit_card' => 'Cartão Crédito',
        'debit_card'  => 'Cartão Débito',
        'gateway'     => 'Gateway Online',
    ];
?>
<h3 class="text-dark fw-bold mb-4">Caixa Real, Despesas & Comissões (Mês Atual)</h3>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="text-muted small">Entradas do Mês</div>
            <h2 class="text-success fw-bold mb-0 mt-1">R$ <?= number_format((float) $inflow, 2, ',', '.') ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="text-muted small">Saídas / Despesas / Sangrias</div>
            <h2 class="text-danger fw-bold mb-0 mt-1">R$ <?= number_format((float) $outflow, 2, ',', '.') ?></h2>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dashboard-card">
            <div class="text-muted small">Saldo Líquido em Caixa</div>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format((float) $balance, 2, ',', '.') ?></h2>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- New Cash Movement Form -->
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-money-bill-transfer text-primary me-2"></i> Lançamento Manual</h5>
            <form action="/business/cashier" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo</label>
                    <select name="type" class="form-control form-control-glass" required>
                        <option value="out">Saída (Despesa / Sangria / Compra)</option>
                        <option value="in">Entrada (Suprimento / Receita Avulsa)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Categoria</label>
                    <input type="text" name="category" class="form-control form-control-glass" required placeholder="Ex: Shampoo / Insumos, Aluguel, Suprimento">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Forma de Pagamento</label>
                    <select name="payment_method" class="form-control form-control-glass" required>
                        <?php foreach ($methodLabels as $k => $lbl): ?>
                            <option value="<?= esc($k) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Descrição</label>
                    <input type="text" name="description" class="form-control form-control-glass" required placeholder="Detalhes do lançamento">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Valor (R$)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-glass" required placeholder="50.00">
                </div>
                <button type="submit" class="btn btn-premium w-100 py-2">Registrar no Caixa</button>
            </form>
        </div>
    </div>

    <!-- Staff Commissions + Breakdown by Payment Method -->
    <div class="col-lg-8">
        <div class="dashboard-card mb-4">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-wallet text-success me-2"></i> Entradas por Forma de Pagamento (Mês)</h5>
            <div class="d-flex flex-wrap gap-2">
                <?php if (count($byMethod) > 0): ?>
                    <?php foreach ($byMethod as $m): ?>
                        <div class="p-3 rounded-3 border bg-light flex-fill" style="min-width: 140px;">
                            <div class="small text-muted"><?= esc($methodLabels[$m->payment_method] ?? $m->payment_method) ?></div>
                            <div class="fw-bold text-dark fs-5">R$ <?= number_format((float) $m->total, 2, ',', '.') ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-muted small">Nenhuma entrada registrada neste mês ainda.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-percent text-primary me-2"></i> Comissões da Equipe (Mês Atual)</h5>
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>% Comissão</th>
                            <th>Atendimentos</th>
                            <th>Faturamento Bruto</th>
                            <th class="text-end">Comissão a Pagar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($commissions) > 0): ?>
                            <?php foreach ($commissions as $c): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?= esc($c->employee_name) ?></td>
                                    <td><?= number_format((float) $c->commission_pct, 1, ',', '.') ?>%</td>
                                    <td><?= (int) $c->services_count ?></td>
                                    <td>R$ <?= number_format((float) $c->gross_total, 2, ',', '.') ?></td>
                                    <td class="text-end fw-bold text-success">R$ <?= number_format((float) $c->commission_total, 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Nenhuma comissão calculada neste mês. Defina o % de comissão em Equipe.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Movements Ledger -->
<div class="dashboard-card">
    <h5 class="text-dark fw-bold mb-3"><i class="fas fa-list text-primary me-2"></i> Extrato Recente de Movimentações</h5>
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Data/Hora</th>
                    <th>Tipo</th>
                    <th>Categoria / Descrição</th>
                    <th>Forma</th>
                    <th>Operador</th>
                    <th class="text-end">Valor</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($movements) > 0): ?>
                    <?php foreach ($movements as $mv): ?>
                        <tr>
                            <td class="text-secondary small"><?= date('d/m/Y H:i', strtotime($mv->occurred_at)) ?></td>
                            <td>
                                <span class="badge bg-<?= $mv->type === 'in' ? 'success' : 'danger' ?> bg-opacity-10 text-<?= $mv->type === 'in' ? 'success' : 'danger' ?> border">
                                    <?= $mv->type === 'in' ? 'Entrada' : 'Saída' ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark small"><?= esc($mv->category) ?></div>
                                <div class="small text-muted"><?= esc($mv->description) ?></div>
                            </td>
                            <td class="small"><?= esc($methodLabels[$mv->payment_method] ?? $mv->payment_method) ?></td>
                            <td class="small text-muted"><?= esc($mv->user_name ?: 'Sistema / Webhook') ?></td>
                            <td class="text-end fw-bold text-<?= $mv->type === 'in' ? 'success' : 'danger' ?>">
                                <?= $mv->type === 'in' ? '+' : '-' ?> R$ <?= number_format((float) $mv->amount, 2, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma movimentação registrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
