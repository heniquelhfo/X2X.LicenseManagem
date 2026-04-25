# Melhorias e Desenvolvimentos — Modelos de Licença (X2X-DocProcessing)

Com base nos modelos de licenciamento **Anual**, **Mensal**, **Vitalícia**, **Por Usuário**, **Por Instância**, **Personalizada** e **Demonstração**, abaixo estão as melhorias e desenvolvimentos necessários para deixar o License Manager mais completo.

---

## 1. Modelagem de dados de licenças

### 1.1 Tipos de licença padronizados

| Situação atual | Melhoria |
|----------------|----------|
| `tipo_licenca` é VARCHAR livre no formulário | Criar tabela **TiposLicenca** (id, nome, descricao, slug) ou ENUM/catalogo fixo: **Anual**, **Mensal**, **Vitalícia**, **Por Usuário**, **Por Instância**, **Personalizada**, **Demonstração**. Associar cada licença a um tipo para relatórios e regras automáticas. |

### 1.2 Vigência e ciclo de vida

| Situação atual | Melhoria |
|----------------|----------|
| `data_inicio_validade` e `data_termino_validade` já existem | Manter; já atendem Anual, Mensal e Demonstração. |
| Vitalícia tratada só por ausência de data fim no portal | Incluir campo **`vitalicia`** (TINYINT) ou convenção clara: `data_termino_validade` NULL = vitalícia. Documentar e usar na API e no admin. |
| Nenhum controle de “assinatura” | Incluir **`status_assinatura`** (ex.: ativa, pendente_renovacao, cancelada, expirada) para licenças mensais/anuais, com atualização por job ou ações do admin. |

### 1.3 Versão de software (Vitalícia)

| Melhoria |
|----------|
| Para **Vitalícia** (“versão contratada”), incluir **`versao_software_associada`** (VARCHAR) na licença ou no produto, permitindo definir até qual versão o cliente tem direito (ex.: 1.x). Opcional: regra na API que valida versão do cliente vs. versão permitida. |

---

## 2. Controle de limites de uso

### 2.1 Por usuário

| Situação atual | Melhoria |
|----------------|----------|
| `numero_usuarios` existe na licença mas não é validado na API | Tratar como **limite de usuários**; na validação ou em endpoint dedicado, verificar se o número de usuários ativos reportado não excede o limite. |
| Nenhum reporte de uso pelo cliente | Criar endpoint de **“heartbeat de uso”** ou **“report_usage”** (ex.: `numero_usuarios_ativos`, `numero_sessoes`) para o sistema cliente (DocProcessing) enviar; o License Manager persiste e/ou valida contra `numero_usuarios`. |
| — | Opcional: faixas de usuários (ex.: 1–10, 11–50) com preço ou funcionalidades diferentes; pode exigir tabela de faixas por tipo de licença. |

### 2.2 Por instância

| Situação atual | Melhoria |
|----------------|----------|
| `numero_ativacoes_permitidas` controla “máquinas”/ativações | Manter; já cobre “por instância” em parte. |
| Não há vínculo a uma instalação específica | Adicionar **`identificador_instancia`** (ou `id_instancia`) na tabela **Ativacoes** ou na **Licencas**: o cliente envia esse ID na validação; a API verifica se a licença permite aquela instância (e se não excede limite de instâncias). |

### 2.3 Demonstração

| Melhoria |
|----------|
| Prazo de demo já coberto por `data_termino_validade`. | Se a demo tiver limite de **processos** ou **volume**, incluir campos como `limite_processos_demo` ou `limite_uso_demo` e um endpoint para o cliente reportar uso (ex.: processos executados); a API pode retornar “demo excedida” quando ultrapassar. |

---

## 3. Sistema de entitlement (módulos e funcionalidades)

### 3.1 Modelagem

| Situação atual | Melhoria |
|----------------|----------|
| Nenhum conceito de “módulos” ou “recursos” por licença | Criar tabela **Modulos** ou **Funcionalidades** (id, nome, codigo, descricao) — ex.: Captura, Workflow Designer, OCR, BPMN, Engines específicos. |
| — | Tabela **LicencaModulos** (licenca_id, modulo_id) ou campo **`recursos_habilitados`** (JSON) na licença com lista de códigos de módulos. Assim, **Personalizada** e **Demonstração** definem exatamente quais funcionalidades estão liberadas. |

### 3.2 API de validação

| Situação atual | Melhoria |
|----------------|----------|
| A API retorna apenas produto_nome, tipo_licenca, data_termino_validade, numero_usuarios | Estender o retorno (ex.: `data`) para incluir **`modulos_habilitados`** ou **`entitlements`** (lista de códigos/nomes de módulos ou recursos). O DocProcessing usa essa lista para habilitar/desabilitar telas e recursos. |

---

## 4. Assinaturas, renovações e expiração

### 4.1 Renovações

| Melhoria |
|----------|
| Fluxo de **renovação**: notificações (e-mail) quando a vigência estiver próxima do fim; opcionalmente, botão/link no portal para “solicitar renovação”. |
| Após renovação (manual ou futura integração), atualizar `data_termino_validade` e `status_licenca`/`status_assinatura`. |

