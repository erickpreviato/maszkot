<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Equipe e Acessos (RBAC)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark fw-bold mb-0">Controle de Equipe</h3>
    <div class="d-flex gap-2">
        <a href="/business/roles" class="btn btn-outline-dark btn-sm d-flex align-items-center" style="border-radius: 8px;">
            <i class="fas fa-user-shield me-1"></i> Gerenciar Cargos
        </a>
        <a href="/business/employees/new" class="btn btn-premium btn-sm d-flex align-items-center">
            <i class="fas fa-user-plus me-1"></i> Adicionar Colaborador
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= session()->getFlashdata('error') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Colaborador</th>
                    <th>E-mail</th>
                    <th>Cargo / Papel</th>
                    <th>Nível de Acesso</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($employees) > 0): ?>
                    <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark fs-6"><?= $emp->name ?></div>
                            </td>
                            <td><?= $emp->email ?></td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 py-2 px-3">
                                    <?php 
                                        switch ($emp->employee_role) {
                                            case 'veterinarian': echo 'Veterinário'; break;
                                            case 'groomer': echo 'Banhador / Tosador'; break;
                                            case 'trainer': echo 'Adestrador / Monitor'; break;
                                            case 'receptionist': echo 'Recepcionista'; break;
                                            default: echo 'Funcionário Geral'; break;
                                        }
                                    ?>
                                </span>
                            </td>
                            <td class="text-secondary"><?= $emp->role === 'admin' ? 'Administrador da Loja' : 'Colaborador Operacional' ?></td>
                            <td>
                                <span class="badge bg-<?= $emp->status === 'active' ? 'success' : 'danger' ?> bg-opacity-10 text-<?= $emp->status === 'active' ? 'success' : 'danger' ?> border border-<?= $emp->status === 'active' ? 'success' : 'danger' ?> border-opacity-25 py-2 px-3">
                                    <?= $emp->status === 'active' ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="/business/employees/edit/<?= $emp->id ?>" class="btn btn-outline-dark btn-sm me-2" style="border-radius: 8px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="/business/employees/delete/<?= $emp->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente remover este colaborador?')">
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
                        <td colspan="6" class="text-center text-secondary py-4">Nenhum funcionário cadastrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
