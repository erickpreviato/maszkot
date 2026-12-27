<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Tutor<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Tutor: <?= esc($client->name) ?></h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/clients/edit/<?= (int) $client->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label">Nome Completo</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Erick Silva" value="<?= esc($client->name) ?>">
                </div>
                <div class="mb-3">
                    <label for="cpf" class="form-label">CPF</label>
                    <input type="text" name="cpf" id="cpf" class="form-control form-control-glass" required placeholder="000.000.000-00" value="<?= esc($client->cpf) ?>">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" id="email" class="form-control form-control-glass" required placeholder="tutor@exemplo.com" value="<?= esc($client->email) ?>">
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label">WhatsApp (Telefone)</label>
                    <input type="text" name="phone" id="phone" class="form-control form-control-glass" required placeholder="11987654321" value="<?= esc($client->phone) ?>">
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Nova Senha (deixe vazio para manter a atual)</label>
                    <input type="password" name="password" id="password" class="form-control form-control-glass" placeholder="••••••">
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/clients" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
