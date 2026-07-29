<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Área do Tutor<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Establishment Switcher widget (RF010) -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="dashboard-card p-3 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: rgba(244, 63, 94, 0.05); border-color: rgba(244, 63, 94, 0.2);">
            <div class="d-flex align-items-center">
                <div class="bg-danger bg-opacity-25 rounded-circle p-2 d-flex align-items-center justify-content-center me-3" style="width: 42px; height: 42px;">
                    <i class="fas fa-store text-danger"></i>
                </div>
                <div>
                    <h6 class="text-dark mb-0 fw-bold">Interagir com outro Estabelecimento?</h6>
                    <div class="small text-muted">Você utiliza múltiplos petshops ou hotéis. Alterne a qualquer momento:</div>
                </div>
            </div>
            
            <form action="/meu-pet/switch-tenant" method="post" class="d-flex gap-2 align-items-center">
                <?= csrf_field() ?>
                <select name="tenant_id" class="form-control form-control-glass py-2" style="background: #fff; min-width: 220px;" required>
                    <?php foreach ($mappedTenants as $t): ?>
                        <option value="<?= $t->tenant_id ?>" <?= $t->tenant_id == session()->get('active_tenant_id') ? 'selected' : '' ?>>
                            <?= $t->company_name ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-premium py-2 px-3">
                    <i class="fas fa-rotate me-1"></i> Alternar
                </button>
            </form>
        </div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= session()->getFlashdata('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Active Check-ins (RF009 / RF013) -->
    <?php if (count($activeCheckins) > 0): ?>
        <div class="col-12">
            <div class="dashboard-card p-3" style="background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.25);">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="spinner-grow text-success me-3" role="status" style="width: 20px; height: 20px;"></div>
                        <h6 class="text-dark fw-bold mb-0">
                            Status: 
                            <?php foreach ($activeCheckins as $check): ?>
                                <strong class="text-success"><?= $check->pet_name ?></strong> está hospedado conosco agora! 🐾
                            <?php endforeach; ?>
                        </h6>
                    </div>
                    <a href="/meu-pet/timeline" class="btn btn-outline-success btn-sm px-3" style="border-radius: 8px;"><i class="fas fa-eye me-1"></i> Ver Rotina</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bill status (Faturamento consolidado) -->
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> Extrato de Comanda Aberta</h5>
            <div class="text-muted small">Seu faturamento acumulado neste estabelecimento:</div>
            
            <div class="my-4 py-3 text-center rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                <div class="small text-muted mb-1">Total Consumido (Parcial)</div>
                <h1 class="text-dark fw-bold mb-0">R$ <?= number_format($bill->total_amount ?? 0.00, 2, ',', '.') ?></h1>
                <div class="small text-warning mt-2 fw-semibold">
                    <i class="far fa-clock"></i> Comanda com fechamento no final do ciclo
                </div>
            </div>

            <div class="text-muted small">
                Para sua comodidade, todos os banhos, tosas e diárias acumuladas ao longo do mês são consolidadas em uma única fatura.
            </div>
            
            <div class="mt-4 pt-3 border-top" style="border-color: var(--border-color);">
                <a href="/meu-pet/timeline" class="btn btn-outline-dark btn-sm w-100 py-2" style="border-radius: 8px;">
                    <i class="fas fa-list-check me-2"></i> Ver Consumos Detalhados
                </a>
            </div>
        </div>
    </div>

    <!-- Tutor Pets profiles -->
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-dog text-primary me-2"></i> Meus Pets Cadastrados</h5>
            
            <div class="row g-3">
                <?php if (count($pets) > 0): ?>
                    <?php foreach ($pets as $pet): ?>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 h-100 d-flex flex-column" style="background: #f8fafc; border: 1px solid var(--border-color);">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 50px; height: 50px; min-width: 50px;">
                                        <?php if ($pet->photo): ?>
                                            <img src="<?= $pet->photo ?>" alt="<?= $pet->name ?>" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            🐾
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h6 class="text-dark fw-bold mb-0"><?= $pet->name ?></h6>
                                        <span class="small text-muted" style="font-size: 0.75rem;"><?= $pet->breed ?? 'Sem Raça' ?> • <?= $pet->size === 'small' ? 'Porte P' : ($pet->size === 'medium' ? 'Porte M' : 'Porte G') ?></span>
                                    </div>
                                </div>
                                
                                <ul class="list-unstyled text-muted small mt-3 mb-4 flex-grow-1" style="line-height: 1.8;">
                                    <li><strong class="text-dark">Temperamento:</strong> <?= $pet->temperament ?: 'Não inf.' ?></li>
                                    <li><strong class="text-dark">Alergias:</strong> <?= $pet->allergies ?: 'Nenhuma' ?></li>
                                    <li><strong class="text-dark">Restrições:</strong> <?= $pet->medical_restrictions ?: 'Nenhuma' ?></li>
                                </ul>

                                <div class="text-end">
                                    <a href="/meu-pet/pet/edit/<?= $pet->id ?>" class="btn btn-outline-dark btn-sm px-3" style="border-radius: 8px;">
                                        <i class="fas fa-edit me-1"></i> Editar Perfil
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-4 text-secondary">
                        Nenhum pet cadastrado para o seu perfil neste estabelecimento.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
