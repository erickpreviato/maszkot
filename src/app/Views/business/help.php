<?= $this->extend('layouts/business') ?>

<?= $this->section('title') ?>Manual Completo & Central de Ajuda<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $pct = $totalSteps > 0 ? (int) round(($doneCount / $totalSteps) * 100) : 0;
    $sections = [
        [
            'id'       => 'primeiros-passos',
            'icon'     => 'fa-rocket',
            'color'    => 'primary',
            'title'    => '1. Primeiros Passos, Marca & Atendimento (Local ou A Domicílio)',
            'keywords' => 'marca logo cores pagina publica vitrine mapa latitude longitude gps localizacao autonomo pet sitter dog walker adestrador domicilio raio',
            'url'      => '/business/branding',
            'tour'     => '/business/branding?tour=1',
            'items'    => [
                'Acesse o menu do seu nome (canto superior direito) → <strong>Marca & Página Pública</strong> para definir seu link personalizado <code>/seu-nome</code>, logo e cores.',
                'Você pode atuar como <strong>Estabelecimento Físico</strong> ou <strong>Profissional Autônomo (CPF/MEI)</strong> — como Pet Sitter, Dog Walker, Adestrador, Groomer ou Veterinário a domicílio.',
                'Se atende a domicílio, ative a opção <strong>Ocultar endereço exato</strong> e informe seu <strong>Raio de Atendimento (em km)</strong>: no Mapa Maszkot aparecerá apenas a sua região/círculo de cobertura, protegendo sua privacidade!',
            ],
        ],
        [
            'id'       => 'agenda-hotel',
            'icon'     => 'fa-calendar-days',
            'color'    => 'info',
            'title'    => '2. Agenda, Vagas de Hotel/Creche & Auto-agendamento Online',
            'keywords' => 'agenda horario agendamento online autoagendamento tutor hotel creche vagas capacidade status pronto',
            'url'      => '/business/appointments',
            'tour'     => '/business/appointments?tour=1',
            'items'    => [
                'Cadastre agendamentos internos em <strong>Agenda & Reservas</strong> ou compartilhe seu link <code>/' . esc($bizSlug ?: 'sua-loja') . '/agendar</code> para tutores agendarem sozinhos 24h por dia.',
                'Configure a <strong>capacidade máxima de vagas de Hotel/Creche</strong> direto no topo da agenda — o sistema bloqueia reservas extras automaticamente.',
                'Avance o status com 1 clique: <em>Agendado → Em Atendimento → Pronto p/ Retirada → Concluído</em>. Ao marcar <strong>Pronto</strong>, o tutor recebe aviso por e-mail; ao marcar <strong>Concluído</strong>, recebe convite para avaliar o atendimento.',
            ],
        ],
        [
            'id'       => 'checkin-pacotes',
            'icon'     => 'fa-box-open',
            'color'    => 'success',
            'title'    => '3. Check-In / Out & Pacotes de Sessões',
            'keywords' => 'checkin checkout entrada saida hotel creche pacote mensal sessao saldo baixa banho',
            'url'      => '/business/packages',
            'tour'     => '/business/packages?tour=1',
            'items'    => [
                'Use <strong>Check-In / Out</strong> para registrar a entrada e saída real do pet no estabelecimento (aparece ao vivo no Passaporte do Tutor).',
                'Em <strong>Pacotes & Sessões</strong>, venda pacotes fechados (ex.: 4 banhos mensais ou 8 diárias de creche). A venda entra automaticamente no Caixa e você dá baixa em cada uso com 1 clique (<code>-1</code>).',
            ],
        ],
        [
            'id'       => 'pdv-estoque',
            'icon'     => 'fa-cart-shopping',
            'color'    => 'warning',
            'title'    => '4. Venda Rápida (Balcão) & Controle de Estoque',
            'keywords' => 'venda rapida balcao pdv produto racao petisco medicamento estoque minimo codigo entrada saida',
            'url'      => '/business/pos',
            'tour'     => '/business/pos?tour=1',
            'items'    => [
                'Cadastre seus produtos físicos em <strong>Produtos & Estoque</strong> informando preço de venda, custo e estoque mínimo (itens abaixo do mínimo ganham destaque em vermelho).',
                'Use a <strong>Venda Rápida (Balcão)</strong> para vender produtos e serviços em segundos — tanto para clientes cadastrados quanto <em>Venda Avulsa</em>.',
                'Ao finalizar a venda, o sistema <strong>baixa o estoque automaticamente</strong>, grava auditoria em Movimentações de Estoque e lança o valor no Caixa.',
            ],
        ],
        [
            'id'       => 'comandas-gateways',
            'icon'     => 'fa-qrcode',
            'color'    => 'success',
            'title'    => '5. Comandas, Faturas & Gateways de Pagamento (Pix / Cartão)',
            'keywords' => 'comanda fatura cobranca pix gratis infinitepay asaas mercado pago stripe gateway pagamento link cartao',
            'url'      => '/business/payments',
            'tour'     => '/business/payments?tour=1',
            'items'    => [
                'No menu superior direito → <strong>Gateways de Pagamento</strong>, ative a forma que preferir: <strong>InfinitePay (Pix Grátis)</strong>, <strong>Asaas</strong>, <strong>Mercado Pago</strong>, <strong>Stripe</strong> ou <strong>Pix Manual</strong>. Suas chaves ficam criptografadas em AES-256.',
                'Em <strong>Comandas & Faturas</strong>, lance serviços na comanda aberta do cliente, feche a fatura e gere o link/Pix de pagamento com 1 clique. O tutor visualiza e paga direto no Portal do Tutor.',
                '100% do valor vai direto para a conta do seu estabelecimento no gateway escolhido.',
            ],
        ],
        [
            'id'       => 'caixa-comissoes',
            'icon'     => 'fa-cash-register',
            'color'    => 'dark',
            'title'    => '6. Caixa Real, Despesas & Comissões da Equipe',
            'keywords' => 'caixa financeiro despesa sangria entrada saida comissao funcionario tosador banhador relatorio',
            'url'      => '/business/cashier',
            'tour'     => '/business/cashier?tour=1',
            'items'    => [
                'Todas as vendas do PDV, pacotes vendidos e faturas pagas alimentam automaticamente o <strong>Caixa & Comissões</strong> separados por forma de pagamento (Pix, Crédito, Débito, Dinheiro).',
                'Você também pode lançar despesas/sangrias manuais (ex.: compra de shampoos, conta de energia) para acompanhar o saldo líquido real do período.',
                'Defina o percentual de comissão de cada colaborador em <strong>Equipe</strong> para o sistema calcular automaticamente o total a repassar.',
            ],
        ],
        [
            'id'       => 'lembretes-avaliacoes',
            'icon'     => 'fa-wand-magic-sparkles',
            'color'    => 'primary',
            'title'    => '7. Lembretes Automáticos de Retorno & Avaliações Verificadas',
            'keywords' => 'lembrete retorno recorrencia banho vacina vencendo email avaliacao review estrela abuso denuncia lgpd',
            'url'      => '/business/reminders',
            'tour'     => '/business/reminders?tour=1',
            'items'    => [
                'Configure a recorrência (semanal, quinzenal ou mensal) nos serviços em <strong>Serviços</strong>. O <strong>Motor de Lembretes de Retorno</strong> detecta quem está na hora de voltar (e vacinas vencendo em 15 dias) e envia convite com link de agendamento online.',
                'Em <strong>Avaliações</strong>, acompanhe sua nota média no Mapa Maszkot, responda publicamente aos tutores (os nomes públicos são mascarados por LGPD) e use <strong>Reportar Abuso</strong> caso receba spam ou ofensa.',
            ],
        ],
        [
            'id'       => 'equipe-unidades-emails',
            'icon'     => 'fa-user-shield',
            'color'    => 'secondary',
            'title'    => '8. Equipe, Permissões de Acesso, Filiais & E-mails Enviados',
            'keywords' => 'equipe funcionario cargo permissao acesso filial unidade multiempresa email enviado whatsapp',
            'url'      => '/business/emails',
            'tour'     => '/business/emails?tour=1',
            'items'    => [
                'No menu superior direito → <strong>Cargos & Permissões da Equipe</strong>, crie cargos personalizados (ex.: Gerente, Tosador Sênior) e escolha exatamente quais telas cada pessoa pode acessar.',
                'Precisa gerenciar mais de uma loja ou perfil? Acesse <strong>Minhas Unidades / Filiais</strong> para criar novas unidades sob o mesmo login e alternar em 1 clique.',
                'Em <strong>E-mails Enviados</strong>, acompanhe todas as mensagens disparadas com a sua logo e cores, visualize o conteúdo completo e reenvie se necessário.',
            ],
        ],
    ];
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-book-open text-primary me-2"></i> Manual Completo & Central de Ajuda</h3>
        <p class="text-muted small mb-0">Guia prático passo a passo de todos os módulos do Maszkot + controle dos tutoriais interativos.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/business/dashboard?tour=1" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fas fa-play-circle me-1"></i> Tour do Dashboard
        </a>
        <form action="/business/tour/reset" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                <i class="fas fa-rotate-left me-1"></i> Reativar Todos os Tutoriais
            </button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Activation Checklist Card -->
