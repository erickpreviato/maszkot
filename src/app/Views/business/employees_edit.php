<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Editar Colaborador<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="dashboard-card">
            <h4 class="text-dark fw-bold mb-4"><i class="fas fa-edit text-primary me-2"></i> Editar Colaborador: <?= esc($employee->name) ?></h4>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger mb-3"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="/business/employees/edit/<?= (int) $employee->id ?>" method="post">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="name" class="form-label">Nome Completo</label>
                    <input type="text" name="name" id="name" class="form-control form-control-glass" required placeholder="Ana Tosadora" value="<?= esc($employee->name) ?>">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail de Login</label>
                    <input type="email" name="email" id="email" class="form-control form-control-glass" required placeholder="ana@petshop.com" value="<?= esc($employee->email) ?>">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Nova Senha (deixe vazio para manter a atual)</label>
                    <input type="password" name="password" id="password" class="form-control form-control-glass" placeholder="••••••">
                </div>
                <div class="mb-3">
                    <label for="employee_role" class="form-label">Cargo / Função na Equipe</label>
                    <select name="employee_role" id="employee_role" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="">Selecione...</option>
                        <optgroup label="Cargos Padrão">
                            <option value="receptionist" <?= $employee->employee_role === 'receptionist' ? 'selected' : '' ?>>Recepcionista</option>
                            <option value="groomer" <?= $employee->employee_role === 'groomer' ? 'selected' : '' ?>>Banhador / Tosador (Groomer)</option>
                            <option value="veterinarian" <?= $employee->employee_role === 'veterinarian' ? 'selected' : '' ?>>Veterinário</option>
                            <option value="trainer" <?= $employee->employee_role === 'trainer' ? 'selected' : '' ?>>Adestrador / Monitor</option>
                        </optgroup>
                        <?php if (count($customRoles) > 0): ?>
                            <optgroup label="Cargos Customizados">
                                <?php foreach ($customRoles as $cr): ?>
                                    <option value="<?= esc($cr->name) ?>" <?= $employee->employee_role === $cr->name ? 'selected' : '' ?>><?= esc($cr->name) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="commission_pct" class="form-label">Comissão Padrão (%)</label>
                    <input type="number" step="0.5" min="0" max="100" name="commission_pct" id="commission_pct" class="form-control form-control-glass" value="<?= esc($employee->commission_pct ?? 0) ?>">
                </div>
                <div class="mb-4">
                    <label for="status" class="form-label">Status da Conta</label>
                    <select name="status" id="status" class="form-control form-control-glass" required style="background: #fff;">
                        <option value="active" <?= $employee->status === 'active' ? 'selected' : '' ?>>Ativo</option>
                        <option value="inactive" <?= $employee->status === 'inactive' ? 'selected' : '' ?>>Inativo / Bloqueado</option>
                    </select>
                </div>

                <div class="d-flex gap-2 justify-content-end border-top pt-3" style="border-color: var(--border-color);">
                    <a href="/business/employees" class="btn btn-outline-secondary px-4" style="border-radius: 10px;">Cancelar</a>
                    <button type="submit" class="btn btn-premium px-4">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
