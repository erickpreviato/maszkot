<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maszkot — Gestão para Pet Shops, Hotéis, Creches e Profissionais Pet</title>
    <meta name="description" content="Plataforma completa para Pet Shops, Hotéis, Creches, Clínicas e Profissionais Autônomos (Pet Sitters, Dog Walkers, Adestradores e Groomers) — com agenda online, venda rápida, Pix direto na conta e Mapa de Parceiros.">
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/icon-192.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --brand: #4f46e5;
            --brand-2: #7c3aed;
            --accent: #ec4899;
            --ink: #0f172a;
            --muted: #64748b;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Outfit', sans-serif;
            color: var(--ink);
            background: #ffffff;
            margin: 0;
            overflow-x: hidden;
        }
        .mz-nav {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .mz-nav .nav-link {
            color: #334155;
            font-weight: 500;
            padding: 8px 14px;
            transition: color 0.2s;
        }
        .mz-nav .nav-link:hover { color: var(--brand); }
        .btn-cta {
            background: linear-gradient(135deg, var(--brand) 0%, var(--brand-2) 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            border-radius: 999px;
            padding: 10px 24px;
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.25);
            transition: all 0.2s ease;
        }
        .btn-cta:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(79, 70, 229, 0.35);
        }
        .mz-hero {
            background: radial-gradient(circle at 85% 15%, rgba(124, 58, 237, 0.12), transparent 45%),
                        radial-gradient(circle at 10% 80%, rgba(236, 72, 153, 0.09), transparent 45%),
                        linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            padding: 72px 0 80px;
            border-bottom: 1px solid #e2e8f0;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(79, 70, 229, 0.08);
            color: var(--brand);
            border: 1px solid rgba(79, 70, 229, 0.18);
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 0.86rem;
            font-weight: 600;
        }
        .hero-title {
            font-size: clamp(2.05rem, 4.2vw, 3.35rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.025em;
            color: #0f172a;
        }
        .hero-gradient-text {
            background: linear-gradient(135deg, var(--brand) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-preview-card {
            background: #0f172a;
            color: #fff;
            border-radius: 24px;
            padding: 26px;
            box-shadow: 0 28px 60px -15px rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .mini-kpi {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 16px;
        }
        .audience-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 28px;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
        }
        .audience-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 6px 13px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
        }
        .feature-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 26px;
            height: 100%;
            transition: all 0.25s ease;
        }
        .feature-card:hover {
            border-color: rgba(79, 70, 229, 0.45);
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(15, 23, 42, 0.07);
        }
        .feature-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 18px;
        }
        .mz-network-section {
            background: #0f172a;
            color: #f8fafc;
            padding: 84px 0;
        }
        .network-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 18px;
            padding: 22px;
            height: 100%;
        }
        .plan-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 32px 28px;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .plan-card.featured {
            border: 2px solid var(--brand);
            box-shadow: 0 20px 44px rgba(79, 70, 229, 0.14);
        }
        .plan-price {
            font-size: 2.35rem;
            font-weight: 800;
            color: #0f172a;
        }
        .store-chip {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px 18px;
            text-decoration: none;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s ease;
        }
        .store-chip:hover {
            border-color: var(--brand);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07);
            color: #0f172a;
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg mz-nav py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="/">
                <img src="/img/logo-light-bg.png" alt="Maszkot" style="height: 36px; width: auto;">
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mzNavMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mzNavMenu">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="#para-quem">Para Quem É</a></li>
                    <li class="nav-item"><a class="nav-link" href="#funcionalidades">Recursos</a></li>
                    <li class="nav-item"><a class="nav-link" href="#rede-tutores">Para Tutores</a></li>
                    <li class="nav-item"><a class="nav-link" href="#planos">Planos</a></li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-primary" href="/mapa">
                            <i class="fas fa-map-location-dot me-1"></i> Mapa de Parceiros
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-outline-dark rounded-pill px-3 py-2 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown" style="font-size: 0.9rem;">
                            Entrar
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2" style="min-width: 255px;">
                            <li>
                                <a class="dropdown-item rounded-3 py-2" href="<?= $isBusiness ? '/business/dashboard' : '/business/login' ?>">
                                    <i class="fas fa-store text-primary me-2"></i>
                                    <strong>Sou Negócio ou Profissional Pet</strong>
                                    <div class="small text-muted ps-4"><?= $isBusiness ? esc($businessCompany) : 'Pet Shop, Hotel, Pet Sitter, Adestrador...' ?></div>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item rounded-3 py-2" href="<?= $isClient ? '/meu-pet/dashboard' : '/meu-pet/login' ?>">
                                    <i class="fas fa-paw text-danger me-2"></i>
                                    <strong>Sou Tutor de Pet</strong>
                                    <div class="small text-muted ps-4"><?= $isClient ? esc($clientName) : 'Passaporte, vacinas e agendamentos' ?></div>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <a href="/business/register" class="btn btn-cta" style="font-size: 0.9rem;">
                        Testar 14 Dias Grátis
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="mz-hero">
        <div class="container">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success rounded-4 mb-4"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>

            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="hero-badge mb-3">
                        <i class="fas fa-sparkles"></i> 14 dias grátis • Para empresas (CNPJ) e autônomos (CPF / MEI)
                    </div>
                    <h1 class="hero-title mb-3">
                        A plataforma completa para <span class="hero-gradient-text">negócios e profissionais pet</span> — conectada aos tutores.
                    </h1>
                    <p class="fs-5 text-secondary mb-4" style="line-height: 1.6;">
                        Seja você um <strong>Pet Shop, Hotel, Creche ou Clínica</strong>, ou um profissional independente como <strong>Pet Sitter, Dog Walker, Adestrador ou Groomer a domicílio</strong>: organize sua agenda online, venda pacotes, receba no Pix direto na sua conta e apareça no <strong>Mapa de Parceiros</strong>.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="/business/register" class="btn btn-cta btn-lg px-4 py-3">
                            <i class="fas fa-rocket me-2"></i> Começar 14 Dias Grátis
                        </a>
                        <a href="/mapa" class="btn btn-outline-dark btn-lg rounded-pill px-4 py-3 fw-semibold">
                            <i class="fas fa-map-marked-alt text-primary me-2"></i> Explorar Mapa de Parceiros
                        </a>
                    </div>

                    <div class="d-flex flex-wrap gap-3 small text-muted fw-medium">
                        <span><i class="fas fa-check-circle text-success me-1"></i> Página com sua marca <code>/seu-nome</code></span>
                        <span><i class="fas fa-check-circle text-success me-1"></i> Privacidade de endereço para autônomos</span>
                        <span><i class="fas fa-check-circle text-success me-1"></i> Sem comissão sobre suas vendas no Pix</span>
                    </div>
                </div>

                <!-- Visual Product Showcase -->
                <div class="col-lg-6">
                    <div class="hero-preview-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="d-flex align-items-center gap-2">
                                <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 26px;">
                                <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 rounded-pill">Tudo em 1 lugar</span>
                            </div>
                            <span class="small text-white-50"><i class="fas fa-house-chimney-user text-info me-1"></i> Local & A Domicílio</span>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <div class="mini-kpi">
                                    <div class="small text-white-50 mb-1">Agendamento 24h</div>
                                    <div class="fs-5 fw-bold text-white"><i class="fas fa-calendar-check text-info me-2"></i>Online</div>
                                    <div class="small text-success mt-1">Com endereço para visita em casa</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mini-kpi">
                                    <div class="small text-white-50 mb-1">Venda Rápida + Estoque</div>
                                    <div class="fs-5 fw-bold text-white"><i class="fas fa-cash-register text-warning me-2"></i>Balcão Ágil</div>
                                    <div class="small text-white-50 mt-1">Rações, pacotes e caixa real</div>
                                </div>
                            </div>
                        </div>

                        <div class="mini-kpi mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-white"><i class="fas fa-map-pin text-danger me-1"></i> Área de Cobertura no Mapa</span>
                                <span class="badge bg-primary rounded-pill">Raio em km</span>
                            </div>
                            <div class="small text-white-50">
                                Trabalha a domicílio? Mostre no mapa apenas a sua região e raio de atendimento (ex.: 10 km), sem precisar expor o endereço da sua casa!
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25 small text-white-50">
                            <span><strong class="text-white"><?= max((int) $activeTenantsCount, 1) ?>+</strong> lojas e profissionais no mapa</span>
                            <span><strong class="text-white"><?= max((int) $activePetsCount, 1) ?>+</strong> pets no Passaporte Digital</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Who is Maszkot for? (Establishments + Independent Pros) -->
    <section id="para-quem" class="py-5 bg-light border-bottom">
        <div class="container py-3">
            <div class="text-center mx-auto mb-5" style="max-width: 720px;">
                <span class="text-uppercase fw-bold small text-primary" style="letter-spacing: 0.1em;">Feito para todo o mercado pet</span>
                <h2 class="fw-bold display-6 mt-2 mb-3">Do profissional independente à rede de Pet Shops</h2>
                <p class="text-secondary mb-0">Na hora do cadastro, você escolhe sua área de atuação e o Maszkot já prepara seus serviços sugeridos e a forma de exibição no mapa.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="audience-card">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="feature-icon bg-primary bg-opacity-10 text-primary mb-0"><i class="fas fa-store"></i></div>
                            <div>
                                <h4 class="fw-bold mb-0">Estabelecimentos Físicos</h4>
                                <span class="small text-muted">Ideal para empresas com equipe, loja ou hospedagem</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="audience-pill"><i class="fas fa-bath text-primary"></i> Pet Shop & Banho e Tosa</span>
                            <span class="audience-pill"><i class="fas fa-hotel text-primary"></i> Hotel & Creche Pet</span>
                            <span class="audience-pill"><i class="fas fa-stethoscope text-primary"></i> Clínica Veterinária</span>
                            <span class="audience-pill"><i class="fas fa-paw text-primary"></i> Centro Pet Completo</span>
                        </div>
                        <ul class="list-unstyled small text-secondary d-flex flex-column gap-2 mb-0">
                            <li><i class="fas fa-check text-success me-2"></i> Controle de vagas diárias de Hotel/Creche e Check-in ao vivo</li>
                            <li><i class="fas fa-check text-success me-2"></i> Venda rápida no balcão, controle de estoque e fechamento de caixa</li>
                            <li><i class="fas fa-check text-success me-2"></i> Equipe com cargos personalizados, controle de acesso e comissões</li>
                            <li><i class="fas fa-check text-success me-2"></i> Gestão de várias filiais sob o mesmo login</li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="audience-card" style="border-color: rgba(236, 72, 153, 0.35);">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="feature-icon bg-danger bg-opacity-10 text-danger mb-0"><i class="fas fa-house-chimney-user"></i></div>
                            <div>
                                <h4 class="fw-bold mb-0">Profissionais Autônomos (CPF ou MEI)</h4>
                                <span class="small text-muted">Atendimento a domicílio ou estúdio particular, sem precisar de CNPJ</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="audience-pill"><i class="fas fa-house-user text-danger"></i> Pet Sitter (Babá)</span>
                            <span class="audience-pill"><i class="fas fa-person-walking text-danger"></i> Dog Walker (Passeador)</span>
                            <span class="audience-pill"><i class="fas fa-award text-danger"></i> Adestrador</span>
                            <span class="audience-pill"><i class="fas fa-scissors text-danger"></i> Groomer Especializado</span>
                            <span class="audience-pill"><i class="fas fa-user-doctor text-danger"></i> Veterinário a Domicílio</span>
                        </div>
                        <ul class="list-unstyled small text-secondary d-flex flex-column gap-2 mb-0">
                            <li><i class="fas fa-check text-success me-2"></i> <strong>Privacidade total:</strong> mostre no mapa apenas sua região e raio (km), sem expor seu endereço residencial</li>
                            <li><i class="fas fa-check text-success me-2"></i> Agendamento online já pedindo o endereço da casa do tutor</li>
                            <li><i class="fas fa-check text-success me-2"></i> Controle de pacotes (ex.: 12 passeios/mês ou 8 aulas de adestramento)</li>
                            <li><i class="fas fa-check text-success me-2"></i> Link profissional <code>maszkot.com/seu-nome</code> com avaliações verificadas</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Features -->
    <section id="funcionalidades" class="py-5 my-4">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 700px;">
                <span class="text-uppercase fw-bold small text-primary" style="letter-spacing: 0.1em;">Simples de usar, completo por dentro</span>
                <h2 class="fw-bold display-6 mt-2 mb-3">Tudo o que você precisa para atender, vender e fidelizar</h2>
                <p class="text-secondary">Com tutoriais passo a passo dentro de cada tela e um manual interativo para sua equipe começar no primeiro dia.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-calendar-check"></i></div>
                        <h5 class="fw-bold mb-2">Agenda & Agendamento Online 24h</h5>
                        <p class="text-secondary small mb-0">O tutor escolhe o pet, o serviço e um horário livre direto pela sua página — e você recebe a reserva pronta na agenda, com aviso automático por e-mail.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-cart-shopping"></i></div>
                        <h5 class="fw-bold mb-2">Venda Rápida de Balcão & Estoque</h5>
                        <p class="text-secondary small mb-0">Venda rações, petiscos e medicamentos em segundos, com baixa automática no estoque, alerta de reposição e entrada imediata no caixa.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-success bg-opacity-10 text-success"><i class="fas fa-qrcode"></i></div>
                        <h5 class="fw-bold mb-2">Receba Direto na Sua Conta</h5>
                        <p class="text-secondary small mb-0">Conecte sua conta na <strong>InfinitePay (Pix Grátis), Asaas, Mercado Pago, Stripe</strong> ou use sua chave <strong>Pix Manual</strong>. O dinheiro cai direto para você.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-info bg-opacity-10 text-info"><i class="fas fa-wand-magic-sparkles"></i></div>
                        <h5 class="fw-bold mb-2">Lembretes Automáticos de Retorno</h5>
                        <p class="text-secondary small mb-0">O sistema avisa quando o banho quinzenal, o passeio ou a vacina do pet está vencendo e envia um convite com link direto para reagendar.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-palette"></i></div>
                        <h5 class="fw-bold mb-2">Sua Página Própria & E-mails com Sua Marca</h5>
                        <p class="text-secondary small mb-0">Ganhe seu endereço exclusivo <code>/sua-loja</code> com sua logo, suas cores, botão de WhatsApp e e-mails enviados aos clientes com a identidade da sua marca.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-card">
                        <div class="feature-icon bg-secondary bg-opacity-10 text-dark"><i class="fas fa-box-open"></i></div>
                        <h5 class="fw-bold mb-2">Pacotes, Caixa & Comissões</h5>
                        <p class="text-secondary small mb-0">Controle pacotes mensais (banhos, diárias, passeios ou aulas), dê baixa em 1 clique, feche o caixa por forma de pagamento e calcule comissões da equipe.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Network Effect: Tutor Portal & Map -->
    <section id="rede-tutores" class="mz-network-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-5">
                    <span class="badge bg-danger bg-opacity-25 text-white border border-danger border-opacity-50 px-3 py-2 rounded-pill mb-3">
                        <i class="fas fa-heart text-danger me-1"></i> Experiência Exclusiva para o Tutor
                    </span>
                    <h2 class="fw-bold display-6 mb-3">Seus clientes fidelizados — e novos tutores te encontrando no Mapa.</h2>
                    <p class="text-white-50 mb-4">
                        Todo estabelecimento ou profissional ativo no Maszkot aparece no <strong class="text-white">Mapa de Parceiros</strong> com nota verificada, distância em km e agendamento online. O tutor adiciona o <strong class="text-white">Maszkot na tela inicial do celular</strong> como um aplicativo e leva o Passaporte Digital do Pet para onde for.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="/meu-pet/register" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-dark">
                            <i class="fas fa-paw text-danger me-2"></i> Criar Conta Grátis (Tutor)
                        </a>
                        <a href="/mapa" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
                            <i class="fas fa-map-pin me-2"></i> Explorar Mapa
                        </a>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="network-card">
                                <i class="fas fa-id-card-clip fa-lg text-info mb-3"></i>
                                <h6 class="fw-bold text-white">Passaporte Único & Vacinas</h6>
                                <p class="small text-white-50 mb-0">Carteirinha de vacinação digital, alergias e histórico de saúde sempre à mão — válidos em qualquer parceiro Maszkot.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="network-card">
                                <i class="fas fa-star fa-lg text-warning mb-3"></i>
                                <h6 class="fw-bold text-white">Avaliações Verificadas & Protegidas</h6>
                                <p class="small text-white-50 mb-0">Avaliações de 1 a 5 estrelas com filtro automático de segurança, privacidade no nome do tutor e espaço para resposta da loja.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="network-card">
                                <i class="fas fa-mobile-screen-button fa-lg text-success mb-3"></i>
                                <h6 class="fw-bold text-white">Instalável no Celular (Sem Ocupar Espaço)</h6>
                                <p class="small text-white-50 mb-0">Funciona direto no Android e no iPhone na tela inicial, com alertas quando o pet fica pronto para retirada.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="network-card">
                                <i class="fas fa-receipt fa-lg text-danger mb-3"></i>
                                <h6 class="fw-bold text-white">Transparência & Pagamento Online</h6>
                                <p class="small text-white-50 mb-0">Acompanhamento de visitas e check-in, linha do tempo de serviços, saldo de pacotes e pagamento da fatura em 1 toque.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Partner Storefronts -->
    <?php if (!empty($stores)): ?>
    <section class="py-5 bg-light border-bottom">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Parceiros que já estão no Mapa Maszkot</h3>
                    <p class="text-secondary small mb-0">Veja exemplos reais de páginas personalizadas de estabelecimentos e profissionais autônomos:</p>
                </div>
                <a href="/mapa" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    Ver todos no mapa <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="row g-3">
                <?php foreach ($stores as $st): ?>
                    <div class="col-md-6 col-lg-4">
                        <a href="/<?= esc($st->slug) ?>" class="store-chip">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 48px; height: 48px; background: <?= esc($st->primary_color ?: '#4f46e5') ?>;">
                                <?php if (!empty($st->logo)): ?>
                                    <img src="<?= esc($st->logo) ?>" alt="<?= esc($st->company_name) ?>" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <i class="fas <?= esc($segments[$st->segment]['icon'] ?? 'fa-paw') ?> text-white"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate">
                                    <?= esc($st->company_name) ?>
                                    <?php if ((int) ($st->is_verified ?? 0) === 1): ?>
                                        <i class="fas fa-circle-check text-primary ms-1" title="Parceiro Verificado Maszkot"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted d-flex align-items-center gap-2">
                                    <span><?= esc(trim(($st->city ?? '') . (!empty($st->state) ? '/' . $st->state : '')) ?: '/' . $st->slug) ?></span>
                                    <?php if (!empty($st->reviews_count)): ?>
                                        <span class="text-warning fw-semibold">
                                            <i class="fas fa-star"></i> <?= number_format((float) $st->avg_rating, 1, ',', '.') ?> (<?= (int) $st->reviews_count ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <i class="fas fa-chevron-right text-muted small"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Pricing Plans -->
    <section id="planos" class="py-5 my-4">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 700px;">
                <span class="text-uppercase fw-bold small text-primary" style="letter-spacing: 0.1em;">Planos simples e transparentes</span>
                <h2 class="fw-bold display-6 mt-2 mb-3">Comece grátis por 14 dias e cresça sem surpresas</h2>
                <p class="text-secondary">Todos os planos incluem sua página personalizada <code>/seu-nome</code>, presença no Mapa de Parceiros, agendamento online, venda rápida e zero taxa extra do Maszkot nas suas vendas.</p>
            </div>

            <div class="row g-4 justify-content-center">
                <?php $totalPlans = count($plans); ?>
                <?php foreach ($plans as $idx => $plan): ?>
                    <?php $isFeatured = ($totalPlans >= 2 && $idx === 1) || ($totalPlans === 1); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="plan-card <?= $isFeatured ? 'featured' : '' ?>">
                            <?php if ($isFeatured): ?>
                                <span class="badge bg-primary rounded-pill align-self-start mb-2 px-3 py-2">Mais Escolhido</span>
                            <?php endif; ?>
                            <h4 class="fw-bold mb-1"><?= esc($plan->name) ?></h4>
                            <div class="my-3">
                                <span class="plan-price">R$ <?= number_format((float) $plan->price, 2, ',', '.') ?></span>
                                <span class="text-muted">/mês</span>
                            </div>
                            <ul class="list-unstyled d-flex flex-column gap-2 text-secondary small mb-4 flex-grow-1">
                                <li><i class="fas fa-check text-success me-2"></i>
                                    <?= (int) $plan->limit_pets === 0 ? '<strong>Pets ilimitados</strong>' : 'Até <strong>' . (int) $plan->limit_pets . ' pets</strong> ativos' ?>
                                </li>
                                <li><i class="fas fa-check text-success me-2"></i>
                                    <?= (int) $plan->limit_users === 0 ? '<strong>Equipe ilimitada</strong> com controle de permissões' : 'Até <strong>' . (int) $plan->limit_users . ' colaboradores</strong> com controle de permissões' ?>
                                </li>
                                <li><i class="fas fa-check text-success me-2"></i> Página própria + Agendamento online 24h</li>
                                <li><i class="fas fa-check text-success me-2"></i> Venda rápida, Estoque, Pacotes e Caixa</li>
                                <li><i class="fas fa-check text-success me-2"></i> Destaque no Mapa Maszkot (Local ou Raio em km)</li>
                            </ul>
                            <a href="/business/register" class="btn <?= $isFeatured ? 'btn-cta' : 'btn-outline-dark rounded-pill' ?> w-100 py-2 fw-semibold">
                                Testar 14 Dias Grátis
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Final CTA -->
    <section class="py-5" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);">
        <div class="container text-center text-white py-3">
            <h2 class="fw-bold display-6 mb-3">Pronto para profissionalizar seus atendimentos pet?</h2>
            <p class="fs-5 opacity-75 mx-auto mb-4" style="max-width: 640px;">
                Cadastre-se em menos de 1 minuto com nome e e-mail — seja você Pet Shop, Hotel, Clínica, Pet Sitter, Dog Walker, Adestrador ou Groomer.
            </p>
            <a href="/business/register" class="btn btn-light btn-lg rounded-pill px-5 py-3 fw-bold text-primary shadow">
                Criar Minha Conta Grátis <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </section>

    <!-- Clean Footer -->
    <footer class="py-5 bg-white border-top">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-md-5">
                    <img src="/img/logo-light-bg.png" alt="Maszkot" style="height: 30px;" class="mb-2">
                    <p class="small text-muted mb-0">Plataforma online completa para Pet Shops, Hotéis, Creches, Clínicas e Profissionais Autônomos conectada ao Passaporte Digital do Pet.</p>
                </div>
                <div class="col-md-7 text-md-end small d-flex flex-wrap justify-content-md-end gap-3">
                    <a href="/mapa" class="text-decoration-none text-secondary fw-medium">Mapa de Parceiros</a>
                    <a href="/business/login" class="text-decoration-none text-secondary fw-medium">Acesso Profissional / Loja</a>
                    <a href="/meu-pet/login" class="text-decoration-none text-secondary fw-medium">Portal do Tutor</a>
                    <a href="/business/register" class="text-decoration-none text-primary fw-semibold">Teste Grátis 14 Dias</a>
                </div>
            </div>
            <div class="text-center text-muted small mt-4 pt-3 border-top">
                &copy; <?= date('Y') ?> Maszkot Tecnologia Pet. Todos os direitos reservados.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