<div class="dashboard-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-1"><i class="fas fa-list-check text-success me-2"></i> Checklist de Configuração Inicial da Sua Loja</h5>
            <p class="text-muted small mb-0">Complete estas 6 etapas rápidas para aproveitar 100% do Maszkot no seu estabelecimento:</p>
        </div>
        <span class="badge bg-<?= $pct === 100 ? 'success' : 'primary' ?> rounded-pill px-3 py-2 fs-6">
            <?= (int) $doneCount ?> / <?= (int) $totalSteps ?> concluídas (<?= $pct ?>%)
        </span>
    </div>

    <div class="progress mb-4" style="height: 10px; border-radius: 999px;">
        <div class="progress-bar bg-<?= $pct === 100 ? 'success' : 'primary' ?>" style="width: <?= $pct ?>%;"></div>
    </div>

    <div class="row g-3">
        <?php foreach ($checklist as $step): ?>
            <div class="col-md-6">
                <div class="p-3 rounded-3 border h-100 d-flex align-items-start justify-content-between gap-3 <?= $step['done'] ? 'bg-success bg-opacity-10 border-success border-opacity-25' : 'bg-light' ?>">
                    <div class="d-flex align-items-start gap-2">
                        <i class="fas <?= $step['done'] ? 'fa-check-circle text-success' : 'fa-circle text-muted opacity-50' ?> mt-1"></i>
                        <div>
                            <div class="fw-bold text-dark small"><?= esc($step['title']) ?></div>
                            <div class="text-muted" style="font-size: 0.78rem;"><?= esc($step['desc']) ?></div>
                        </div>
                    </div>
                    <a href="<?= esc($step['url']) ?>" class="btn btn-sm <?= $step['done'] ? 'btn-outline-success' : 'btn-primary' ?> rounded-pill px-3 text-nowrap flex-shrink-0">
                        <?= esc($step['action']) ?>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Search + Quick Index + Detailed Guide -->
