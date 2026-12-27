<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Central de Notificações (E-mail & Evolution API)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $emailEnabled = $settings ? ((int) $settings->email_enabled === 1) : true;
    $waEnabled = $settings ? ((int) $settings->whatsapp_enabled === 1) : false;
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1">Central de Notificações</h3>
        <p class="text-muted small mb-0">E-mail ativo como canal padrão. Conector Evolution API (WhatsApp) pronto para ativar quando desejar.</p>
    </div>
    <div class="d-flex gap-2">
        <span class="badge bg-<?= $emailEnabled ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= $emailEnabled ? 'success' : 'secondary' ?> border px-3 py-2">
            <i class="fas fa-envelope me-1"></i> E-mail: <?= $emailEnabled ? 'Ativo' : 'Pausado' ?>
        </span>
        <span class="badge bg-<?= $waEnabled ? 'success' : 'warning' ?> bg-opacity-10 text-<?= $waEnabled ? 'success' : 'warning' ?> border px-3 py-2">
            <i class="fab fa-whatsapp me-1"></i> Evolution API: <?= $waEnabled ? 'Ativa' : 'Aguardando Config' ?>
        </span>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Channel Settings -->
    <div class="col-lg-5">
        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-gears text-primary me-2"></i> Canais de Disparo</h5>
            <form action="/business/whatsapp" method="post">
                <?= csrf_field() ?>

                <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="email_enabled" value="1" id="email_enabled" <?= $emailEnabled ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-dark" for="email_enabled"><i class="fas fa-envelope text-primary me-1"></i> Notificações por E-mail (Ativo)</label>
                    </div>
                    <div class="small text-muted mt-1">Dispara avisos de agendamento, check-in, pet pronto, fechamento de fatura e link de pagamento no e-mail do tutor.</div>
                </div>

                <div class="p-3 rounded-3 mb-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1" id="whatsapp_enabled" <?= $waEnabled ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold text-dark" for="whatsapp_enabled"><i class="fab fa-whatsapp text-success me-1"></i> WhatsApp via Evolution API (Opcional)</label>
                    </div>
                    <p class="small text-muted mb-3">Quando sua instância Evolution API estiver no ar, preencha os campos abaixo e habilite o switch acima:</p>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">URL do Servidor Evolution</label>
                        <input type="url" name="evolution_url" class="form-control form-control-glass py-2" placeholder="https://sua-evolution.dominio.com.br" value="<?= esc($settings->evolution_url ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nome da Instância</label>
                        <input type="text" name="evolution_instance" class="form-control form-control-glass py-2" placeholder="ex: petshop-centro" value="<?= esc($settings->evolution_instance ?? '') ?>">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">API Key Evolution</label>
                        <input type="password" name="evolution_api_key" class="form-control form-control-glass py-2" placeholder="<?= $hasEvoKey ? 'Salva: ' . esc($maskedEvoKey) : 'Cole sua apikey aqui' ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-premium w-100 py-2">Salvar Configurações</button>
            </form>
        </div>
    </div>

    <!-- Real DB Notification History -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-clock-rotate-left text-primary me-2"></i> Histórico Persistido de Disparos</h5>
            <div class="d-flex flex-column gap-3" style="max-height: 540px; overflow-y: auto;">
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                        <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <span class="fw-bold text-dark small">
                                    <i class="<?= $log->channel === 'whatsapp' ? 'fab fa-whatsapp text-success' : 'fas fa-envelope text-primary' ?> me-1"></i>
                                    <?= esc($log->tutor_name ?: 'Tutor') ?> — <?= esc($log->recipient) ?>
                                </span>
                                <span class="small text-muted"><?= date('d/m/Y H:i', strtotime($log->created_at)) ?></span>
                            </div>
                            <?php if (!empty($log->subject)): ?>
                                <div class="small fw-semibold text-dark mb-1"><?= esc($log->subject) ?></div>
                            <?php endif; ?>
                            <div class="p-2 rounded-2 small bg-white border text-dark" style="white-space: pre-wrap;"><?= esc($log->message) ?></div>
                            <div class="mt-2 d-flex justify-content-between align-items-center">
                                <span class="small text-muted"><?= esc($log->error_message ?: '') ?></span>
                                <span class="badge bg-<?= $log->status === 'sent' ? 'success' : ($log->status === 'failed' ? 'danger' : 'info') ?> bg-opacity-10 text-<?= $log->status === 'sent' ? 'success' : ($log->status === 'failed' ? 'danger' : 'info') ?> border">
                                    <?= $log->status === 'sent' ? 'Enviado' : ($log->status === 'failed' ? 'Falha' : 'Registrado (Local)') ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-envelope-open fa-2x mb-2 opacity-50"></i>
                        <p class="mb-0">Nenhuma notificação disparada ainda. Agendamentos, check-ins e faturas aparecerão aqui automaticamente.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
