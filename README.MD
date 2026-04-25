# License Manager — Documentação

Documentação técnica e operacional do sistema **License Manager** (X2X). O sistema gerencia licenças de software: criação, validação e desativação, com painel administrativo e portal para clientes.

---

## 1. Visão geral do sistema

O License Manager é dividido em **três componentes**:

|----------------------------|----------|------------------------------------------------------------------------------------------|
| Componente                 | Caminho  | Descrição                                                                                |
|----------------------------|----------|------------------------------------------------------------------------------------------|
| **Painel Administrativo**  | /admin   | Interface para administradores: produtos, clientes, empresas, licenças, usuários e logs. |
| **Portal do Cliente**      | /portal  | Interface para clientes: licenças associadas, detalhes de ativação e perfil.             |
| **API**                    | /api     | Endpoints para validar, ativar, desativar e enviar heartbeat de licenças.                |
|----------------------------|----------|------------------------------------------------------------------------------------------|

### Papéis de usuário

- **Administrador** — Acesso total ao Painel Administrativo.
- **Cliente** — Acesso ao Portal do Cliente para suas próprias licenças e perfil.

---

## 2. Documentação técnica

### 2.1 Arquitetura

- **Frontend:** HTML gerado em PHP, Tailwind CSS, JavaScript (modais, AJAX).
- **Backend:** PHP processando requisições HTTP, acesso ao banco e respostas (HTML ou JSON).
- **Banco de dados:** MySQL.
- **Servidor:** Ambiente com PHP e MySQL (WAMP, LAMP, XAMPP, etc.).

---

### 2.2 Esquema do banco de dados

Principais tabelas:

#### Usuarios
Login de administradores e usuários do portal.

|-----------------------------------------|---------------------------|-----------------------------------------------|
| Campo                                   | Tipo                      | Descrição                                     |
|-----------------------------------------|---------------------------|-----------------------------------------------|
| id                                      | INT, PK, AI               |                                               |
| nome_usuario                            | VARCHAR                   | Login único                                   |
| email                                   | VARCHAR                   | E-mail (pode ser usado para login)            |
| nome_completo                           | VARCHAR                   |                                               |
| senha_hash                              | VARCHAR                   | Senha criptografada                           |
| tipo_usuario                            | ENUM('admin', 'cliente')  | Papel do usuário                              |
| cliente_id_associado                    | INT, FK                   | Clientes.id quando tipo = 'cliente'           |
| ativo                                   | TINYINT                   | 1 = ativo, 0 = inativo                        |
| data_criacao, data_atualizacao, etc.    | DATETIME                  |                                               |
|-----------------------------------------|---------------------------|-----------------------------------------------|

#### Clientes
Contatos (pessoas ou empresas).

|-----------------------------------------|---------------------------|-----------------------------------------------|
| Campo                                   | Tipo                      | Descrição                                     |
|-----------------------------------------|---------------------------|-----------------------------------------------|
| id                                      | INT, PK, AI               |                                               |
| nome_cliente                            | VARCHAR                   | Nome do contato                               |
| email_cliente                           | VARCHAR                   |                                               |
| telefone_cliente                        | VARCHAR                   |                                               |
| empresa_id                              | INT, FK                   | Empresas.id (opcional)                        |
| observacoes                             | TEXT                      |                                               |
| data_cadastro, data_atualizacao         | DATETIME                  |                                               |
|-----------------------------------------|---------------------------|-----------------------------------------------|

#### Empresas
Dados das empresas clientes.

|-----------------------------------------|------------------------------------------------------------------------------------|
| Campo                                   | Tipo                                                                               |
|-----------------------------------------|------------------------------------------------------------------------------------|
| id                                      | INT, PK, AI                                                                        |
| razao_social, nome_fantasia             | VARCHAR                                                                            |
| cnpj                                    | VARCHAR (sem máscara)                                                              |
| inscricao_estadual, inscricao_municipal | VARCHAR                                                                            |
| telefone_principal, email_principal     | VARCHAR                                                                            |
| endereco_*                              | VARCHAR (logradouro, numero, complemento, bairro, cidade, estado, cep)             |
| observacoes                             | TEXT                                                                               |
| data_cadastro, data_atualizacao         | DATETIME                                                                           |
|-----------------------------------------|------------------------------------------------------------------------------------|

#### Produtos
Produtos de software licenciados.

