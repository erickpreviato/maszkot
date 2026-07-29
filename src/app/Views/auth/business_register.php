<?= $this->extend('layouts/auth') ?>

<?= $this->section('title') ?>Credenciar Estabelecimento<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="text-center mb-4">
    <div class="auth-logo">
        <i class="fas fa-rocket"></i> Maszkot
    </div>
    <div class="auth-subtitle">Crie sua conta comercial</div>
</div>

<div class="auth-card" style="max-width: 550px; margin: 0 auto;">
    <h4 class="text-center mb-4">Credenciamento de Estabelecimento</h4>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="/business/register" method="post">
        <?= csrf_field() ?>

        <h5 class="mb-3 border-bottom pb-2" style="border-color: var(--glass-border); color: #a78bfa;">1. Informações do Estabelecimento</h5>
        
        <div class="mb-3">
            <label for="company_name" class="form-label">Nome da Empresa / Petshop</label>
            <input type="text" name="company_name" id="company_name" class="form-control" placeholder="Petshop do Erick" required value="<?= old('company_name') ?>">
        </div>

        <div class="mb-3">
            <label for="cnpj_cpf" class="form-label">CNPJ ou CPF comercial</label>
            <input type="text" name="cnpj_cpf" id="cnpj_cpf" class="form-control" placeholder="00.000.000/0001-00" required value="<?= old('cnpj_cpf') ?>">
        </div>

        <h5 class="mb-3 mt-4 border-bottom pb-2" style="border-color: var(--glass-border); color: #a78bfa;">2. Dados do Administrador</h5>

        <div class="mb-3">
            <label for="name" class="form-label">Seu Nome Completo</label>
            <input type="text" name="name" id="name" class="form-control" placeholder="Erick Silva" required value="<?= old('name') ?>">
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">E-mail de Acesso</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="erick@exemplo.com" required value="<?= old('email') ?>">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Senha</label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 caracteres" required>
        </div>

        <h5 class="mb-3 mt-4 border-bottom pb-2" style="border-color: var(--glass-border); color: #a78bfa;">3. Selecione o Plano</h5>
        
        <div class="mb-4">
            <label for="plan_id" class="form-label">Plano de Assinatura</label>
            <select name="plan_id" id="plan_id" class="form-control" required style="background: rgba(15, 23, 42, 0.9);">
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan->id ?>" <?= old('plan_id') == $plan->id ? 'selected' : '' ?>>
                        <?= $plan->name ?> — R$ <?= number_format($plan->price, 2, ',', '.') ?>/mês (Até <?= $plan->limit_pets == 0 ? 'Pets Ilimitados' : $plan->limit_pets . ' Pets' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary w-100 mb-3">
            <i class="fas fa-check-circle me-2"></i> Confirmar Cadastro
        </button>

        <div class="text-center mb-2">
            <span class="small text-secondary">Já tem uma conta?</span>
            <a href="/business/login" class="auth-link small ms-1">Fazer login</a>
        </div>

        <div class="text-center">
            <a href="/" class="auth-link small"><i class="fas fa-arrow-left me-1"></i> Voltar ao início</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
