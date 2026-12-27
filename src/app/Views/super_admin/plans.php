<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Planos e Limites<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark font-weight-bold mb-0">Planos de Assinatura (SaaS)</h3>
    <a href="/super-admin/plans/new" class="btn btn-premium btn-sm">
        <i class="fas fa-plus me-1"></i> Criar Novo Plano
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($plans as $plan): ?>
        <div class="col-md-4">
            <div class="dashboard-card text-center d-flex flex-column h-100">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary mx-auto mb-3" style="background: rgba(79, 70, 229, 0.1) !important;">
                    <i class="fas fa-gem"></i>
                </div>
                <h4 class="text-dark fw-bold mb-2"><?= esc($plan->name) ?></h4>
                <div class="fs-2 text-dark fw-bold mb-3">
                    R$ <?= number_format((float) $plan->price, 2, ',', '.') ?>
                    <span class="fs-6 text-muted d-block mt-1">por mês</span>
                </div>
                
                <ul class="list-unstyled text-muted text-start my-4 flex-grow-1" style="line-height: 2;">
                    <li><i class="fas fa-check text-success me-2"></i> <strong>Pets Permitidos:</strong> <?= (int) $plan->limit_pets === 0 ? 'Ilimitados' : (int) $plan->limit_pets ?></li>
                    <li><i class="fas fa-check text-success me-2"></i> <strong>Funcionários/Dono:</strong> <?= (int) $plan->limit_users === 0 ? 'Ilimitados' : (int) $plan->limit_users ?></li>
                    <li><i class="fas fa-check text-success me-2"></i> Módulo Whitelabel</li>
                    <li><i class="fas fa-check text-success me-2"></i> Notificações WhatsApp</li>
                </ul>

                <div class="d-flex gap-2 justify-content-center mt-3 pt-3 border-top" style="border-color: var(--border-color);">
                    <a href="/super-admin/plans/edit/<?= (int) $plan->id ?>" class="btn btn-outline-dark btn-sm px-3" style="border-radius: 10px;">
                        <i class="fas fa-edit me-1"></i> Editar
                    </a>
                    <form action="/super-admin/plans/delete/<?= (int) $plan->id ?>" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente remover este plano?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm px-3" style="border-radius: 10px;">
                            <i class="fas fa-trash me-1"></i> Excluir
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
