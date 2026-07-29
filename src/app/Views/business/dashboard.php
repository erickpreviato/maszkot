<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Dashboard Operacional<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Stat 1: Pets Checked-in -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-primary bg-opacity-10 text-primary" style="background: rgba(167, 139, 250, 0.15) !important;">
                <i class="fas fa-dog text-primary"></i>
            </div>
            <div class="text-secondary small">Pets no Estabelecimento</div>
            <h2 class="text-dark fw-bold mb-0 mt-1"><?= $activeCheckinsCount ?></h2>
            <div class="small text-success mt-2">
                <i class="fas fa-circle-check"></i> Presentes no hotel/creche hoje
            </div>
        </div>
    </div>
    
    <!-- Stat 2: Daily Sales -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-success bg-opacity-10 text-success" style="background: rgba(16, 185, 129, 0.15) !important;">
                <i class="fas fa-cash-register text-success"></i>
            </div>
            <div class="text-secondary small">Caixa Diário</div>
            <h2 class="text-dark fw-bold mb-0 mt-1">R$ <?= number_format($dailyBilling, 2, ',', '.') ?></h2>
            <div class="small text-success mt-2">
                <i class="fas fa-arrow-trend-up"></i> Pagamentos avulsos + comanda
            </div>
        </div>
    </div>

    <!-- Stat 3: Open Comandas -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning" style="background: rgba(245, 158, 11, 0.15) !important;">
                <i class="fas fa-receipt text-warning"></i>
            </div>
            <div class="text-secondary small">Comandas Mensais Abertas</div>
            <h2 class="text-dark fw-bold mb-0 mt-1"><?= $openComandas ?></h2>
            <div class="small text-warning mt-2">
                <i class="fas fa-clock"></i> Faturamento pendente ciclado
            </div>
        </div>
    </div>

    <!-- Stat 4: Registered Pets -->
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="stat-icon bg-danger bg-opacity-10 text-danger" style="background: rgba(244, 63, 94, 0.15) !important;">
                <i class="fas fa-paw text-danger"></i>
            </div>
            <div class="text-secondary small">Total Pets Atendidos</div>
            <h2 class="text-dark fw-bold mb-0 mt-1"><?= $totalPets ?></h2>
            <div class="small text-secondary mt-2">
                Cadastrados na base da loja
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Quick Actions -->
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-rocket text-primary me-2"></i> Ações Rápidas</h5>
            <div class="d-flex flex-column gap-3">
                <a href="/business/checkin" class="btn btn-premium w-100 py-3 text-start d-flex align-items-center">
                    <i class="fas fa-sign-in-alt fa-lg me-3"></i>
                    <div>
                        <div class="fw-bold fs-6">Efetuar Novo Check-in</div>
                        <div class="small fw-normal text-secondary-emphasis" style="font-size: 0.8rem; opacity: 0.7;">Entrada de Pet no Hotel/Creche</div>
                    </div>
                </a>
                <a href="/business/billing" class="btn btn-outline-dark w-100 py-3 text-start d-flex align-items-center" style="border-radius: 12px; border-color: var(--border-color); background: #ffffff;">
                    <i class="fas fa-tag fa-lg text-primary me-3"></i>
                    <div>
                        <div class="fw-bold text-dark fs-6">Lançar Serviço</div>
                        <div class="small text-muted" style="font-size: 0.8rem;">Cobrança Avulsa ou Adicionar Comanda</div>
                    </div>
                </a>
                <a href="/business/pets" class="btn btn-outline-dark w-100 py-3 text-start d-flex align-items-center" style="border-radius: 12px; border-color: var(--border-color); background: #ffffff;">
                    <i class="fas fa-plus fa-lg text-success me-3"></i>
                    <div>
                        <div class="fw-bold text-dark fs-6">Cadastrar Pet</div>
                        <div class="small text-muted" style="font-size: 0.8rem;">Adicionar novo pet e vincular tutor</div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- Active checkins list -->
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="text-dark fw-bold mb-0"><i class="fas fa-door-open text-success me-2"></i> Pets Hospedados / Creche Hoje</h5>
                <a href="/business/checkin" class="btn btn-outline-dark btn-sm" style="border-radius: 8px;">Gerenciar Painel</a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-premium mb-0">
                    <thead>
                        <tr>
                            <th>Pet</th>
                            <th>Raça</th>
                            <th>Tutor Responsável</th>
                            <th>Entrada (Check-in)</th>
                            <th class="text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($activeCheckins) > 0): ?>
                            <?php foreach ($activeCheckins as $check): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 32px; height: 32px; font-size: 0.85rem; background: var(--primary-gradient) !important;">
                                                <?= strtoupper(substr($check->pet_name, 0, 1)) ?>
                                            </div>
                                            <div class="fw-bold text-dark"><?= $check->pet_name ?></div>
                                        </div>
                                    </td>
                                    <td class="text-secondary"><?= $check->breed ?? 'S/R' ?></td>
                                    <td class="text-secondary"><?= $check->tutor_name ?></td>
                                    <td class="text-warning fw-semibold"><i class="far fa-clock me-1"></i> <?= date('d/m H:i', strtotime($check->checkin_time)) ?></td>
                                    <td class="text-end">
                                        <form action="/business/checkin/out/<?= $check->id ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Deseja realizar o CHECK-OUT do pet?')">
                                                <i class="fas fa-sign-out-alt"></i> Checkout
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Nenhum pet hospedado no momento.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
