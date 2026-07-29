# Documento de Requisitos de Software (DRS)

**Projeto:** Maszkot – Sistema de Gestão Integrada para Estabelecimentos Pets

**Tecnologias:** PHP 8.x | CodeIgniter 4 | MySQL 8.0 | Bootstrap 5 | AdminLTE 3

---

## 1. Arquitetura Geral e Estrutura de Rotas (URLs)

Como o sistema possui três personas completamente distintas, a melhor prática de arquitetura e segurança é separar os ambientes por subdomínios ou rotas base perfeitamente isoladas, utilizando o sistema de **Filters (Middlewares)** do CodeIgniter 4 para controle de sessão.

### 1.1 Portais de Acesso

* **Painel Administrativo Geral (SaaS Admin):** `admin.maszkot.com.br` ou `/super-admin`
* *Foco:* Gestão da plataforma, planos, faturamento dos estabelecimentos e suporte.


* **Painel do Estabelecimento (Tenant/Business):** `app.maszkot.com.br` ou `/business`
* *Foco:* Operação diária, cadastro de pets, controle de serviços, funcionários e faturamento.


* **Portal do Cliente Final (Tutor/Client):** `cliente.maszkot.com.br` ou `/meu-pet`
* *Foco:* Visualização de histórico, carteira de vacinação digital e consumo de serviços.



---

## 2. Requisitos Funcionais (RF)

### 2.1 Painel do Administrador Geral (Super Admin)

* **RF001 - Dashboard Geral:** Gráficos de Receita Recorrente Mensal (MRR), Churn Rate, quantidade de novos estabelecimentos cadastrados por mês e status dos servidores.
* **RF002 - Gestão de Estabelecimentos (Tenants):** CRUD (Criar, Ler, Atualizar e Deletar) de parceiros. Opção de bloquear/desativar um estabelecimento por inadimplência.
* **RF003 - Gestão de Planos e Assinaturas:** Criação de planos de assinatura para os estabelecimentos (ex: Plano Básico, Intermediário, Pro) com limites de cadastros (ex: até 100 pets, usuários ilimitados).
* **RF004 - Relatório Financeiro Global:** Visão do quanto a plataforma está faturando com as mensalidades dos estabelecimentos.

### 2.2 Painel do Estabelecimento (Dono/Funcionários)

* **RF005 - Controle de Acessos (RBAC):** O dono do estabelecimento pode cadastrar seus funcionários e atribuir papéis (ex: Recepcionista, Veterinário, Adestrador), limitando o que cada um pode ver/editar.
* **RF006 - Catálogo de Serviços Customizado:** Cadastro de serviços (Ex: Banho e Tosa, Diária de Hotel, Creche avulsa, Consulta) com definição de preços, tempo estimado e recorrência.
* **RF007 - Gestão de Clientes e Pets:** Vínculo do tutor com o pet. Cadastro detalhado do pet: raça, porte, temperamento, restrições médicas, alergias e foto.
* **RF008 - Lançamento de Serviços (Cobrança Avulsa vs. Mensal):**
* *Avulsa:* Lançamento e fechamento de caixa imediato.
* *Mensal (Pós-paga/Pretendida):* Lançamento de serviços consumidos ao longo do mês em uma "comanda aberta" do cliente, gerando uma fatura consolidada no fechamento do ciclo.


* **RF009 - Controle de Check-in/Check-out (Hotel e Creche):** Tela de monitoramento em tempo real de quais pets estão no estabelecimento hoje, horário de entrada e saída.

### 2.3 Portal do Cliente (Tutor)

* **RF010 - Seleção Dynamic Layout (Multi-estabelecimento):** Caso o cliente utilize o "Hotel A" e o "Petshop B", ao logar, o sistema exibe um *Dropdown* ou *Modal* inicial com AdminLTE: *"Qual estabelecimento deseja interagir agora?"*. A troca pode ser feita via menu superior a qualquer momento.
* **RF011 - Gestão do Perfil do Pet:** Alteração de dados do pet e upload da foto de perfil.
* **RF012 - Carteira de Vacinação Digital:** Upload de comprovantes de vacinas. O tutor visualiza o status (Em dia / Expirada / Próxima do vencimento).
* **RF013 - Linha do Tempo de Consumo (Transparência):** Uma *Timeline* (recurso nativo do AdminLTE) onde o cliente vê exatamente o que aconteceu:
> **Exemplo:** *12/05/2026 - 14:00 | Banho e Tosa realizado por Funcionário X.* > **Exemplo:** *15/05/2026 - 08:00 | Check-in na Creche efetuado.*



---

## 3. Sugestões de Recursos Inovadores (Diferenciais de Mercado)