### 4.2 Cancelamento (mensal)

| Melhoria |
|----------|
| Para licenças **Mensais**, permitir “cancelar assinatura”: atualizar `status_assinatura` para cancelada e, no fim do período já pago, considerar a licença expirada ou inativa. |

### 4.3 Expiração automática

| Situação atual | Melhoria |
|----------------|----------|
| Licença é marcada expirada na própria validação (LicenseService) quando `data_termino_validade` já passou | Incluir **job agendado** (cron) que periodicamente atualiza `status_licenca` (e `status_assinatura`) para “Expirada” quando `data_termino_validade < hoje`, mantendo o banco consistente mesmo sem novas validações. |

---

## 5. Interface administrativa

| Melhoria |
|----------|
| **Tipos de licença:** seleção a partir do catálogo (tabela ou lista fixa) em vez de texto livre. |
| **Vigência:** exibir e editar claramente início/fim; para vitalícia, indicar “Sem data de expiração” e não exigir data fim. |
| **Status de assinatura:** exibir e, se aplicável, permitir alterar (ativa, pendente_renovacao, cancelada, expirada). |
| **Módulos/funcionalidades:** na tela de licença (e lote), permitir marcar quais módulos estão habilitados (checkboxes ou multi-select). |
| **Limites:** campos explícitos para limite de usuários, limite de instâncias e, para demo, limite de processos/uso. |
| **Filtros e relatórios:** filtro por tipo de licença, status de assinatura, vigência; relatórios de licenças por tipo, expirações iminentes, uso de limites. |

---

## 6. Notificações

| Melhoria |
|----------|
| Além da notificação de **expiração iminente** já existente, incluir: confirmação de **renovação**, aviso de **cancelamento**, alerta quando o **uso** (usuários ou processos) se aproximar do limite. Configurável por tipo de licença ou globalmente. |

---

## 7. Integração com faturamento/CRM (visão de longo prazo)

| Melhoria |
|----------|
| Para cobrança recorrente (Mensal, Anual) e faturamento, considerar integração com sistema de faturamento ou CRM (ex.: webhook ao renovar, API para sincronizar status de pagamento). Pode ser uma fase posterior após a base de entitlement e limites estar estável. |

---

## Resumo por prioridade sugerida

| Prioridade | Itens |
|------------|--------|
| **Alta** | Tipos de licença padronizados; clarificar vitalícia (campo ou convenção); estender API de validação com `modulos_habilitados`/entitlements; tabela de módulos + associação à licença. |
| **Média** | Limite de usuários com validação e heartbeat de uso; identificador de instância na ativação/validação; status_assinatura; job de expiração automática; limites de demo (processos/volume). |
| **Baixa** | Renovação e cancelamento de assinatura; relatórios e dashboards por tipo e status; notificações adicionais; integração faturamento/CRM.

---

## Documentação relacionada

- **Precificação:** `docs/PRECIFICACAO.md` — precificação por produto, preços add-on por módulo, precificação de módulos por produto.
- **Licenciamento comercial:** `docs/LICENCIAMENTO_COMERCIAL.md` — impostos e encargos, manutenção evolutiva e suporte, relatório de valor por cliente.

Este documento pode ser usado como backlog para evoluir o License Manager de forma alinhada aos modelos do X2X-DocProcessing.

---

## Implementação realizada

As melhorias abaixo foram implementadas no sistema:

- **Tipos de licença:** Tabela `tipos_licenca` com catálogo (Anual, Mensal, Vitalícia, Por Usuário, Por Instância, Personalizada, Demonstração); admin usa o catálogo no formulário.
- **Vigência e ciclo de vida:** Campos `vitalicia`, `status_assinatura`, `versao_software_associada` em `Licencas`; exibição e edição no admin.
- **Limites:** `numero_usuarios` (limite por usuário), `numero_ativacoes_permitidas` (instâncias), `limite_processos_demo` e `uso_processos_demo`; validação na API.
- **Entitlement:** Tabelas `modulos` e `licenca_modulos`; API de validação retorna `modulos_habilitados`/`entitlements` em `data`.
- **API:** Parâmetros opcionais `identificador_instancia` e `numero_usuarios_ativos` em `validate_license.php`; novo endpoint `report_usage.php` para reportar uso (usuários ativos e/ou processos demo).
- **Expiração automática:** Script `cron/expirar_licencas.php` para marcar licenças expiradas (executar via cron).
- **Admin:** Filtros por tipo de licença e status de assinatura; seleção de módulos por licença; campos vitalícia, versão software, limite processos demo. **Módulos** são gerenciados em **Admin → Módulos** (CRUD com modal); o formulário de licenças usa os módulos cadastrados e oferece o link "Gerenciar módulos".
- **Notificações:** Bloco "Uso próximo do limite" na página de notificações (licenças com uso reportado ≥ 80% do limite de usuários).

**Como aplicar:** Executar uma vez o script `db/run_migration_modelos_licenca.php` (via navegador ou CLI) para criar tabelas e colunas. Agendar `cron/expirar_licencas.php` diariamente se desejar expiração automática.
