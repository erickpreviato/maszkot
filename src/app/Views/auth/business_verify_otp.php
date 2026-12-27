<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Validar Código de Acesso<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo" style="background: none; -webkit-text-fill-color: initial;">
        <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 44px; width: auto;">
    </div>
    <div class="auth-subtitle">Verificação de Segurança</div>
</div>

<div class="auth-card" style="max-width: 460px; margin: 0 auto;">
    <h4 class="text-center mb-2">Digite seu código de 6 dígitos</h4>
    <p class="text-center small text-secondary mb-4">
        Enviado para <strong class="text-white"><?= esc($email) ?></strong>
    </p>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success mb-3 small">
            <i class="fas fa-check-circle me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-3 small">
            <i class="fas fa-exclamation-triangle me-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($devOtpCode)): ?>
        <div class="alert alert-warning text-center mb-4">
            <div class="small fw-semibold mb-1"><i class="fas fa-flask me-1"></i> Preview Local (Modo Desenvolvimento)</div>
            <div class="fs-3 fw-bold" style="letter-spacing: 0.35em;"><?= esc($devOtpCode) ?></div>
        </div>
    <?php endif; ?>

    <form action="/business/verify-otp" method="post">
        <?= csrf_field() ?>

        <div class="mb-4">
            <label for="code" class="form-label">Código de Validação</label>
            <input type="text" name="code" id="code" class="form-control text-center fs-3 fw-bold"
                   maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"
                   placeholder="000000" required style="letter-spacing: 0.4em;"
                   value="<?= !empty($devOtpCode) ? esc($devOtpCode) : '' ?>">
            <div class="form-text text-secondary small text-center mt-2">O código expira em 15 minutos.</div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
            <i class="fas fa-shield-check me-2"></i> Validar e Continuar
        </button>

        <div class="text-center">
            <a href="/business/register" class="auth-link small"><i class="fas fa-rotate-left me-1"></i> Usar outro e-mail / Reenviar código</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
