<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Comece Grátis por 14 Dias<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo" style="background: none; -webkit-text-fill-color: initial;">
        <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 44px; width: auto;">
    </div>
    <div class="auth-subtitle">Teste grátis por 14 dias — sem cartão de crédito</div>
</div>

<div class="auth-card" style="max-width: 480px; margin: 0 auto;">
    <div class="text-center mb-4">
        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-2 rounded-pill mb-2">
            <i class="fas fa-gift me-1"></i> 14 dias gratuitos com acesso completo
        </span>
        <h4 class="mb-1">Crie sua conta em 30 segundos</h4>
        <p class="small text-secondary mb-0">Informe seu nome e e-mail. Enviaremos um código de validação para seu primeiro acesso.</p>
    </div>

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

    <form action="/business/register" method="post">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label for="name" class="form-label">Seu Nome Completo</label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Ex: Erick Silva" required value="<?= esc(old('name')) ?>">
        </div>

        <div class="mb-4">
            <label for="email" class="form-label">Seu Melhor E-mail</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="voce@seupetshop.com.br" required value="<?= esc(old('email')) ?>">
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
            <i class="fas fa-paper-plane me-2"></i> Receber Código de Acesso
        </button>

        <div class="text-center mb-2">
            <span class="small text-secondary">Já possui conta?</span>
            <a href="/business/login" class="auth-link small ms-1">Fazer login</a>
        </div>

        <div class="text-center">
            <a href="/" class="auth-link small"><i class="fas fa-arrow-left me-1"></i> Voltar ao início</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
