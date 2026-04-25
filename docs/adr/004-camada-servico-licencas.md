# ADR 004: Camada de serviço e repositório para licenças

## Status
Aceito

## Contexto
A lógica de validação e ativação de licenças estava toda no endpoint `api/validate_license.php`, com SQL e regras de negócio misturados, dificultando testes e reutilização (ex.: uso futuro pelo admin ou portal).

## Decisão
- Criar `includes/LicenseRepository.php`: classe que encapsula o acesso a dados de licenças e ativações (buscar por código, por código+hwid, contar ativações, criar ativação, atualizar heartbeat, etc.).
- Criar `includes/LicenseService.php`: classe que implementa a regra de negócio “validar e ativar licença” (validações de produto ativo, status, expiração, limite de ativações; decisão de nova ativação ou apenas heartbeat), utilizando o repositório.
- O endpoint `validate_license.php` passa a instanciar o repositório e o serviço, abre transação, chama o serviço e faz commit/rollback conforme o resultado; a resposta JSON e o log continuam no endpoint.

## Consequências
- Regras de negócio concentradas no serviço, facilitando testes unitários e evolução.
- Persistência isolada no repositório; outros endpoints (ex.: deactivate, heartbeat) podem ser refatorados no futuro para usar o mesmo repositório/serviço.
- O restante do sistema (admin, portal) continua usando SQL direto por enquanto; a migração pode ser gradual.
