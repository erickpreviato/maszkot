<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Minha Conta & Privacidade (LGPD)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 justify-content-center">
    <div class="col-lg-7">
        <div class="dashboard-card mb-4">
            <h4 class="text-dark fw-bold mb-1"><i class="fas fa-user-gear text-primary me-2"></i> Meus Dados & Senha</h4>
            <p class="text-muted small mb-4">Configurações globais da sua conta de Tutor (válidas em todos os estabelecimentos).</p>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show mb-3"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3"><?= esc(session()->getFlashdata('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <form action="/meu-pet/account" method="post">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Nome Completo</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required value="<?= esc($client->name) ?>">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-semibold">WhatsApp / Telefone</label>
                        <input type="text" name="phone" id="phone" class="form-control form-control-glass" required value="<?= esc($client->phone) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="cpf" class="form-label fw-semibold">CPF</label>
                        <input type="text" name="cpf" id="cpf" class="form-control form-control-glass" required value="<?= esc($client->cpf) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">E-mail de Acesso</label>
                    <input type="email" class="form-control form-control-glass bg-light" value="<?= esc($client->email) ?>" disabled>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold text-dark mb-3">Alterar Senha (opcional)</h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="current_password" class="form-label small fw-semibold">Senha Atual</label>
                        <input type="password" name="current_password" id="current_password" class="form-control form-control-glass" placeholder="Necessária apenas para trocar a senha">
                    </div>
                    <div class="col-md-6">
                        <label for="new_password" class="form-label small fw-semibold">Nova Senha (mín. 6 caracteres)</label>
                        <input type="password" name="new_password" id="new_password" class="form-control form-control-glass" minlength="6" placeholder="Deixe vazio para manter">
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>

        <!-- LGPD Account Deletion -->
        <div class="dashboard-card border-danger" style="border-color: rgba(239, 68, 68, 0.35);">
            <h5 class="text-danger fw-bold mb-2"><i class="fas fa-triangle-exclamation me-2"></i> Zona de Privacidade (LGPD)</h5>
            <p class="text-muted small mb-3">Você tem o direito de encerrar e anonimizar sua conta a qualquer momento. Esta ação revoga tokens de acesso do app e não pode ser desfeita.</p>
            <form action="/meu-pet/account/delete" method="post" onsubmit="return confirm('Tem certeza absoluta que deseja excluir e anonimizar sua conta permanentemente?')">
                <?= csrf_field() ?>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <input type="password" name="confirm_password" class="form-control form-control-glass" style="max-width: 280px;" required placeholder="Digite sua senha para confirmar">
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="fas fa-user-slash me-1"></i> Excluir Minha Conta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
