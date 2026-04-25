# ADR 001: Configuração via variáveis de ambiente (.env)

## Status
Aceito

## Contexto
As credenciais do banco de dados e outras configurações sensíveis estavam hardcoded em `includes/db_connection.php`, o que é inseguro para produção e dificulta diferentes ambientes (desenvolvimento, homologação, produção).

## Decisão
- Introduzir suporte a variáveis de ambiente via arquivo `.env` na raiz do projeto.
- Usar a biblioteca `vlucas/phpdotenv` para carregar o `.env`; manter um fallback com parser simples caso a biblioteca não esteja instalada.
- O arquivo `includes/db_connection.php` passa a ler `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT`, `DB_CHARSET` de `getenv()`, com fallback para valores padrão quando a variável não estiver definida (compatibilidade com instalações antigas sem .env).
- Criar `.env.example` com todas as chaves documentadas; o arquivo `.env` real deve ser ignorado pelo Git (`.gitignore`).

## Consequências
- Em produção, basta criar um `.env` (a partir do `.env.example`) com os valores corretos, sem expor credenciais no repositório.
- Instalações existentes sem `.env` continuam funcionando com os fallbacks.
- Novas configurações (ex.: `API_SECRET_KEY`) podem ser adicionadas ao `.env.example` e utilizadas no código.
