<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Catálogo de Serviços<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark font-weight-bold mb-0">Catálogo de Serviços</h3>
    <a href="/business/services/new" class="btn btn-premium btn-sm">
        <i class="fas fa-plus me-1"></i> Novo Serviço
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Nome do Serviço</th>
                    <th>Valor</th>
                    <th>Tempo Estimado</th>
                    <th>Tipo</th>
                    <th>Cobrança</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($services) > 0): ?>
                    <?php foreach ($services as $srv): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark fs-6"><?= esc($srv->name) ?></div>
                            </td>
                            <td class="fw-bold text-dark">R$ <?= number_format((float) $srv->price, 2, ',', '.') ?></td>
                            <td><?= (int) $srv->duration > 0 ? (int) $srv->duration . ' minutos' : 'N/A' ?></td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 py-2 px-3">
                                    <?= $srv->type === 'unit' ? 'Serviço Avulso' : 'Diária / Hotel' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $srv->recurrence === 'single' ? 'info' : 'warning' ?> bg-opacity-10 text-<?= $srv->recurrence === 'single' ? 'info' : 'warning' ?> border border-<?= $srv->recurrence === 'single' ? 'info' : 'warning' ?> border-opacity-25 py-2 px-3">
                                    <?= $srv->recurrence === 'single' ? 'Cobrança Avulsa' : 'Fatura Mensal' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="/business/services/edit/<?= (int) $srv->id ?>" class="btn btn-outline-dark btn-sm me-2" style="border-radius: 8px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="/business/services/delete/<?= (int) $srv->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente arquivar este serviço do catálogo?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="border-radius: 8px;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Nenhum serviço cadastrado no catálogo.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
