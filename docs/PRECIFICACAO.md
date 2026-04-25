# Precificação no License Manager

## Objetivo

Permitir configurar preços de forma parametrizável por **produto**, **tipo de licença**, **faixa de usuários** (opcional) e **módulos** (add-ons), para uso como referência comercial, relatórios e futura integração com faturamento.

## Modelo de dados

### Tabela `precificacao`

Regras de preço por produto e tipo de licença, com opção de faixa (ex.: 1–10 usuários).

| Campo            | Tipo            | Descrição |
|------------------|-----------------|-----------|
| id               | INT, PK, AI     |           |
| produto_id       | BIGINT, FK      | Produto ao qual se aplica o preço |
| tipo_licenca_id  | INT, FK, NULL   | Tipo (Anual, Mensal, etc.); NULL = genérico |
| nome_faixa       | VARCHAR(100)    | Ex.: "1-10 usuários", "11-50 usuários"; vazio = base |
| valor            | DECIMAL(12,2)   | Valor do preço |
| moeda            | CHAR(3)         | BRL, USD, etc. |
| periodicidade    | VARCHAR(20)     | anual, mensal, unico, por_usuario, por_instancia |
| ativo            | TINYINT(1)      | 1 = ativo |
| observacoes      | TEXT            | Opcional |
| data_criacao     | TIMESTAMP       |           |
| data_atualizacao | TIMESTAMP       |           |

### Tabela `modulo_precos`

Preço add-on por módulo (opcional): valor adicional quando o módulo é habilitado na licença.

| Campo   | Tipo          | Descrição |
|---------|---------------|-----------|
| id      | INT, PK, AI   |           |
| modulo_id | INT, FK     | Módulo (entitlement) |
| valor   | DECIMAL(12,2) | Valor add-on |
| moeda   | CHAR(3)       | BRL, USD |
| periodicidade | VARCHAR(20) | anual, mensal, unico |
| ativo   | TINYINT(1)    | 1 = ativo |

## Uso

- **Admin → Precificação:** CRUD de regras (produto + tipo + faixa + valor) e de preços por módulo.
- **Referência:** Ao criar/editar licença, o sistema pode exibir uma “sugestão de preço” com base em produto, tipo e módulos (futuro).
- **Integração:** Os valores ficam disponíveis para relatórios, exportação ou API, e para futura integração com sistema de faturamento/CRM.

## Moeda e periodicidade

- **Moeda:** Configurável por regra (BRL, USD, etc.); exibição formatada no admin.
- **Periodicidade:** Reflete a forma de cobrança (anual, mensal, único, por usuário, por instância), alinhada aos tipos de licença.

### Tabela `precificacao_modulo_produto`

Preço do módulo **por produto** — utilizado no cálculo de licenças do tipo **Personalizada**.

| Campo         | Tipo          | Descrição |
|---------------|---------------|-----------|
| id            | INT, PK, AI   |           |
| produto_id    | BIGINT, FK     | Produto |
| modulo_id     | INT, FK        | Módulo |
| valor         | DECIMAL(12,2)  | Valor para este produto+módulo |
| moeda         | CHAR(3)       | BRL, USD |
| periodicidade | VARCHAR(20)   | anual, mensal, unico |
| ativo         | TINYINT(1)    | 1 = ativo |

Criada pela migration `db/run_migration_licenciamento_comercial.php`.

## Implementação

- **Migration:** Executar `db/run_migration_precificacao.php` (ou o SQL em `db/migration_precificacao.sql`) para criar as tabelas. Recomenda-se ter executado antes `db/run_migration_modelos_licenca.php` (produtos, tipos_licenca, modulos).
- **Migration comercial:** Executar `db/run_migration_licenciamento_comercial.php` para criar `impostos_encargos`, `regras_comerciais` e `precificacao_modulo_produto`.
- **Admin:**  
  - **Precificação** — Precificação por produto cadastrado (regras produto + tipo + faixa); preços add-on por módulo; precificação de módulos por produto (licença Personalizada).  
  - **Impostos e encargos** — CRUD de impostos/encargos (percentual ou fixo).  
  - **Manutenção e suporte** — CRUD de regras comerciais (percentual sobre produto/licença).  
  - **Relatório por cliente** — Produto(s), licença(s) e valor por cliente (valor ref. + módulos + impostos + manut./suporte).