Para tornar o seu SaaS altamente competitivo e atraente, recomendo adicionar as seguintes funcionalidades:

### 3.1 Módulo Whitelabel de Notificações via WhatsApp (Integração API)

Substitua o tradicional e ignorado e-mail por alertas automáticos no WhatsApp do cliente final (usando APIs como Z-API ou Evolution API):

* Notificação de Check-in/Check-out do pet.
* Lembrete de vacina vencendo em 7 dias.
* Envio automático da fatura PDF do mês.

### 3.2 Chatbot de Autoatendimento para o Estabelecimento

Um chatbot integrado à página de agendamentos de cada estabelecimento. O tutor pode perguntar pelo WhatsApp ou site: *"Tem vaga para hotel amanhã?"* ou *"Qual o valor do banho para um Golden?"*. O sistema consulta o banco de dados MySQL e responde automaticamente.

### 3.3 Relatórios Inteligentes Sugeridos

#### Para o Estabelecimento:

* **Relatório de Ocupação de Hotel/Creche:** Gráfico de linhas mostrando a sazonalidade (quais meses/dias da semana o hotel fica mais cheio) para ajudar na precificação dinâmica.
* **Relatório de Inadimplência e Faturamento Consolidado:** Listagem de faturas mensais em aberto, vencidas e pagas de clientes.
* **Ranking de Serviços mais Lucrativos:** Gráfico de pizza que define qual serviço gera mais receita e qual tem maior volume.

#### Para o Cliente Final:

* **Extrato Anual de Gastos com o Pet:** Gráficos que ajudam o tutor a entender o quanto ele investe no bem-estar do pet por categoria (saúde, estética, hospedagem).

---

## 4. Requisitos Não-Funcionais (RNF)

* **RNF001 - Segurança e Isolamento de Dados (Multi-tenancy):** Utilizar a estratégia de *Shared Database, Separate Schemas* ou *Column Discriminator* (`tenant_id` em todas as tabelas). Cada query executada pelo CodeIgniter deve obrigatoriamente injetar o ID do estabelecimento logado para evitar vazamento de dados entre empresas.
* **RNF002 - Desempenho:** Utilizar índices nas tabelas do MySQL, principalmente nas chaves estrangeiras (`tenant_id`, `client_id`, `pet_id`).
* **RNF003 - Design Responsivo:** O portal do cliente e do estabelecimento devem ser 100% responsivos (Mobile-Friendly), aproveitando os componentes do Bootstrap 5 adaptados no AdminLTE, já que os donos de petshop e tutores usam majoritariamente celulares.
* **RNF004 - Armazenamento Seguro:** As imagens dos pets e arquivos de carteirinha de vacinação devem ser armazenados em um *Object Storage* (como AWS S3 ou DigitalOcean Spaces), salvando apenas o caminho/URL no banco MySQL, evitando sobrecarregar o servidor do CodeIgniter.
* **RNF005 - URLs amigáveis** Configurar codeigniter para utilizar urls amigáveis.

---

## 5. Modelagem Conceitual do Banco de Dados (Principais Entidades)

Para apoiar os desenvolvedores, segue o escopo das tabelas essenciais no MySQL:

```text
+------------------+       +------------------+       +------------------+
|     tenants      |       |      users       |       |     services     |
+------------------+       +------------------+       +------------------+
| id (PK)          |       | id (PK)          |       | id (PK)          |
| company_name     |       | tenant_id (FK)   |       | tenant_id (FK)   |
| cnpj / cpf       |       | name             |       | service_name     |
| status (active..) |       | email            |       | price            |
+------------------+       | password         |       | type (daily/unit)|
                           | role (admin/emp) |       +------------------+
                           +------------------+

```

*(Nota: Os clientes finais ficam salvos em uma tabela centralizada de `clients`, e a tabela `client_tenants` faz o mapeamento N:N para permitir que um cliente pertença a múltiplos estabelecimentos).*

---

## 6. Próximos Passos Recomendados

1. **Prototipagem:** Utilize as páginas de exemplo do próprio **AdminLTE** para desenhar visualmente a *Timeline de Serviços* do cliente e a *Tela de Check-in* do estabelecimento.
2. **MVP (Mínimo Produto Viável):** Foque primeiro no fluxo principal: Cadastro do estabelecimento -> Cadastro do Pet -> Lançamento de Serviço Avulso -> Visualização no painel do Cliente. Deixe o Chatbot e o Whitelabel para a versão 1.1 do sistema.

Essa estrutura técnica garante que sua aplicação feita em CodeIgniter 4 seja modular, segura e escalável à medida que centenas de novos petshops entrarem na plataforma.