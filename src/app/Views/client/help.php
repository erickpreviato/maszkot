<?= $this->extend('layouts/client') ?>

<?= $this->section('title') ?>Guia Rápido & Ajuda do Tutor<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="text-dark fw-bold mb-1"><i class="fas fa-book-open text-primary me-2"></i> Guia Rápido do Tutor</h3>
        <p class="text-muted small mb-0">Tudo o que você precisa saber para cuidar do seu pet usando o Maszkot em poucos minutos.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/meu-pet/dashboard?tour=1" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fas fa-play-circle me-1"></i> Rever Tour Guiado
        </a>
        <form action="/meu-pet/tour/reset" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                <i class="fas fa-rotate-left me-1"></i> Reativar Tutoriais
            </button>
        </form>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4"><?= esc(session()->getFlashdata('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-6">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-shield-dog text-primary me-2"></i> 1. Passaporte Único & Vacinas</h5>
                <a href="/meu-pet/vaccines?tour=1" class="btn btn-outline-primary btn-sm rounded-pill">Ver Tour</a>
            </div>
            <p class="small text-secondary mb-2">
                Seus pets e a <strong>Carteirinha de Vacinação Digital</strong> pertencem a <strong>você</strong> — não ficam presos a um único pet shop.
            </p>
            <ul class="small text-secondary mb-0 d-flex flex-column gap-1">
                <li>Cadastre raça, porte, alergias e restrições médicas em <strong>Meus Pets</strong>.</li>
                <li>Adicione vacinas com data de vencimento e foto/PDF do comprovante em <strong>Vacinação Digital</strong>.</li>
                <li>Se levar seu pet para viajar ou trocar de creche, o histórico inteiro vai junto!</li>
            </ul>
        </div>
    </div>

    <div class="col-md-6">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-map-marked-alt text-danger me-2"></i> 2. Mapa de Parceiros & Agendamento</h5>
                <a href="/meu-pet/mapa?tour=1" class="btn btn-outline-primary btn-sm rounded-pill">Ver Tour</a>
            </div>
            <p class="small text-secondary mb-2">
                Em <strong>Mapa de Parceiros</strong>, você encontra Pet Shops, Hotéis, Creches e Clínicas perto de você com avaliações verificadas.
            </p>
            <ul class="small text-secondary mb-0 d-flex flex-column gap-1">
                <li>Clique em <strong>Perto de Mim</strong> para ordenar os locais pela distância em km.</li>
                <li>Clique em <strong>Agendar Online</strong> para escolher o pet, o serviço, a data e o horário livre em segundos.</li>
                <li>Acompanhe e cancele horários em <strong>Meus Agendamentos</strong>.</li>
            </ul>
        </div>
    </div>

    <div class="col-md-6">
        <div class="dashboard-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"><i class="fas fa-star text-warning me-2"></i> 3. Avaliações & Privacidade (LGPD)</h5>
                <a href="/meu-pet/reviews?tour=1" class="btn btn-outline-primary btn-sm rounded-pill">Ver Tour</a>
            </div>
            <ul class="small text-secondary mb-0 d-flex flex-column gap-2">
                <li>Após cada atendimento, avalie o estabelecimento de 1 a 5 estrelas em <strong>Avaliações</strong>.</li>
                <li><strong>Privacidade LGPD:</strong> na vitrine pública das lojas, nunca exibimos seu nome completo — aparece apenas seu primeiro nome e a inicial do sobrenome (ex.: <em>João S.</em>).</li>
                <li>Em <strong>Minha Conta & LGPD</strong> (menu superior direito), você pode alterar sua senha ou solicitar exclusão/anonimização da conta quando quiser.</li>
            </ul>
        </div>
    </div>

    <div class="col-md-6">
        <div class="dashboard-card h-100">
            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-mobile-screen-button text-success me-2"></i> 4. Instalar o Maszkot no Celular (App)</h5>
            <p class="small text-secondary mb-2">
                O Portal do Tutor funciona como um aplicativo leve (PWA) — sem ocupar espaço na memória do celular:
            </p>
            <ul class="small text-secondary mb-0 d-flex flex-column gap-2">
                <li><strong>Android (Chrome):</strong> toque em <strong>Instalar App no Celular</strong> no menu lateral (ou no menu ⋮ do navegador → <em>Adicionar à tela inicial</em>).</li>
                <li><strong>iPhone (Safari):</strong> toque no ícone de compartilhar (<i class="fas fa-arrow-up-from-bracket"></i>) → <em>Adicionar à Tela de Início</em>.</li>
                <li>Clique em <strong>Ativar Alertas</strong> no menu lateral para receber avisos quando seu pet estiver pronto para retirada!</li>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
