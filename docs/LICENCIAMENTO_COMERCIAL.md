# Licenciamento comercial: impostos, manutenção/suporte e relatório

## Visão geral

Conjunto de telas e regras para suportar o licenciamento comercial: precificação por produto e por módulo por produto, impostos/encargos aplicáveis, percentuais de manutenção evolutiva e suporte, e relatório de valor por cliente.

## Telas

| Tela | Descrição |
|------|-----------|
| **Precificação** | Precificação por produto (regras produto + tipo de licença + faixa); preços add-on por módulo; precificação de **módulos por produto** (para licença tipo Personalizada). |
| **Impostos e encargos** | Cadastro de impostos e encargos (tipo percentual ou valor fixo), com sigla (ex.: ISS, PIS), aplicabilidade (geral, produto, licença, módulo) e ordem de exibição. |
| **Manutenção e suporte** | Regras comerciais com percentual sobre base (produto ou licença): manutenção evolutiva e suporte, conforme acordo comercial. |
| **Relatório por cliente** | Relatório que lista, por cliente, as licenças com produto, código, validade, valor de referência (precificação), valor de módulos (precificação módulo por produto), impostos/encargos e manutenção/suporte aplicados, e total. Filtro opcional por cliente. |

## Modelo de dados (migration)

Script: **`db/run_migration_licenciamento_comercial.php`**

- **impostos_encargos** — nome, sigla, tipo (percentual/fixo), valor, moeda (se fixo), aplicavel_a, ativo, ordem_exibicao.
- **regras_comerciais** — nome, tipo (manutencao_evolutiva, suporte), percentual, aplicavel_a (produto, licenca, geral), ativo.
- **precificacao_modulo_produto** — produto_id, modulo_id, valor, moeda, periodicidade, ativo (UK produto_id + modulo_id).

Pré-requisito: tabelas `produtos` e `modulos` (executar antes `db/run_migration_modelos_licenca.php`).

## Cálculo no relatório

Para cada licença do cliente:

1. **Valor de referência:** primeira regra em `precificacao` que coincida com produto e, se existir, tipo de licença da licença.
2. **Valor módulos:** soma dos valores em `precificacao_modulo_produto` para o produto da licença e os módulos vinculados à licença em `licenca_modulos`.
3. **Base:** valor ref. + valor módulos.
4. **Impostos/encargos:** soma dos percentuais ativos em `impostos_encargos` (tipo percentual) aplicada sobre a base.
5. **Manutenção/suporte:** soma dos percentuais ativos em `regras_comerciais` aplicada sobre a base.
6. **Total da licença:** base + impostos + manutenção/suporte.

O total do cliente é a soma dos totais de todas as suas licenças.