|-----------------------------------------|---------------------------|-----------------------------------------------|
| Campo                                   | Tipo                      | Descrição                                     |
|-----------------------------------------|---------------------------|-----------------------------------------------|
| id                                      | INT, PK, AI               |                                               |
| nome, versao                            | VARCHAR                   | Versão opcional                               |
| descricao                               | TEXT                      |                                               |
| ativo                                   | TINYINT                   | 1 = ativo, 0 = inativo                        |
| data_cadastro, data_atualizacao         | DATETIME                  |                                               |
|-----------------------------------------|---------------------------|-----------------------------------------------|

#### Licencas
Licenças geradas.

|-----------------------------------------|---------------------------|------------------------------------------------------------------|
| Campo                                   | Tipo                      | Descrição                                                        |
|-----------------------------------------|---------------------------|------------------------------------------------------------------|
| id                                      | INT, PK, AI               |                                                                  |
| produto_id, cliente_id                  | INT, FK                   |                                                                  |
| codigo_licenca                          | VARCHAR, UNIQUE           | Código único                                                     |
| tipo_licenca                            | VARCHAR                   | Anual, Vitalícia, Demonstração                                   |
| data_criacao                            | DATETIME                  |                                                                  |
| data_inicio_validade, data_termino_val. | DATE                      |                                                                  |
| status_licenca                          | VARCHAR                   | Pendente Ativação, Ativa, Expirada, Cancelada, Renovada, etc.    |
| numero_usuarios                         | INT                       | Usuários permitidos (se aplicável)                               |
| numero_ativacoes_permitidas             | INT                       | Máximo de ativações simultâneas                                  |
| numero_ativacoes_realizadas             | INT                       | Contador de ativações ativas                                     |
| observacoes                             | TEXT                      |                                                                  |
| api_permite_reutilizacao_slot           | TINYINT                   | 1 = desativação libera slot                                      |
| data_atualizacao, ultimo_heartbeat      | DATETIME                  |                                                                  |
|-----------------------------------------|---------------------------|------------------------------------------------------------------|

#### Ativacoes
Cada ativação de licença em uma máquina.

|-----------------------------------------|---------------------------|--------------------------------------------------|
| Campo                                   | Tipo                      | Descrição                                        |
|-----------------------------------------|---------------------------|--------------------------------------------------|
| id                                      | INT, PK, AI               |                                                  |
| licenca_id                              | INT, FK                   |                                                  |
| hardware_id                             | VARCHAR                   | Identificador da máquina                         |
| data_ativacao                           | DATETIME                  |                                                  |
| ip_ativacao                             | VARCHAR                   |                                                  |
| status_ativacao                         | VARCHAR                   | ativa, inativa_api, inativa_portal, revogada     |
| ultimo_heartbeat                        | DATETIME                  |                                                  |
| ativa                                   | TINYINT                   | 1 = ativa, 0 = inativa                           |
|-----------------------------------------|---------------------------|--------------------------------------------------|

Índice único sugerido: `(licenca_id, hardware_id)` ou `(licenca_id, hardware_id, ativa)` conforme a regra de negócio.

#### Configuracoes
Configurações globais (chave/valor).

|-----------------------------------------|---------------------------|
| Campo                                   | Tipo                      |
|-----------------------------------------|---------------------------|
| chave_config                            | VARCHAR, PK               |
| valor_config                            | TEXT                      |
|-----------------------------------------|---------------------------|

#### AdminAuditLogs
Ações realizadas no painel administrativo (quem, quando, o quê, detalhes em JSON).

#### ApiLogs
Registro de cada chamada à API (endpoint, método, IP, user_agent, parâmetros, resposta, status HTTP, etc.). Função unificada: `log_api_request()` em `api_helper.php`.

Para futuros endpoints de listagem, use o padrão de resposta paginada: `api_pagination_response($data, $total, $limit, $offset)` em `api_helper.php` (retorna `data` + `pagination` com total, limit, offset, page, total_pages).

---

### 2.3 Estrutura de código

