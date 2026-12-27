<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Cargos e Permissões da Equipe<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Cargos & Permissões da Equipe</h3>
        <p class="text-muted small mb-0">Defina exatamente quais módulos cada cargo da sua equipe pode acessar.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/business/employees" class="btn btn-outline-dark btn-sm d-flex align-items-center" style="border-radius: 8px;">
            <i class="fas fa-arrow-left me-1"></i> Voltar para Equipe
        </a>
        <a href="/business/roles/new" class="btn btn-premium btn-sm d-flex align-items-center">
            <i class="fas fa-plus me-1"></i> Novo Cargo Customizado
        </a>
    </div>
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

<!-- Custom Roles -->
<div class="dashboard-card mb-4">
    <h5 class="text-dark fw-bold mb-3"><i class="fas fa-user-tag text-primary me-2"></i> Cargos Customizados do Estabelecimento</h5>
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Nome do Cargo</th>
                    <th>Descrição</th>
                    <th>Permissões Ativas</th>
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
                            <td class="text-secondary small"><?= esc($role->description) ?: 'Sem descrição.' ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($role->permissions as $perm): ?>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                            <?= esc($allPerms[$perm]['label'] ?? $perm) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/business/roles/edit/<?= (int) $role->id ?>" class="btn btn-outline-dark btn-sm me-2" style="border-radius: 8px;">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                                <form action="/business/roles/delete/<?= (int) $role->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente excluir este cargo? Colaboradores vinculados ficarão sem cargo associado.')">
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
                        <td colspan="4" class="text-center text-muted py-4">
                            Nenhum cargo customizado criado ainda. Clique em <strong>Novo Cargo Customizado</strong> para adicionar.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Default Built-in Roles (configurable permissions per tenant) -->
<div class="dashboard-card">
    <h5 class="text-dark fw-bold mb-3"><i class="fas fa-shield-halved text-success me-2"></i> Cargos Padrão do Sistema</h5>
    <p class="text-muted small mb-3">Você pode personalizar quais módulos cada cargo padrão pode acessar no seu estabelecimento. O perfil <strong>Dono / Admin</strong> sempre possui acesso total.</p>
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Cargo Padrão</th>
                    <th>Permissões Ativas</th>
                    <th class="text-end">Configurar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($defaultRoles as $def): ?>
                    <tr>
                        <td><div class="fw-bold text-dark"><?= esc($def['label']) ?></div></td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($def['permissions'] as $perm): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                        <?= esc($allPerms[$perm]['label'] ?? $perm) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="text-end">
                            <a href="/business/roles/default/<?= esc($def['key']) ?>" class="btn btn-outline-dark btn-sm" style="border-radius: 8px;">
                                <i class="fas fa-sliders me-1"></i> Permissões
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
