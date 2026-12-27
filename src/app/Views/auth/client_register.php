<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Cadastro de Tutor<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo" style="background: none; -webkit-text-fill-color: initial;">
        <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 44px; width: auto;">
    </div>
    <div class="auth-subtitle">Crie seu perfil de Tutor</div>
</div>

<div class="auth-card">
    <h4 class="text-center mb-3">Cadastro de Tutor</h4>

    <?php if (!empty($store)): ?>
        <div class="p-3 rounded-3 mb-3 text-center" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15);">
            <div class="small text-secondary">Você será vinculado automaticamente a:</div>
            <div class="fw-bold text-white"><?= esc($store->company_name) ?></div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="/meu-pet/register" method="post">
        <?= csrf_field() ?>
        <?php if (!empty($store)): ?>
            <input type="hidden" name="store_slug" value="<?= esc($store->slug) ?>">
        <?php endif; ?>
        
        <div class="mb-3">
            <label for="name" class="form-label">Nome Completo</label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Erick Silva" required value="<?= old('name') ?>">
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Seu E-mail</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="erick@exemplo.com" required value="<?= old('email') ?>">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Senha</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Mínimo 6 caracteres" required style="letter-spacing: normal;">
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">WhatsApp / Telefone</label>
            <input type="text" name="phone" id="phone" class="form-control" placeholder="(11) 99999-9999" required value="<?= old('phone') ?>">
        </div>

        <div class="mb-4">
            <label for="cpf" class="form-label">CPF</label>
            <input type="text" name="cpf" id="cpf" class="form-control" placeholder="000.000.000-00" required value="<?= old('cpf') ?>">
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">
            <i class="fas fa-user-plus me-2"></i> Concluir Cadastro
        </button>

        <div class="text-center mb-2">
            <span class="small text-secondary">Já tem cadastro?</span>
            <a href="/meu-pet/login<?= !empty($store) ? '?store=' . urlencode($store->slug) : '' ?>" class="auth-link small ms-1">Fazer login</a>
        </div>

        <div class="text-center">
            <a href="/" class="auth-link small"><i class="fas fa-arrow-left me-1"></i> Voltar ao início</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
