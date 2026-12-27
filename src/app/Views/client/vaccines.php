<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Carteira de Vacinação Digital<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-0">Carteira de Vacinação (Global)</h3>
        <span class="small text-muted">Válida para todos os seus pets em qualquer estabelecimento parceiro.</span>
    </div>
    <a href="/meu-pet/vaccines/new" class="btn btn-premium btn-sm">
        <i class="fas fa-plus me-1"></i> Adicionar Vacina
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
    <h5 class="text-dark fw-bold mb-4"><i class="fas fa-file-shield text-primary me-2"></i> Status de Vacinas Cadastradas</h5>
    
    <div class="table-responsive">
        <table class="table table-premium mb-0">
            <thead>
                <tr>
                    <th>Pet</th>
                    <th>Vacina</th>
                    <th>Aplicação</th>
                    <th>Vencimento</th>
                    <th>Status</th>
                    <th class="text-end">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($vaccines) > 0): ?>
                    <?php foreach ($vaccines as $vac): ?>
                        <tr>
                            <td><strong class="text-dark"><?= esc($vac->pet_name) ?></strong></td>
                            <td><div class="fw-bold text-dark"><?= esc($vac->vaccine_name) ?></div></td>
                            <td class="text-secondary"><?= date('d/m/Y', strtotime($vac->application_date)) ?></td>
                            <td class="fw-semibold text-dark"><?= date('d/m/Y', strtotime($vac->expiration_date)) ?></td>
                            <td>
                                <?php 
                                    $today = date('Y-m-d');
                                    $expiringDate = date('Y-m-d', strtotime('+30 days'));
                                    
                                    if ($vac->expiration_date < $today) {
                                        echo '<span class="badge bg-danger text-white px-3 py-2 rounded-2">Expirada / Vencida</span>';
                                    } elseif ($vac->expiration_date <= $expiringDate) {
                                        echo '<span class="badge bg-warning text-dark px-3 py-2 rounded-2">Vence em breve</span>';
                                    } else {
                                        echo '<span class="badge bg-success text-white px-3 py-2 rounded-2">Em Dia</span>';
                                    }
                                ?>
                            </td>
                            <td class="text-end">
                                <?php if ($vac->proof_file): ?>
                                    <a href="<?= esc($vac->proof_file) ?>" target="_blank" class="btn btn-outline-dark btn-sm me-2" style="border-radius: 8px;">
                                        <i class="fas fa-file-pdf"></i> Ver Anexo
                                    </a>
                                <?php endif; ?>
                                <form action="/meu-pet/vaccines/delete/<?= (int) $vac->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja remover esta vacina do histórico?')">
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
                        <td colspan="6" class="text-center text-muted py-5">Nenhuma vacina cadastrada. Insira o comprovante clicando em "Adicionar Vacina"!</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