```
api/              → Endpoints: validate_license.php, deactivate_license.php, heartbeat.php
admin/            → Painel administrativo (dashboard, produtos, clientes, empresas, licenças, etc.)
  ajax_handlers/   → Handlers AJAX (ex.: licenca_details_handler.php)
portal/           → Portal do cliente (dashboard, minhas_licencas, login, licenca_detalhes, etc.)
  ajax_handlers/   → Handlers AJAX (ex.: portal_licenca_details_handler.php)
includes/         → Código compartilhado
  db_connection.php, env_loader.php, config_helper.php  → Conexão e config
  csrf_helper.php, api_auth_helper.php                 → Segurança
  api_helper.php (log unificado), api_log_helper.php (inclui api_helper), audit_log_helper.php
  api_rate_limit_helper.php                            → Rate limiting por IP
  LicenseRepository.php, LicenseService.php            → Camada de domínio
  admin_header.php, admin_sidebar.php, portal_header.php, etc.
docs/             → Documentação: PRECIFICACAO.md, LICENCIAMENTO_COMERCIAL.md, MELHORIAS_MODELOS_LICENCA.md
docs/adr/         → Decisões arquiteturais (ADRs) em Markdown
assets/           → CSS, JS, fontes, imagens
```

---

### 2.4 Configuração

- **Variáveis de ambiente (`.env`):**  
  Copie `.env.example` para `.env` e preencha. Usadas: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT`, `DB_CHARSET`. Opcional: `API_SECRET_KEY` (se definida, a API exige o header `X-API-Key`). `API_RATE_LIMIT` define o máximo de requisições por IP por minuto na API (padrão 60). **Não commitar o arquivo `.env`.**  
  **Esqueci minha senha:** usa a tabela `Usuarios` (campos `token_redefinicao_senha`, `data_expiracao_token`) e as páginas `admin/esqueci_senha.php` e `admin/redefinir_senha.php`; o envio de e-mail usa as configurações SMTP da tabela **Configuracoes** (smtp_host, smtp_from_email, etc.).

- **`includes/db_connection.php`:**  
  Conexão MySQL via PDO; lê credenciais de `getenv()` após o carregamento do `.env` por `env_loader.php`.

- **`includes/config_helper.php`:**  
  Função `get_config_value()` para ler a tabela **Configuracoes**.

- **Tabela Configuracoes:**  
  Configurações editáveis no admin (nome da aplicação, e-mail de suporte, URL da API, dias para notificação de expiração, etc.).

- **Modelos de licença (tipos, entitlement, limites):**  
  Executar uma vez o script **`db/run_migration_modelos_licenca.php`** para criar as tabelas `tipos_licenca`, `modulos`, `licenca_modulos` e as novas colunas em `Licencas` e `Ativacoes` (status_assinatura, vitalicia, versao_software_associada, limite_processos_demo, identificador_instancia, etc.). A API de validação passa a retornar `modulos_habilitados`/`entitlements` em `data`; o endpoint **`api/report_usage.php`** permite reportar uso (usuários ativos e processos demo). O job **`cron/expirar_licencas.php`** pode ser agendado (cron) para expirar licenças automaticamente. Ver `docs/MELHORIAS_MODELOS_LICENCA.md`.

- **Precificação:**  
  Executar **`db/run_migration_precificacao.php`** para criar as tabelas `precificacao` (regras por produto + tipo de licença + faixa) e `modulo_precos` (valor add-on por módulo). No admin, **Precificação** permite: precificação por produto cadastrado; preços add-on por módulo; precificação de **módulos por produto** (para licença tipo Personalizada). Ver `docs/PRECIFICACAO.md`.

- **Licenciamento comercial (impostos, manutenção/suporte, relatório):**  
  Executar **`db/run_migration_licenciamento_comercial.php`** para criar `impostos_encargos`, `regras_comerciais` e `precificacao_modulo_produto`. No admin: **Impostos e encargos** (CRUD de impostos/encargos percentuais ou fixos); **Manutenção e suporte** (percentual sobre produto/licença conforme acordo comercial); **Relatório por cliente** (produto(s), licença(s) e valor por cliente, com valor de referência, módulos, impostos e manutenção/suporte). Ver `docs/LICENCIAMENTO_COMERCIAL.md`.

---

### 2.5 Dependências

|------------------|------------------------------------------------------------|
| Recurso          | Requisito                                                  |
|------------------|------------------------------------------------------------|
| PHP              | 7.4+ (recomendado 8.x)                                     |
| Extensões PHP    | pdo, pdo_mysql, session, json, filter                      |
| MySQL            | 5.7 ou 8.x                                                 |
| Composer         | phpmailer/phpmailer, vlucas/phpdotenv; dev: phpunit/phpunit |
| Frontend         | Tailwind CSS, Font Awesome, Chart.js (via CDN)             |
|------------------|------------------------------------------------------------|

---

### 2.6 Segurança

|------------------|------------------------------------------------------------------------------------|
| Aspecto          | Implementação                                                                      |
|------------------|------------------------------------------------------------------------------------|
| **Autenticação** | Sessões PHP; login com password_verify() contra senha_hash no banco.               |
| **Autorização**  | Verificação de tipo_usuario (admin/cliente) e, no portal, de cliente_id_associado. |
| **SQL Injection**| Prepared statements com PDO em todas as consultas com dados do usuário.            |
| **Entrada**      | trim(), htmlspecialchars(), filter_input().                                        |
| **Senhas**       | password_hash() (bcrypt).                                                          |
| **CSRF**         | csrf_helper.php: token em formulários; AJAX envia X-CSRF-Token ou _csrf_token.     |
| **XSS**          | htmlspecialchars() na saída de dados do usuário.                                   |
| **API**          | Se API_SECRET_KEY definida, endpoints exigem header X-API-Key; senão, API aberta.  |
| **Rate limiting**| Por IP na API (validate, deactivate, heartbeat); limite configurável por `API_RATE_LIMIT`. |
| **Logout**       | admin/logout.php e portal/logout.php limpam sessão e token CSRF; portal faz session_destroy(). |
|------------------|------------------------------------------------------------------------------------|

---

## 3. Documentação operacional

### 3.1 Instalação

**Pré-requisitos**

- Servidor web com PHP (Apache, Nginx).
- PHP 7.4+ com extensões: pdo, pdo_mysql, session, json, filter.
- MySQL 5.7+.
- Acesso a phpMyAdmin, DBeaver, MySQL Workbench ou similar.

**Servidor web**

- Apontar a raiz do projeto (pastas admin, portal, api, includes, assets) como document root ou configurar um virtual host.

**Banco de dados**

1. Criar banco (ex.: `license_manager_db`).
2. Criar usuário com permissão total nesse banco.
3. Executar scripts SQL para criar as tabelas (conforme esquema da seção 2.2).
4. Inserir usuário admin inicial em **Usuarios** (senha via `password_hash('sua_senha', PASSWORD_DEFAULT)`).
5. Inserir configurações padrão em **Configuracoes** (ou usar a tela de configurações no admin).

**Projeto PHP**

1. Copiar arquivos do projeto para o servidor.
2. Configurar credenciais do banco em `.env` (ou, sem .env, o fallback em `db_connection.php`).
3. Ajustar permissões de arquivos/pastas para o servidor web.

---

### 3.2 Painel administrativo

**URL:** `http://localhost/LicenseManager/admin/` (ou seu domínio).

