<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Cargos e Papéis Customizados<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Cargos Customizados</h3>
        <p class="text-muted small mb-0">Gerencie funções específicas do seu estabelecimento para vincular à equipe.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/business/employees" class="btn btn-outline-dark btn-sm d-flex align-items-center" style="border-radius: 8px;">
            <i class="fas fa-arrow-left me-1"></i> Voltar para Equipe
        </a>
        <a href="/business/roles/new" class="btn btn-premium btn-sm d-flex align-items-center">
            <i class="fas fa-plus me-1"></i> Novo Cargo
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
                    <th>Nome do Cargo</th>
                    <th>Descrição / Atribuições</th>
                    <th>Data de Cadastro</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($roles) > 0): ?>
                    <?php foreach ($roles as $role): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark fs-6"><?= esc($role->name) ?></div>
                            </td>
                            <td class="text-secondary"><?= esc($role->description) ?: 'Sem descrição informada.' ?></td>
                            <td class="text-secondary"><?= date('d/m/Y H:i', strtotime($role->created_at)) ?></td>
                            <td class="text-end">
                                <a href="/business/roles/edit/<?= $role->id ?>" class="btn btn-outline-dark btn-sm me-2" style="border-radius: 8px;">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                                <form action="/business/roles/delete/<?= $role->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente excluir este cargo? Todos os colaboradores que o utilizam ficarão sem cargo associado.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" style="border-radius: 8px;">
                                        <i class="fas fa-trash"></i> Excluir
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-5">
                            <i class="fas fa-user-shield fa-2x mb-3 text-muted"></i>
                            <h5>Nenhum cargo customizado criado ainda.</h5>
                            <p class="text-muted small">Os colaboradores utilizarão apenas os cargos padrão do sistema até você cadastrar um novo papel.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
