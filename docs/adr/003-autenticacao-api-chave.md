# ADR 003: Autenticação opcional da API via X-API-Key

## Status
Aceito

## Contexto
A API de licenças (validate_license, deactivate_license, heartbeat) era acessível por qualquer um que conhecesse a URL e os parâmetros, o que é inadequado para produção.

## Decisão
- Introduzir autenticação opcional via chave: variável de ambiente `API_SECRET_KEY`.
- Se `API_SECRET_KEY` estiver definida, todas as requisições à API devem enviar o header `X-API-Key` com o mesmo valor; comparação feita com `hash_equals()` para evitar timing attacks.
- Se `API_SECRET_KEY` não estiver definida ou estiver vazia, a API continua sem exiger chave (comportamento legado).
- Criar `includes/api_auth_helper.php` com a função `api_require_key_or_continue()`; incluí-la no início de cada endpoint da API (`validate_license.php`, `deactivate_license.php`, `heartbeat.php`). Em caso de chave inválida ou ausente, retornar 401 com corpo JSON padrão.

## Consequências
- Em produção, definir `API_SECRET_KEY` no `.env` e configurar os clientes (ex.: aplicação desktop) para enviar o header em todas as chamadas.
- Em desenvolvimento, é possível deixar a chave em branco para testes sem header.
- A documentação OpenAPI deve ser atualizada para descrever o security scheme `X-API-Key` (quando utilizado).
