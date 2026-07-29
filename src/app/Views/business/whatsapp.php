<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Simulador de Notificações WhatsApp<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="text-dark fw-bold mb-0">Integração WhatsApp Whitelabel</h3>
    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-2">
        <i class="fab fa-whatsapp me-1"></i> API Evolution: Ativa
    </span>
</div>

<div class="row g-4">
    <!-- Configuration -->
    <div class="col-lg-5">
        <div class="dashboard-card mb-4">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-gears text-primary me-2"></i> Configurações da API</h5>
            <p class="text-muted small">O Maszkot permite notificar os tutores de forma 100% automatizada sobre a rotina de seus pets direto no WhatsApp.</p>
            
            <div class="mb-3">
                <label class="form-label text-dark fw-semibold">Status da Instância</label>
                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between" style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.2);">
                    <div class="text-dark fw-bold"><i class="fab fa-whatsapp text-success me-2"></i> Petshop Centro Conectado</div>
                    <span class="badge bg-success">Conectado</span>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label text-dark fw-semibold">Eventos com Disparo Automático</label>
                <ul class="list-unstyled text-muted small" style="line-height: 2;">
                    <li><i class="fas fa-check-circle text-success me-2"></i> Check-in na Creche/Hotel</li>
                    <li><i class="fas fa-check-circle text-success me-2"></i> Check-out com resumo de estadia</li>
                    <li><i class="fas fa-check-circle text-success me-2"></i> Lembrete de Vacina vencendo (7 dias)</li>
                    <li><i class="fas fa-check-circle text-success me-2"></i> Envio automático de Fatura PDF fechada</li>
                </ul>
            </div>
        </div>

        <div class="dashboard-card">
            <h5 class="text-dark fw-bold mb-3"><i class="fas fa-circle-info text-info me-2"></i> Por que Whitelabel?</h5>
            <p class="text-muted small mb-0">Esta tecnologia substitui e-mails tradicionais que caem no SPAM por mensagens instantâneas com 98% de taxa de abertura, gerando alta transparência e credibilidade para o seu negócio.</p>
        </div>
    </div>

    <!-- Live simulation log -->
    <div class="col-lg-7">
        <div class="dashboard-card h-100">
            <h5 class="text-dark fw-bold mb-4"><i class="fas fa-comment-dots text-success me-2"></i> Log de Disparos em Tempo Real (Simulação de Envio)</h5>
            
            <div class="d-flex flex-column gap-3 overflow-y-auto pr-2" style="max-height: 480px;">
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                        <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid var(--border-color);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark small">Tutor: <?= $log['tutor_name'] ?> (<?= $log['phone'] ?>)</span>
                                <span class="text-muted" style="font-size: 0.75rem;"><i class="far fa-clock me-1"></i> <?= $log['sent_at'] ?></span>
                            </div>
                            <!-- Styled green WhatsApp-like balloon -->
                            <div class="p-3 rounded-3 position-relative small" style="background: #d9fdd3; border: 1px solid #b7f0b1; color: #111b21; font-family: sans-serif; white-space: pre-wrap;">
                                <?= $log['message'] ?>
                            </div>
                            <div class="mt-2 text-end">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.7rem;"><i class="fas fa-check-double me-1"></i> Entregue via API</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fab fa-whatsapp fa-2x mb-3 text-muted"></i>
                        <h5>Nenhuma mensagem disparada hoje.</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
