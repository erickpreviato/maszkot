<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Selecione seu Portal<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo">
        <i class="fas fa-paw"></i> Maszkot
    </div>
    <div class="auth-subtitle">Gestão Integrada para Estabelecimentos Pets</div>
</div>

<div class="auth-card" style="max-width: 600px; margin: 0 auto;">
    <h4 class="text-center mb-4 font-weight-bold">Qual portal deseja interagir?</h4>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success mb-3">
            <i class="fas fa-check-circle me-2"></i> <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column gap-3">
        <!-- Client / Tutor Card -->
        <a href="/meu-pet/login" class="btn btn-outline-light text-start d-flex align-items-center p-3" style="text-decoration: none; border-radius: 16px;">
            <div class="bg-danger bg-opacity-25 text-danger rounded-circle p-3 d-flex align-items-center justify-content-center me-3" style="width: 54px; height: 54px;">
                <i class="fas fa-user-tag fa-lg"></i>
            </div>
            <div>
                <div class="fw-bold text-white fs-5">Portal do Cliente (Tutor)</div>
                <div class="small text-secondary" style="color: var(--text-muted) !important;">Acompanhe a vacinação, histórico e consumo do seu pet.</div>
            </div>
            <i class="fas fa-chevron-right ms-auto text-secondary"></i>
        </a>

        <!-- Tenant / Business Card -->
        <a href="/business/login" class="btn btn-outline-light text-start d-flex align-items-center p-3" style="text-decoration: none; border-radius: 16px;">
            <div class="bg-primary bg-opacity-25 text-primary rounded-circle p-3 d-flex align-items-center justify-content-center me-3" style="width: 54px; height: 54px;">
                <i class="fas fa-store fa-lg"></i>
            </div>
            <div>
                <div class="fw-bold text-white fs-5">Painel do Estabelecimento</div>
                <div class="small text-secondary" style="color: var(--text-muted) !important;">Gerencie agendamentos, check-ins, pets e financeiro.</div>
            </div>
            <i class="fas fa-chevron-right ms-auto text-secondary"></i>
        </a>

        <!-- SaaS Admin Card -->
        <a href="/super-admin/login" class="btn btn-outline-light text-start d-flex align-items-center p-3" style="text-decoration: none; border-radius: 16px;">
            <div class="bg-warning bg-opacity-25 text-warning rounded-circle p-3 d-flex align-items-center justify-content-center me-3" style="width: 54px; height: 54px;">
                <i class="fas fa-shield-halved fa-lg"></i>
            </div>
            <div>
                <div class="fw-bold text-white fs-5">Administração Global (SaaS)</div>
                <div class="small text-secondary" style="color: var(--text-muted) !important;">Painel administrativo central da plataforma.</div>
            </div>
            <i class="fas fa-chevron-right ms-auto text-secondary"></i>
        </a>
    </div>

    <hr class="my-4" style="border-color: var(--glass-border);">

    <div class="text-center">
        <p class="mb-2 text-secondary small">É dono de um petshop, hotel ou creche?</p>
        <a href="/business/register" class="btn btn-primary w-100 py-2">
            <i class="fas fa-rocket me-2"></i> Criar Conta do Estabelecimento
        </a>
    </div>
</div>
<?= $this->endSection() ?>
