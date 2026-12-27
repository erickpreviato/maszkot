<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Configurações Asaas (Cobrança SaaS)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="text-dark fw-bold mb-1"><i class="fas fa-building-columns text-primary me-2"></i> Integração Asaas — Cobrança de Estabelecimentos</h4>
                    <p class="text-muted small mb-0">Configure a conta Asaas da plataforma Maszkot para emitir mensalidades e receber baixas automáticas via webhook.</p>
                </div>
                <span class="badge bg-<?= $hasAsaasKey ? 'success' : 'warning' ?> bg-opacity-10 text-<?= $hasAsaasKey ? 'success' : 'warning' ?> border px-3 py-2">
                    <?= $hasAsaasKey ? 'API Key Configurada' : 'Sem API Key (Modo Local)' ?>
                </span>
            </div>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <form action="/super-admin/settings" method="post">
                <?= csrf_field() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="asaas_environment" class="form-label fw-semibold">Ambiente Asaas</label>
                        <select name="asaas_environment" id="asaas_environment" class="form-control form-control-glass">
                            <option value="sandbox" <?= $asaasEnv === 'sandbox' ? 'selected' : '' ?>>Sandbox (Homologação)</option>
                            <option value="production" <?= $asaasEnv === 'production' ? 'selected' : '' ?>>Produção</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label for="asaas_api_key" class="form-label fw-semibold">API Key do Asaas (Criptografada AES-256)</label>
                        <input type="password" name="asaas_api_key" id="asaas_api_key" class="form-control form-control-glass"
                               placeholder="<?= $hasAsaasKey ? 'Salva: ' . esc($asaasKeyMasked) . ' (deixe vazio p/ manter)' : '$aact_...' ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="asaas_webhook_token" class="form-label fw-semibold">Token de Segurança do Webhook (<code>asaas-access-token</code>)</label>
                    <input type="text" name="asaas_webhook_token" id="asaas_webhook_token" class="form-control form-control-glass" value="<?= esc($asaasWebhookToken) ?>">
                    <div class="form-text">Cadastre este token e a URL abaixo no painel do Asaas → Integrações → Webhooks:</div>
                    <div class="p-2 mt-2 rounded-2 bg-light border small">
                        <strong>URL do Webhook:</strong> <code><?= esc($webhookUrl) ?></code>
                    </div>
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-premium px-4">
                        <i class="fas fa-save me-1"></i> Salvar Configurações Asaas
                    </button>
                </div>
            </form>
        </div>

        <!-- Super Admin System Alerts Card (Review Moderation + Critical 500 Errors) -->
        <div class="dashboard-card mt-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h4 class="text-dark fw-bold mb-1"><i class="fas fa-bell-exclamation text-danger me-2"></i> Alertas Críticos & Moderação (Super Admin)</h4>
                    <p class="text-muted small mb-0">Receba e-mails imediatos quando uma avaliação cair na moderação ou quando ocorrer qualquer Erro 500 crítico no sistema.</p>
                </div>
                <form action="/super-admin/settings/test-alert" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fas fa-paper-plane me-1"></i> Enviar Alerta de Teste
                    </button>
                </form>
            </div>

            <form action="/super-admin/settings" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="alert_email">

                <div class="mb-3">
                    <label class="form-label fw-semibold">E-mail(s) de Alerta no Banco de Dados (separe múltiplos por vírgula)</label>
                    <input type="text" name="superadmin_alert_email" class="form-control form-control-glass"
                           placeholder="ti@maszkot.com.br, erick@maszkot.com.br" value="<?= esc($alertEmailDb) ?>">
                    <div class="form-text">
                        Fallback de emergência no <code>.env</code> (<code>MASZKOT_ALERT_EMAIL</code>): <code><?= esc($alertEmailEnv ?: 'não definido') ?></code> (usado automaticamente caso o banco fique fora do ar).
                        <br>Destinatários ativos agora: <strong><?= esc(implode(', ', $resolvedAlerts) ?: 'Nenhum') ?></strong>
                    </div>
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-premium px-4">
                        <i class="fas fa-save me-1"></i> Salvar E-mail de Alertas
                    </button>
                </div>
            </form>
        </div>

        <!-- Optional AI Review Moderation Card -->
        <div class="dashboard-card mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="text-dark fw-bold mb-1"><i class="fas fa-robot text-primary me-2"></i> Moderação de Avaliações por IA (Opcional)</h4>
                    <p class="text-muted small mb-0">O filtro local anti-palavrão/spam/LGPD já está sempre ativo. Opcionalmente, conecte OpenAI Moderation (gratuita) ou Gemini Flash para análise semântica.</p>
                </div>
                <span class="badge bg-<?= ($aiProvider !== 'none' && $hasAiKey) ? 'success' : 'secondary' ?> bg-opacity-10 text-<?= ($aiProvider !== 'none' && $hasAiKey) ? 'success' : 'secondary' ?> border px-3 py-2">
                    <?= ($aiProvider !== 'none' && $hasAiKey) ? strtoupper(esc($aiProvider)) . ' Ativa' : 'Somente Filtro Local' ?>
                </span>
            </div>

            <form action="/super-admin/settings" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="ai_moderation">

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Provedor de IA</label>
                        <select name="ai_moderation_provider" class="form-control form-control-glass">
                            <option value="none" <?= $aiProvider === 'none' ? 'selected' : '' ?>>Desativado (Filtro Local)</option>
                            <option value="openai" <?= $aiProvider === 'openai' ? 'selected' : '' ?>>OpenAI Moderation API (Gratuita)</option>
                            <option value="gemini" <?= $aiProvider === 'gemini' ? 'selected' : '' ?>>Google Gemini 2.0 Flash</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">API Key da IA (Criptografada AES-256)</label>
                        <input type="password" name="ai_moderation_api_key" class="form-control form-control-glass"
                               placeholder="<?= $hasAiKey ? 'Salva: ' . esc($aiKeyMasked) . ' (deixe vazio p/ manter)' : 'Cole sua API Key aqui...' ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-end border-top pt-3">
                    <button type="submit" class="btn btn-premium px-4">
                        <i class="fas fa-save me-1"></i> Salvar Moderação IA
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
