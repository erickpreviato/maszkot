<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Gestão de Clientes (Tutores)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark font-weight-bold mb-0">Clientes (Tutores)</h3>
    <a href="/business/clients/new" class="btn btn-premium btn-sm">
        <i class="fas fa-user-plus me-1"></i> Cadastrar Tutor
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Nome do Tutor</th>
                    <th>CPF</th>
                    <th>E-mail</th>
                    <th>WhatsApp / Contato</th>
                    <th>Data Cadastro</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($clients) > 0): ?>
                    <?php foreach ($clients as $client): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 32px; height: 32px; font-size: 0.85rem; background: var(--primary-gradient) !important;">
                                        <?= esc(strtoupper(substr($client->name, 0, 1))) ?>
                                    </div>
                                    <div class="fw-bold text-dark"><?= esc($client->name) ?></div>
                                </div>
                            </td>
                            <td><?= esc($client->cpf ?: 'Não inf.') ?></td>
                            <td><?= esc($client->email) ?></td>
                            <td class="text-success"><i class="fab fa-whatsapp me-1"></i> <?= esc($client->phone ?: 'S/N') ?></td>
                            <td><?= date('d/m/Y', strtotime($client->created_at)) ?></td>
                            <td class="text-end">
                                <a href="/business/clients/edit/<?= (int) $client->id ?>" class="btn btn-outline-dark btn-sm" style="border-radius: 8px;">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary py-4">Nenhum cliente tutor associado a este estabelecimento.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
