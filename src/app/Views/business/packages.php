<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Pacotes & Saldo de Sessões<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Pacotes & Planos de Sessões</h3>
        <p class="text-muted small mb-0">Controle pacotes mensais (ex: 4 banhos ou 8 diárias de creche) com baixa de saldo em 1 clique.</p>
    </div>
    <a href="/business/packages/new" class="btn btn-premium btn-sm">
        <i class="fas fa-box-open me-1"></i> Vender Novo Pacote
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <?php if (count($packages) > 0): ?>
        <?php foreach ($packages as $pkg): ?>
            <?php
                $remaining = max(0, (int) $pkg->total_sessions - (int) $pkg->used_sessions);
                $pct = (int) $pkg->total_sessions > 0 ? min(100, (int) round(((int) $pkg->used_sessions / (int) $pkg->total_sessions) * 100)) : 100;
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="dashboard-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="text-dark fw-bold mb-0"><?= esc($pkg->name) ?></h5>
                            <div class="small text-muted"><?= esc($pkg->pet_name) ?> • Tutor: <?= esc($pkg->tutor_name) ?></div>
                        </div>
                        <span class="badge bg-<?= $pkg->status === 'active' ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= $pkg->status === 'active' ? 'success' : 'secondary' ?> border">
                            <?= $pkg->status === 'active' ? 'Ativo' : 'Finalizado' ?>
                        </span>
                    </div>

                    <div class="small text-muted mb-3">Serviço vinculado: <strong><?= esc($pkg->service_name) ?></strong></div>

                    <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span>Sessões Utilizadas</span>
                            <span class="text-primary"><?= (int) $pkg->used_sessions ?> / <?= (int) $pkg->total_sessions ?></span>
                        </div>
                        <div class="progress mb-2" style="height: 8px;">
                            <div class="progress-bar bg-primary" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <div class="small text-muted">Restantes: <strong class="text-dark"><?= $remaining ?></strong> • Valor pago: <strong>R$ <?= number_format((float) $pkg->price_paid, 2, ',', '.') ?></strong></div>
                        <?php if (!empty($pkg->expires_at)): ?>
                            <div class="small text-muted mt-1">Validade: <?= date('d/m/Y', strtotime($pkg->expires_at)) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-auto pt-2 border-top d-flex justify-content-end">
                        <?php if ($pkg->status === 'active' && $remaining > 0): ?>
                            <form action="/business/packages/consume/<?= (int) $pkg->id ?>" method="post" onsubmit="return confirm('Registrar uso de 1 sessão deste pacote?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-premium btn-sm">
                                    <i class="fas fa-check me-1"></i> Usar 1 Sessão (-1)
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="small text-muted"><i class="fas fa-circle-check text-success me-1"></i> Todas as sessões utilizadas</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="dashboard-card text-center py-5 text-muted">
                <i class="fas fa-box-open fa-2x mb-2 opacity-50"></i>
                <h5>Nenhum pacote ativo cadastrado.</h5>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
