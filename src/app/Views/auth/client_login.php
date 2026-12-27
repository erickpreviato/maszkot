<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Login Tutor (Cliente)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo" style="background: none; -webkit-text-fill-color: initial;">
        <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 44px; width: auto;">
    </div>
    <div class="auth-subtitle">Portal do Tutor</div>
</div>

<div class="auth-card">
    <h4 class="text-center mb-3">Acesse a Área do seu Pet</h4>

    <?php if (!empty($store)): ?>
        <div class="p-3 rounded-3 mb-3 text-center" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15);">
            <div class="small text-secondary">Vinculando sua conta com:</div>
            <div class="fw-bold text-white"><?= esc($store->company_name) ?></div>
        </div>
    <?php endif; ?>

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

    <form action="/meu-pet/login" method="post">
        <?= csrf_field() ?>
        <?php if (!empty($store)): ?>
            <input type="hidden" name="store_slug" value="<?= esc($store->slug) ?>">
        <?php endif; ?>
        <?php if (!empty($redirect)): ?>
            <input type="hidden" name="redirect" value="<?= esc($redirect) ?>">
        <?php endif; ?>
        <div class="mb-3">
            <label for="email" class="form-label">Seu E-mail</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="tutor@exemplo.com" required value="tutor@exemplo.com">
            <div class="form-text text-secondary" style="font-size: 0.75rem;">Para testes, use: tutor@exemplo.com</div>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Senha</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="••••••" required value="123456">
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i> Acessar Portal
        </button>

        <div class="text-center mb-2">
            <span class="small text-secondary">Ainda não tem cadastro?</span>
            <a href="/meu-pet/register<?= !empty($store) ? '?store=' . urlencode($store->slug) : '' ?>" class="auth-link small ms-1">Cadastre-se como Tutor</a>
        </div>

        <div class="text-center">
            <a href="/" class="auth-link small"><i class="fas fa-arrow-left me-1"></i> Voltar ao início</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
