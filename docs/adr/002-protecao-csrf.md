# ADR 002: Proteção CSRF em formulários e AJAX

## Status
Aceito

## Contexto
O README indicava ausência de proteção contra CSRF (Cross-Site Request Forgery) nos formulários e requisições AJAX, representando risco de ações não autorizadas em nome do usuário autenticado.

## Decisão
- Criar `includes/csrf_helper.php` com funções: `csrf_token()`, `csrf_field()`, `csrf_validate()`, `csrf_validate_or_fail()`.
- Token armazenado em sessão; formulários devem incluir um campo hidden com o token (`csrf_field()`).
- Para requisições AJAX (fetch/XHR), o token pode ser enviado no header `X-CSRF-Token` ou no corpo (POST) como `_csrf_token`.
- Incluir o helper nos headers do Admin e do Portal; adicionar meta tag `csrf-token` no `<head>` para uso em JavaScript.
- Em todas as ações que alteram estado (POST de formulários, handlers AJAX destrutivos), validar o token antes de processar; em caso de falha, retornar 403 ou mensagem de erro.

## Consequências
- Formulários de licenças (admin), desativação e renovação (portal) passam a incluir o token e a validá-lo no backend.
- Handlers AJAX como `enviar_notificacoes_handler.php`, `licenca_details_handler.php` (revogar) e `portal_licenca_details_handler.php` (desativar) validam o token.
- Requisições que não enviem o token correto são rejeitadas, reduzindo o risco de CSRF.
