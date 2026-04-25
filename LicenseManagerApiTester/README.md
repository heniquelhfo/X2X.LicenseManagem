# License Manager API Tester

Aplicação desktop em C# (Windows Forms) para testar os endpoints da API do **X2X License Manager**.

## Requisitos

- .NET 8.0 SDK (ou superior)
- Windows (WinForms)

## Como executar

1. Abra a pasta no terminal e compile/execute:
   ```bash
   cd LicenseManagerApiTester
   dotnet run
   ```
2. Ou abra `LicenseManagerApiTester.sln` no Visual Studio e pressione F5.

## Uso

1. **URL base da API**: No topo da janela, informe a URL base onde a API está publicada (ex.: `http://localhost/site/LicenseManager/api`). O valor padrão já aponta para um ambiente local típico.

2. **Abas**:
   - **Sistema - Health**: `GET health.php` — verifica se o serviço e o banco estão ativos.
   - **Validar Licença**: `POST validate_license.php` — envia `license_key` e `hardware_id`.
   - **Desativar Licença**: `POST deactivate_license.php` — envia `license_key` e `hardware_id`.
   - **Heartbeat**: `POST heartbeat.php` — envia `license_key` e `hardware_id`.
   - **Report Usage**: `POST report_usage.php` — envia `license_key`, `hardware_id` e opcionalmente `numero_usuarios_ativos` e `processos_incremento`.

3. **Resposta**: A área inferior exibe o código HTTP e o corpo da resposta (JSON formatado quando possível).

## Endpoints testados

| Método | Endpoint              | Descrição                          |
|--------|------------------------|------------------------------------|
| GET    | health.php             | Health check                       |
| POST   | validate_license.php   | Valida e ativa uma licença         |
| POST   | deactivate_license.php | Desativa uma ativação de licença   |
| POST   | heartbeat.php          | Sinal de vida (heartbeat)          |
| POST   | report_usage.php       | Reportar uso (heartbeat de uso)    |

As requisições POST usam `application/x-www-form-urlencoded`, compatível com a API PHP.
