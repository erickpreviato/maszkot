<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Login Administrador Geral<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo" style="background: none; -webkit-text-fill-color: initial;">
        <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 44px; width: auto;">
    </div>
    <div class="auth-subtitle">Super Admin Portal</div>
</div>

<div class="auth-card">
    <h4 class="text-center mb-4">Login Central</h4>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success mb-3">
            <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <form action="/super-admin/login" method="post">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="email" class="form-label">E-mail Administrativo</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="admin@maszkot.com.br" required value="admin@maszkot.com.br">
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Senha</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="••••••" required value="123456">
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i> Entrar
        </button>

        <div class="text-center">
            <a href="/" class="auth-link small"><i class="fas fa-arrow-left me-1"></i> Voltar ao início</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