- **Login:** Usuário com `tipo_usuario = 'admin'` na tabela Usuarios.
- **Dashboard:** Estatísticas, gráficos e últimos logs da API.
- **Produtos:** Listagem paginada; adicionar, editar, excluir (com confirmação).
- **Módulos:** CRUD de módulos (entitlements) dos produtos; utilizados nas licenças para definir recursos habilitados.
- **Licenças:** Filtros (código, produto, cliente, status, tipo, status assinatura), paginação; nova licença, lote, módulos habilitados, ver detalhes (modal com ativações e revogar), editar, excluir.
- **Clientes:** Listagem paginada; adicionar, editar, excluir; opção de criar usuário para o portal.
- **Solic. Renovação:** Gestão de solicitações de renovação de licenças pelos clientes.
- **Empresas:** Listagem paginada; adicionar, editar, excluir.
- **Notificações:** Licenças expirando, uso próximo do limite (usuários) e demais alertas.
- **Usuários:** Listagem de admins e clientes; adicionar, editar, excluir (não é possível excluir a si mesmo).
- **Logs da API:** Listagem com filtros e detalhes da requisição/resposta.
- **Logs de auditoria:** Ações dos admins com filtros e detalhes.
- **Precificação:** Precificação por produto (regras produto + tipo + faixa); preços add-on por módulo; precificação de módulos por produto (licença Personalizada).
- **Impostos e encargos:** CRUD de impostos e encargos aplicáveis (percentual ou valor fixo).
- **Manutenção e suporte:** Regras comerciais com percentual sobre produto/licença (manutenção evolutiva e suporte).
- **Relatório por cliente:** Produto(s), licença(s) e valor por cliente (valor ref., módulos, impostos, manut./suporte e total).
- **Configurações:** Nome da aplicação, e-mail, URL da API, dias para notificação, etc.
- **Meu perfil:** Alterar e-mail, nome e senha.

---

### 3.3 Portal do cliente