<div class="row g-4">
    <div class="col-lg-3">
        <div class="dashboard-card position-sticky" style="top: 90px;">
            <div class="mb-3">
                <label for="manualSearch" class="form-label fw-bold small mb-1"><i class="fas fa-search text-primary me-1"></i> Buscar no Manual</label>
                <input type="text" id="manualSearch" class="form-control form-control-glass form-control-sm" placeholder="Ex: Pix, estoque, vacina, mapa...">
            </div>
            <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.7rem; letter-spacing: 0.08em;">Índice Rápido</div>
            <div class="list-group list-group-flush small">
                <?php foreach ($sections as $sec): ?>
                    <a href="#<?= esc($sec['id']) ?>" class="list-group-item list-group-item-action px-0 py-2 border-0 text-dark">
                        <i class="fas <?= esc($sec['icon']) ?> text-<?= esc($sec['color']) ?> me-2" style="width: 16px;"></i>
                        <?= esc($sec['title']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 pt-3 border-top small text-muted">
                <i class="fas fa-circle-info text-primary me-1"></i>
                Status dos tutoriais automáticos:
                <strong><?= $allMuted ? 'Desativados' : 'Ativos (' . (int) $dismissedCount . ' vistos)' ?></strong>.
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="d-flex flex-column gap-4" id="manualSectionsList">
            <?php foreach ($sections as $sec): ?>
                <div class="dashboard-card manual-section-card" id="<?= esc($sec['id']) ?>" data-keywords="<?= esc(strtolower($sec['title'] . ' ' . $sec['keywords'] . ' ' . strip_tags(implode(' ', $sec['items'])))) ?>">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                        <h5 class="fw-bold text-dark mb-0">
                            <span class="badge bg-<?= esc($sec['color']) ?> bg-opacity-10 text-<?= esc($sec['color']) ?> p-2 rounded-3 me-2">
                                <i class="fas <?= esc($sec['icon']) ?>"></i>
                            </span>
                            <?= esc($sec['title']) ?>
                        </h5>
                        <div class="d-flex gap-2">
                            <a href="<?= esc($sec['tour']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                <i class="fas fa-wand-sparkles me-1"></i> Ver Tour
                            </a>
                            <a href="<?= esc($sec['url']) ?>" class="btn btn-dark btn-sm rounded-pill px-3">
                                Abrir <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                    <ul class="mb-0 d-flex flex-column gap-2 text-secondary small" style="line-height: 1.65;">
                        <?php foreach ($sec['items'] as $li): ?>
                            <li><?= $li ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
            <div id="manualNoResults" class="dashboard-card text-center text-muted py-5 d-none">
                <i class="fas fa-search fa-2x mb-2 opacity-50"></i>
                <div class="fw-semibold text-dark">Nenhum tópico encontrado para sua busca</div>
                <div class="small">Tente palavras como <em>Pix</em>, <em>estoque</em>, <em>agenda</em>, <em>comissão</em> ou <em>lembrete</em>.</div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('manualSearch').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll('.manual-section-card').forEach(card => {
        const match = !q || card.dataset.keywords.includes(q);
        card.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    document.getElementById('manualNoResults').classList.toggle('d-none', visible > 0);
});
</script>
<?= $this->endSection() ?>
