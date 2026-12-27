<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="src/public/img/logo-dark-bg.png">
  <source media="(prefers-color-scheme: light)" srcset="src/public/img/logo-light-bg.png">
  <img alt="Maszkot" src="src/public/img/logo-light-bg.png" height="64">
</picture>

### Plataforma SaaS Multi-Tenant de Gestão Pet & Passaporte Digital do Pet

**Gestão completa para Pet Shops, Hotéis, Creches, Clínicas Veterinárias e Profissionais Autônomos (Pet Sitters, Dog Walkers, Adestradores, Groomers e Veterinários a Domicílio) — conectada diretamente aos tutores.**

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.7-EF4223?style=for-the-badge&logo=codeigniter&logoColor=white)](https://codeigniter.com/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)
[![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Leaflet](https://img.shields.io/badge/Leaflet-Maps-199900?style=for-the-badge&logo=leaflet&logoColor=white)](https://leafletjs.com/)

</div>

---

## 📌 Visão Geral

O **Maszkot** é uma plataforma web multi-tenant construída em **CodeIgniter 4 (PHP 8.2)** e **MySQL 8.0** que une em um único ecossistema:

1. **Painel de Gestão (`/business`)** — para **Estabelecimentos Físicos** (Pet Shops, Hotéis, Creches, Clínicas) e **Profissionais Autônomos (CPF/MEI)** (Pet Sitters, Dog Walkers, Adestradores, Groomers e Veterinários a domicílio).
2. **Portal do Tutor & App PWA (`/meu-pet`)** — Passaporte Único Digital do Pet, carteirinha de vacinação, linha do tempo com fotos em tempo real, agendamentos online, avaliações verificadas e pagamentos.
3. **Vitrine Personalizada (`/{slug}`) & Mapa Interativo (`/mapa`)** — descoberta geográfica de lojas e profissionais verificados com filtro por distância (GPS), especialidade, raio de atendimento a domicílio e auto-agendamento 24h.
4. **Administração Global SaaS (`/super-admin`)** — visão 360º de assinantes, gestão de planos, cobrança recorrente via **Asaas**, selo de verificação, moderação de avaliações, fila global de e-mails e trilha de auditoria.
5. **API REST Mobile (`/api/v1/*`)** — endpoints stateless com **Bearer Token** prontos para aplicativos nativos iOS/Android (Flutter / React Native).

---

## 📸 Capturas de Tela

| Landing Page Comercial (`/`) | Mapa Interativo de Parceiros (`/mapa`) |
| :---: | :---: |
| ![Landing Page Maszkot](docs/screenshots/landing.png) | ![Mapa Interativo de Parceiros](docs/screenshots/mapa.png) |

| Página Pública Personalizada (`/{slug}`) | Painel do Estabelecimento (`/business`) |
| :---: | :---: |
| ![Vitrine Pública Verificada](docs/screenshots/storefront.png) | ![Dashboard do Estabelecimento](docs/screenshots/business_dashboard.png) |

| Venda Rápida de Balcão & Estoque (`/business/pos`) | Portal do Tutor & Passaporte Digital (`/meu-pet`) |
| :---: | :---: |
| ![Venda Rápida e Estoque](docs/screenshots/business_pos.png) | ![Portal do Tutor Maszkot](docs/screenshots/tutor_dashboard.png) |

---

## ✨ Principais Funcionalidades

### 🏪 Estabelecimentos & Profissionais Autônomos (`/business`)
* **Onboarding Rápido + 14 Dias Grátis:** cadastro simplificado com código OTP por e-mail, escolha entre **Estabelecimento Físico** ou **Profissional Autônomo (CPF/MEI)** e serviços iniciais sugeridos por segmento.
* **Atendimento Local ou a Domicílio com Privacidade:** profissionais autônomos definem **raio de atendimento em km** e podem **ocultar o endereço residencial exato**, exibindo apenas a região e um círculo de cobertura no mapa.
* **Página Pública com Sua Marca (`/{slug}`):** personalização de link, logo, paleta de cores (com contraste automático), redes sociais (Instagram, TikTok, Facebook, site) e galeria de até 6 fotos.
* **Agenda Visual, Hotel/Creche & Auto-agendamento 24h:** controle de conflitos por profissional, limite de vagas diárias de Hotel/Creche e agendamentos feitos pelo tutor (inclusive coletando o endereço da casa do tutor para visitas a domicílio).
* **Check-In / Check-Out & Diário ao Vivo com Foto:** envio de atualizações em tempo real com foto e humor do pet (*Super Feliz*, *No Passeio*, *Brincando*, *Comendo*, *Descansando*, *Cheiroso & Pronto*) diretamente para a Linha do Tempo do tutor.
* **Venda Rápida de Balcão & Controle de Estoque:** catálogo de produtos físicos (rações, petiscos, medicamentos), alerta de estoque mínimo, histórico auditado (`stock_movements`) e baixa automática no estoque e no caixa.
* **Pacotes & Saldo de Sessões:** controle de pacotes mensais (banhos, diárias, passeios, aulas) com baixa em 1 clique.
* **Comandas, Caixa Real & Comissões:** fluxo de caixa por forma de pagamento, despesas manuais e cálculo automático de comissão por colaborador.
* **Recebimento Online Direto na Conta:** integração multi-gateway com chaves criptografadas em **AES-256-CBC** (**InfinitePay Pix Grátis**, **Asaas**, **Mercado Pago**, **Stripe** e **Pix Manual**).
* **Motor de Lembretes Automáticos de Retorno:** detecta serviços recorrentes vencendo (7/15/30 dias) e vacinas próximas do vencimento, enviando convites com link direto para reagendamento online.
* **Multi-Unidades, Equipe & Permissões:** gestão de múltiplas filiais sob o mesmo login, cargos customizados por estabelecimento e permissões granulares por módulo.
* **Auditoria de E-mails, Tour Guiado & Manual Interativo:** histórico dos e-mails enviados com a marca da loja (com preview HTML), tutoriais contextuais por tela (Driver.js) com persistência de *"Não mostrar novamente"* e manual completo em `/business/help`.

### 🐶 Portal do Tutor & Descoberta (`/meu-pet` e `/mapa`)
* **Passaporte Único do Pet:** os pets e a carteirinha de vacinação pertencem ao tutor (não ficam presos a uma loja), funcionando em qualquer parceiro Maszkot.
* **Mapa Interativo Mobile-First (`/mapa` e `/meu-pet/mapa`):** Leaflet + MarkerCluster + camadas Ruas/Satélite/OSM, busca por texto/UF/especialidade/tipo, filtro **"Somente Verificados"**, ordenação **"Perto de Mim" (GPS)**, círculo de raio para profissionais a domicílio e layout mobile com abas Mapa/Lista + Bottom Sheet.
* **Auto-agendamento Online (`/{slug}/agendar`):** consulta horários disponíveis em tempo real e confirma em segundos.
* **Avaliações Verificadas & Privacidade LGPD:** notas de 1 a 5 estrelas com nome mascarado publicamente (`"João Silva"` → `"João S."`), moderação automática anti-palavrão/spam/dados pessoais e resposta pública do estabelecimento.
* **Instalável no Celular (PWA):** `manifest.json`, ícones dedicados, Service Worker (`sw.js`), modo offline amigável e suporte a notificações do navegador.
* **Privacidade LGPD (`/meu-pet/account`):** edição de perfil, alteração de senha e exclusão/anonimização da conta.

### 🛡️ Administração Global SaaS (`/super-admin`)
* **Dashboard & Visão 360º do Tenant:** MRR, conversão Trial → Pago, Health Score (0–100), extensão de Trial, modo suporte (**Impersonation**) e **Selo Parceiro Verificado Maszkot**.
* **Cobrança SaaS via Asaas + Webhooks (`/webhooks/asaas`):** emissão de faturas e baixa/reativação automática por webhook validado por token.
* **Moderação de Avaliações em 3 Camadas (`/super-admin/reviews`):** filtro local determinístico + denúncias de estabelecimentos + camada opcional de IA (**OpenAI Moderation API** ou **Google Gemini 2.0 Flash**).
* **Central Global de E-mails & Alertas Críticos (`/super-admin/emails`):** outbox unificada com worker cron a cada 1 minuto, preview HTML, reenvio manual e alertas imediatos ao Super Admin em caso de Erro 500 (com deduplicação de 5 min e fallback direto via `.env`) ou novo review em moderação.

---

## 🏗️ Arquitetura & Segurança

* **Sessões Isoladas por Portal (`AuthSession`):** permite estar logado simultaneamente no `/super-admin`, `/business` e `/meu-pet` sem conflito de sessões ou redirecionamentos cruzados entre abas (`BaseController::portalBack`).
* **Proteção Web Completa:** CSRF global, `InvalidChars`, `SecureHeaders`, Rate Limiting (Throttler) em logins/cadastros, escape sistemático (`esc()`) contra XSS e validações anti-IDOR por `tenant_id`.
* **Uploads Seguros Fora de `public/` (`SecureUpload` + `Files`):** arquivos validados por MIME real e `getimagesize()`, armazenados em `writable/uploads/` com nomes aleatórios e servidos mediante verificação de permissão.
* **Criptografia de Credenciais (`CryptoHelper`):** chaves de gateways e APIs armazenadas com **AES-256-CBC** + HMAC.
* **Fila de E-mails Co-Branded (`EmailQueueService`):** e-mails críticos (OTP, alertas 500, moderação) são salvos e entregues imediatamente; demais notificações entram na fila e são processadas a cada 1 minuto pelo container `maszkot-worker`.
* **Tratamento Global de Exceções (`MaszkotExceptionHandler`):** páginas personalizadas de Erro 404 e Erro 500 com código de protocolo (`MZ-YYYYMMDD-XXXXXX`).

---

## 🐳 Como Rodar Localmente (Docker)

### Pré-requisitos
* [Docker](https://www.docker.com/) e Docker Compose instalados.

### Passo a passo

```bash
# 1. Clone o repositório
git clone https://github.com/erickpreviato/maszkot.git
cd maszkot

# 2. Suba os containers (Web PHP 8.2/Apache, MySQL 8.0, smtp4dev e Worker Cron)
docker-compose up -d --build

# 3. Instale as dependências PHP (caso necessário)
docker-compose exec web composer install

# 4. Execute as migrations e carregue os dados iniciais de demonstração
docker-compose exec web php spark migrate
docker-compose exec web php spark db:seed DatabaseSeeder
```

### 🌐 Endereços Locais

| Serviço / Portal | URL |
| :--- | :--- |
| **Landing Page Comercial** | `http://localhost/` |
| **Mapa Público de Parceiros** | `http://localhost/mapa` |
| **Vitrine Exemplo (Pet Shop)** | `http://localhost/maszkot-petshop-centro` |
| **Vitrine Exemplo (Autônomo Domiciliar)** | `http://localhost/ana-pet-sitter-sp` |
| **Painel do Estabelecimento / Profissional** | `http://localhost/business/login` |
| **Portal do Tutor (App PWA)** | `http://localhost/meu-pet/login` |
| **Administração Global (Super Admin)** | `http://localhost/super-admin/login` |
| **Caixa de E-mails Local (`smtp4dev`)** | `http://localhost:5000` |

### 🔑 Credenciais de Demonstração (Seed)

| Perfil | E-mail | Senha |
| :--- | :--- | :--- |
| **Super Admin** | `admin@maszkot.com.br` | `123456` |
| **Dono / Estabelecimento** | `dono@petmaszkot.com.br` | `123456` |
| **Tutor (Cliente)** | `tutor@exemplo.com` | `123456` |

---

## ⚙️ Comandos CLI & Automação (Cron)

O projeto conta com comandos Spark prontos para agendamento em produção (no ambiente Docker, o serviço `maszkot-worker` já executa a fila de e-mails automaticamente a cada 60 segundos):

```bash
# Processar fila de e-mails pendentes (recomendado: cron a cada 1 minuto)
php spark maszkot:emails

# Disparar lembretes automáticos de retorno e vacinas vencendo (recomendado: cron diário às 09h)
php spark maszkot:reminders
```

Exemplo de `crontab` em produção:
```cron
* * * * * cd /var/www/html && php spark maszkot:emails >> /dev/null 2>&1
0 9 * * * cd /var/www/html && php spark maszkot:reminders >> /dev/null 2>&1
```

---

## 📱 API REST Mobile (`/api/v1`)

Pronta para integração com aplicativos móveis (autenticação via header `Authorization: Bearer <token>`):

| Método | Endpoint | Descrição |
| :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Autentica tutor e emite Bearer Token (hash SHA-256 em `api_tokens`) |
| `GET` | `/api/v1/explore` | Busca geográfica de parceiros (`?lat=&lng=&radius_km=&state=&segment=&business_type=&verified=1&q=`) |
| `GET/PUT/DELETE` | `/api/v1/me` | Consulta, atualiza ou anonimiza (LGPD) a conta do tutor |
| `GET/POST` | `/api/v1/pets` | Lista e cadastra pets no Passaporte Digital |
| `GET` | `/api/v1/pets/{id}/vaccines` | Lista vacinas de um pet |
| `GET` | `/api/v1/stores` | Lista estabelecimentos vinculados ao tutor |
| `GET` | `/api/v1/stores/{id}/timeline` | Linha do tempo de serviços e check-ins em uma loja |
| `GET` | `/api/v1/stores/{id}/bills` | Faturas e links de pagamento em uma loja |
| `POST` | `/api/v1/auth/logout` | Revoga o token atual |

---

## 📁 Estrutura do Repositório

```text
maszkot/
├── docker-compose.yml          # Serviços: web, db (MySQL 8), smtp4dev e worker (cron)
├── Dockerfile                  # PHP 8.2 + Apache + intl, pdo_mysql, mysqli, zip
├── docs/
│   └── requisitos.md           # Documento original de requisitos funcionais
└── src/                        # Aplicação CodeIgniter 4
    ├── app/
    │   ├── Commands/           # Comandos CLI (maszkot:emails, maszkot:reminders)
    │   ├── Config/             # Rotas, filtros, segurança e exceções
    │   ├── Controllers/        # Auth, Business, Client, Storefront, SuperAdmin, ApiTutor, Files, Webhooks
    │   ├── Database/
    │   │   ├── Migrations/     # Schema evolutivo completo (11 migrations)
    │   │   └── Seeds/          # DatabaseSeeder com planos, lojas, usuários e pets
    │   ├── Filters/            # SuperAdminFilter, BusinessFilter, ClientFilter, PermissionFilter, ApiAuthFilter
    │   ├── Libraries/          # AuthSession, Rbac, TenantHelper, EmailQueueService, ReviewModerator,
    │   │                       # ReminderEngine, PaymentGatewayService, SystemAlertService, TourService, etc.
    │   └── Views/              # Layouts, Auth, Landing, Business, Client, Storefront, SuperAdmin e Partials
    └── public/                 # Ponto de entrada, manifest.json, sw.js e identidade visual (img/)
```

---

## 📄 Licença

Este projeto está sob a licença **MIT**. Consulte o arquivo de licença ou o `composer.json` para mais detalhes.
