<?php
/**
 * Contextual Guided Tour Engine (Driver.js + DB Persistence + "Não mostrar novamente")
 * Expected vars: $tourPortal ('business' | 'client')
 */
$tourPortal = $tourPortal ?? 'business';
$actorId = $tourPortal === 'client'
    ? (int) \App\Libraries\AuthSession::client('client_id')
    : (int) \App\Libraries\AuthSession::business('user_id');

$dismissedModules = \App\Libraries\TourService::getDismissedModules($tourPortal, $actorId);
$uri = service('uri');
$rawSeg = trim((string) $uri->getSegment(2));
$currentModule = $rawSeg !== '' ? strtolower($rawSeg) : 'dashboard';
$dismissUrl = $tourPortal === 'client' ? '/meu-pet/tour/dismiss' : '/business/tour/dismiss';
$helpUrl = $tourPortal === 'client' ? '/meu-pet/help' : '/business/help';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css">
<style>
    .driver-popover.mz-tour-popover {
        font-family: 'Outfit', sans-serif;
        border-radius: 18px;
        padding: 18px 20px;
        max-width: 370px;
        box-shadow: 0 22px 45px rgba(15, 23, 42, 0.28);
        border: 1px solid #e2e8f0;
    }
    .driver-popover.mz-tour-popover .driver-popover-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 6px;
    }
    .driver-popover.mz-tour-popover .driver-popover-description {
        font-size: 0.9rem;
        line-height: 1.55;
        color: #475569;
    }
    .driver-popover.mz-tour-popover .driver-popover-progress-text {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
    }
    .driver-popover.mz-tour-popover button.driver-popover-next-btn {
        background: #4f46e5;
        color: #ffffff;
        text-shadow: none;
        border: none;
        border-radius: 8px;
        padding: 6px 14px;
        font-weight: 600;
    }
    .driver-popover.mz-tour-popover button.driver-popover-prev-btn {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 6px 12px;
        font-weight: 600;
    }
    .mz-tour-opt-bar {
        margin-top: 12px;
        padding-top: 10px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.78rem;
        color: #64748b;
    }
    .mz-tour-opt-bar label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        user-select: none;
        margin: 0;
    }
    .mz-tour-mute-all {
        background: none;
        border: none;
        padding: 0;
        color: #94a3b8;
        text-decoration: underline;
        cursor: pointer;
        font-size: 0.74rem;
    }
    .mz-tour-mute-all:hover { color: #ef4444; }
</style>

<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
(function() {
    const portal = <?= json_encode($tourPortal) ?>;
    const currentModule = <?= json_encode($currentModule) ?>;
    const dismissedList = new Set(<?= json_encode($dismissedModules) ?>);
    const dismissUrl = <?= json_encode($dismissUrl) ?>;
    const helpUrl = <?= json_encode($helpUrl) ?>;
    const csrfToken = <?= json_encode(csrf_hash()) ?>;

    // Contextual step definitions per module (selectors are checked dynamically so RBAC-hidden items never break)
    const toursByPortal = {
        business: {
            dashboard: [
                {
                    popover: {
                        title: 'Bem-vindo ao Painel do Estabelecimento!',
                        description: 'Este mini-guia de 30 segundos mostra onde ficam as principais rotinas do seu dia a dia. Você pode pular ou rever quando quiser no botão <strong>?</strong> no topo.'
                    }
                },
                {
                    element: '#sidebar',
                    popover: {
                        title: 'Menu Operacional Organizado',
                        description: 'Na barra esquerda ficam as rotinas diárias: <strong>Agenda & Reservas</strong>, <strong>Check-in</strong>, <strong>PDV de Balcão</strong>, <strong>Comandas</strong>, <strong>Estoque</strong> e <strong>Lembretes de Retorno</strong>.'
                    }
                },
                {
                    element: '#businessUserMenu',
                    popover: {
                        title: 'Configurações, Unidades & Manual',
                        description: 'Clicando nas suas iniciais você acessa <strong>Marca & Página Pública</strong>, <strong>Minhas Unidades</strong>, <strong>Gateways Pix/Cartão</strong>, <strong>E-mails Enviados</strong> e o <strong>Manual Completo</strong>.'
                    }
                }
            ],
            appointments: [
                {
                    popover: {
                        title: 'Agenda Visual & Auto-agendamento',
                        description: 'Aqui aparecem os horários marcados pela sua equipe e também os que os tutores agendam sozinhos 24h pela sua página pública (sinalizados com <strong>Agendado pelo Tutor</strong>).'
                    }
                },
                {
                    element: 'form[action="/business/appointments/capacity"]',
                    popover: {
                        title: 'Controle de Vagas de Hotel & Creche',
                        description: 'Defina sua capacidade máxima diária. O sistema bloqueia automaticamente excesso de reservas na agenda e no auto-agendamento online.'
                    }
                }
            ],
            pos: [
                {
                    popover: {
                        title: 'PDV Rápido de Balcão',
                        description: 'Venda rações, petiscos, medicamentos e serviços em segundos. Ao finalizar, o Maszkot baixa o estoque automaticamente e lança a entrada direto no seu Caixa.'
                    }
                },
                {
                    element: '#posSearch',
                    popover: {
                        title: 'Busca Instantânea por Nome ou SKU',
                        description: 'Digite o nome, categoria ou código do produto e clique nos cards para montar o carrinho da venda.'
                    }
                },
                {
                    element: '#posCheckoutForm',
                    popover: {
                        title: 'Venda Avulsa ou para Tutor Cadastrado',
                        description: 'Selecione um tutor ou deixe como <em>Venda Avulsa (Balcão)</em>, escolha Pix/Cartão/Dinheiro e finalize em 1 clique.'
                    }
                }
            ],
            products: [
                {
                    popover: {
                        title: 'Produtos & Estoque Auditado',
                        description: 'Cadastre seus produtos físicos com preço de custo, venda e estoque mínimo. Itens abaixo do mínimo ficam em vermelho e toda movimentação fica registrada no histórico abaixo.'
                    }
                }
            ],
            billing: [
                {
                    popover: {
                        title: 'Comandas, Faturas & Cobrança Online',
                        description: 'Lance serviços na comanda do tutor, feche o ciclo e gere links de pagamento (Pix / Cartão) usando seu próprio gateway configurado — o dinheiro cai direto na sua conta.'
                    }
                }
            ],
            packages: [
                {
                    popover: {
                        title: 'Pacotes & Saldo de Sessões',
                        description: 'Venda pacotes (ex.: 4 banhos mensais ou 8 diárias de creche). A cada atendimento, dê baixa em 1 clique (-1) e o tutor acompanha o saldo atualizado em tempo real.'
                    }
                }
            ],
            reminders: [
                {
                    popover: {
                        title: 'Motor de Retorno Automático',
                        description: 'O Maszkot detecta automaticamente pets com banho/tosa recorrente vencendo ou vacina próxima do vencimento e envia um convite por e-mail com link direto para reagendar online!'
                    }
                }
            ],
            reviews: [
                {
                    popover: {
                        title: 'Avaliações Verificadas no Mapa',
                        description: 'Responda publicamente às avaliações dos tutores (o nome deles aparece mascarado na vitrine conforme a LGPD). Se receber conteúdo abusivo ou spam, clique em <strong>Reportar Abuso</strong> para nossa moderação analisar.'
                    }
                }
            ],
            branding: [
                {
                    popover: {
                        title: 'Sua Página Pública & Posição no Mapa',
                        description: 'Personalize o link <code>/sua-loja</code>, logo e cores — elas são aplicadas automaticamente na sua página pública, nos e-mails enviados e no Portal do Tutor!'
                    }
                },
                {
                    element: '#geoPickerMap',
                    popover: {
                        title: 'Localização Obrigatória no Mapa Maszkot',
                        description: 'Busque seu endereço, use o GPS ou arraste o pino no mapa. É isso que faz tutores próximos encontrarem sua loja no Mapa de Parceiros.'
                    }
                }
            ],
            payments: [
                {
                    popover: {
                        title: 'Suas Formas de Recebimento Online',
                        description: 'Conecte InfinitePay (Pix Grátis), Asaas, Mercado Pago, Stripe ou Pix Manual. Suas chaves ficam criptografadas e 100% da venda vai direto para sua conta.'
                    }
                }
            ],
            cashier: [
                {
                    popover: {
                        title: 'Caixa Real & Comissões da Equipe',
                        description: 'Acompanhe entradas por forma de pagamento, lance despesas/sangrias manuais e confira automaticamente a comissão acumulada de cada profissional.'
                    }
                }
            ],
            checkin: [
                {
                    popover: {
                        title: 'Check-In / Check-Out em Tempo Real',
                        description: 'Registre a entrada e saída de pets no Hotel/Creche. O tutor vê o status ao vivo no Passaporte Digital e recebe aviso automático.'
                    }
                }
            ],
            clients: [
                {
                    popover: {
                        title: 'Clientes (Tutores)',
                        description: 'Cadastre novos tutores aqui ou compartilhe o link da sua página pública para que eles mesmos se cadastrem e vinculem os pets.'
                    }
                }
            ],
            pets: [
                {
                    popover: {
                        title: 'Passaporte Único dos Pets',
                        description: 'Consulte raça, porte, alergias e restrições médicas de cada pet. Você também pode registrar <strong>Notas Internas</strong> visíveis apenas para sua equipe.'
                    }
                }
            ],
            services: [
                {
                    popover: {
                        title: 'Catálogo de Serviços & Recorrência',
                        description: 'Dica de ouro: configure a <strong>recorrência</strong> (semanal, quinzenal ou mensal) nos seus serviços de banho e tosa para alimentar automaticamente o Motor de Lembretes de Retorno!'
                    }
                }
            ],
            emails: [
                {
                    popover: {
                        title: 'Auditoria de E-mails da Sua Loja',
                        description: 'Veja todos os e-mails enfileirados e enviados com a logo e cores da sua loja, visualize o HTML exato e reenvie em 1 clique se necessário.'
                    }
                }
            ]
        },
        client: {
            dashboard: [
                {
                    popover: {
                        title: 'Bem-vindo ao Passaporte Digital do seu Pet!',
                        description: 'Aqui você centraliza vacinas, agendamentos, faturas e o histórico do seu pet em qualquer estabelecimento parceiro Maszkot.'
                    }
                },
                {
                    element: '#sidebar',
                    popover: {
                        title: 'Tudo em Um Só Lugar',
                        description: 'Acesse seus <strong>Pets</strong>, <strong>Vacinação Digital</strong>, <strong>Mapa de Parceiros</strong> para descobrir lojas próximas e <strong>Meus Agendamentos</strong>.'
                    }
                },
                {
                    element: '#pwaNotifyBtn',
                    popover: {
                        title: 'Instale como App & Ative Alertas',
                        description: 'Você pode instalar o Maszkot na tela inicial do celular e ativar alertas para saber na hora quando seu pet ficar pronto!'
                    }
                }
            ],
            mapa: [
                {
                    popover: {
                        title: 'Mapa de Parceiros Maszkot',
                        description: 'Encontre Pet Shops, Hotéis, Creches e Clínicas perto de você, compare avaliações verificadas e agende online em 1 clique.'
                    }
                },
                {
                    element: '#mzNearMeBtn',
                    popover: {
                        title: 'Encontrar Perto de Mim',
                        description: 'Clique aqui para ordenar automaticamente os estabelecimentos mais próximos de você em quilômetros.'
                    }
                }
            ],
            appointments: [
                {
                    popover: {
                        title: 'Seus Agendamentos Online',
                        description: 'Acompanhe o status em tempo real (Agendado → Em Atendimento → Pronto p/ Retirada). Após concluído, você pode deixar sua avaliação verificada!'
                    }
                }
            ],
            vaccines: [
                {
                    popover: {
                        title: 'Carteirinha de Vacinação Digital',
                        description: 'Registre vacinas com data de validade e comprovante. Ela vale para qualquer estabelecimento Maszkot que você levar seu pet!'
                    }
                }
            ],
            reviews: [
                {
                    popover: {
                        title: 'Avaliações Verificadas & Privacidade (LGPD)',
                        description: 'Avalie os estabelecimentos de 1 a 5 estrelas. Para sua privacidade, na vitrine pública exibimos apenas seu primeiro nome e a inicial do sobrenome.'
                    }
                }
            ]
        }
    };

    function persistDismiss(moduleKey) {
        dismissedList.add(moduleKey);
        fetch(dismissUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ module_key: moduleKey })
        }).catch(() => {});
    }

    function runGuidedTour(forceManual) {
        if (!window.driver || !window.driver.js) return;
        const catalog = toursByPortal[portal] || {};
        const rawSteps = catalog[currentModule];
        if (!rawSteps || rawSteps.length === 0) {
            if (forceManual) {
                window.location.href = helpUrl;
            }
            return;
        }

        // Filter out steps whose target DOM element does not exist on this page
        const steps = rawSteps.filter(s => !s.element || document.querySelector(s.element));
        if (steps.length === 0) return;

        let dontShowChecked = true;
        let mutedAll = false;

        const driverObj = window.driver.js.driver({
            showProgress: true,
            allowClose: true,
            overlayOpacity: 0.55,
            popoverClass: 'mz-tour-popover',
            nextBtnText: 'Próximo →',
            prevBtnText: '← Voltar',
            doneBtnText: 'Entendi!',
            progressText: '{{current}} de {{total}}',
            steps: steps,
            onPopoverRender: (popover) => {
                const wrapper = popover.wrapper;
                if (!wrapper || wrapper.querySelector('.mz-tour-opt-bar')) return;

                const bar = document.createElement('div');
                bar.className = 'mz-tour-opt-bar';
                bar.innerHTML = `
                    <label>
                        <input type="checkbox" class="mz-tour-dont-show" ${dontShowChecked ? 'checked' : ''}>
                        <span>Não mostrar novamente</span>
                    </label>
                    <button type="button" class="mz-tour-mute-all">Desativar todos</button>
                `;
                const chk = bar.querySelector('.mz-tour-dont-show');
                chk.addEventListener('change', (e) => { dontShowChecked = e.target.checked; });

                const muteBtn = bar.querySelector('.mz-tour-mute-all');
                muteBtn.addEventListener('click', () => {
                    mutedAll = true;
                    persistDismiss('*');
                    driverObj.destroy();
                });

                wrapper.appendChild(bar);
            },
            onDestroyed: () => {
                if (!mutedAll && dontShowChecked) {
                    persistDismiss(currentModule);
                }
            }
        });

        driverObj.drive();
    }

    window.mzStartModuleTour = function() {
        runGuidedTour(true);
    };

    // Auto-start if user requested ?tour=1 OR if this module hasn't been dismissed yet
    const urlParams = new URLSearchParams(window.location.search);
    const forceViaParam = urlParams.get('tour') === '1';
    const shouldAutoRun = forceViaParam || (!dismissedList.has('*') && !dismissedList.has(currentModule));

    if (shouldAutoRun && currentModule !== 'help') {
        setTimeout(() => runGuidedTour(forceViaParam), 480);
    }
})();
</script>