**URL:** `http://localhost/LicenseManager/portal/` (ou seu domínio).

- **Login:** Usuário com `tipo_usuario = 'cliente'` associado a um cliente.
- **Dashboard:** Resumo das licenças do cliente.
- **Minhas licenças:** Lista com filtros e link para detalhes; botão para solicitar renovação quando aplicável.
- **Detalhes da licença:** Dados da licença, ativações e opção de desativar ativação (se a licença permitir); solicitar renovação.
- **Meu perfil:** Ver/alterar dados de contato e senha.

---

### 3.4 API

**Base URL:** `http://localhost/LicenseManager/api/` (ou seu domínio).

Quando `API_SECRET_KEY` está definida, enviar o header: `X-API-Key: <valor>`. O endpoint **health.php** não exige autenticação.

#### health.php

- **Método:** GET  
- **Função:** Health check para monitoramento; verifica conexão com o banco. Retorna `status`, `database`, `timestamp`, `version`.  
- **Respostas:** 200 (OK) ou 503 (serviço/banco indisponível).

#### validate_license.php

- **Método:** GET ou POST  
- **Parâmetros:** `license_key` (string), `hardware_id` (string)  
- **Função:** Valida a licença; se ainda não ativa na máquina, cria ativação; se já ativa, atualiza heartbeat.

Respostas JSON (exemplos):

- Sucesso: `{"status":"success","message":"...","license_status":"valid","data":{...}}`
- Erros: `license_status` pode ser `not_found`, `expired`, `max_activations`, `inactive_product`, `revoked`, `server_error`, `invalid`.

Status HTTP: 200 (lógica de negócio), 400 (requisição inválida), 401 (não autorizado, quando API key exigida), 500 (erro interno).

#### deactivate_license.php

- **Método:** GET ou POST  
- **Parâmetros:** `license_key`, `hardware_id`  
- **Função:** Desativa a ativação naquela máquina; reutilização do slot conforme `api_permite_reutilizacao_slot`.

Respostas: `deactivation_status` — `deactivated`, `license_not_found`, `not_active_on_hwid`, `failed`, `server_error`.

#### heartbeat.php

- **Método:** GET ou POST  
- **Parâmetros:** `license_key`, `hardware_id`  
- **Função:** Atualiza `ultimo_heartbeat` da ativação e da licença.

Respostas: `heartbeat_status` — `received`, `activation_not_found`, `license_inactive`, `failed`.

---

### 3.5 Manutenção e troubleshooting

- **Backups:** Fazer backup regular do MySQL.
- **Logs:** Verificar logs do servidor web, PHP e tabelas ApiLogs e AdminAuditLogs.
- **Performance:** Índices adequados e, se necessário, cache.

**Erros comuns**
|----------------------------------------|------------------------------------------------------------------------------------|
| Sintoma                                | Ação                                                                               |
|----------------------------------------|------------------------------------------------------------------------------------|
| HTTP 500                               | Ver logs do servidor e do PHP (banco, sintaxe PHP).                                |
| Erro de conexão com o banco            | Conferir `.env` ou `db_connection.php` e se o MySQL está ativo.                    |
| Redirecionamento inesperado para login | Verificar sessão e checagens em `admin_header.php` / `portal_header.php`.          |
| SQL 1265 (Data truncated)              | Aumentar tamanho da coluna (ex.: `ALTER TABLE ... MODIFY COLUMN ... VARCHAR(n);`). |
| SQL 1062 (Duplicate entry)             | Verificar índices UNIQUE e dados duplicados; ajustar regra ou dados.               |
|----------------------------------------|------------------------------------------------------------------------------------|

---

## 4. Melhorias e boas práticas

- **Login admin:** Aceita **e-mail ou nome de usuário**; formulário protegido com **CSRF**.
- **Login portal:** Formulário protegido com **CSRF**.
- **Desativação de licença:** A lógica de `api_permite_reutilizacao_slot` está correta: 1 = slot liberado ao desativar; 0 = slot consumido. Detalhes de erro da API só são retornados quando `APP_ENV=development`.
- **Health check:** Use `GET /api/health.php` para monitoramento e load balancers (sem autenticação).

---

## 5. Conclusão

O License Manager permite gerenciar licenças de software via painel web (admin e cliente) e API. Esta documentação cobre a estrutura, a configuração, a segurança e o uso operacional. Em produção, utilize sempre `.env` para credenciais e defina `API_SECRET_KEY` para a API.
