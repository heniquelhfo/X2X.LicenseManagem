<?php
/**
 * API Endpoint: Validar Licença
 *
 * Recebe um código de licença e um hardware_id, valida contra o banco de dados
 * e retorna um status em JSON. Utiliza LicenseService para regras de negócio.
 *
 * Parâmetros esperados (POST ou GET):
 * - license_key (string): O código da licença a ser validada.
 * - hardware_id (string): Um identificador único da máquina do cliente.
 * - identificador_instancia (string, opcional): ID da instância (licenças por instância).
 * - numero_usuarios_ativos (int, opcional): Para licenças por usuário; valida contra o limite.
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/api_helper.php';
require_once __DIR__ . '/../includes/api_auth_helper.php';
require_once __DIR__ . '/../includes/api_rate_limit_helper.php';
require_once __DIR__ . '/../includes/LicenseRepository.php';
require_once __DIR__ . '/../includes/LicenseService.php';
api_require_key_or_continue();
$ip_cliente = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rate_limit = (int) (getenv('API_RATE_LIMIT') ?: 60);
api_rate_limit_check($pdo, $ip_cliente, $rate_limit, 60);

$response = [
    'status' => 'error',
    'message' => 'Requisição inválida.',
    'license_status' => 'invalid',
    'data' => null
];

$license_key = trim($_REQUEST['license_key'] ?? '');
$hardware_id = trim($_REQUEST['hardware_id'] ?? '');
$identificador_instancia = trim($_REQUEST['identificador_instancia'] ?? '') ?: null;
$numero_usuarios_ativos = isset($_REQUEST['numero_usuarios_ativos']) ? (int) $_REQUEST['numero_usuarios_ativos'] : null;
$user_agent_cliente = $_SERVER['HTTP_USER_AGENT'] ?? null;
$metodo_http_req = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
$http_status_to_send = 200;

if (empty($license_key) || empty($hardware_id)) {
    $response['message'] = 'Código da licença e Hardware ID são obrigatórios.';
    $http_status_to_send = 400;
} else {
    try {
        $pdo->beginTransaction();
        $repo = new LicenseRepository($pdo);
        $service = new LicenseService($repo);
        $result = $service->validateAndActivate($license_key, $hardware_id, $ip_cliente ?? '', $numero_usuarios_ativos, $identificador_instancia);

        $response = array_merge($response, $result);
        if (!isset($response['data'])) {
            $response['data'] = null;
        }

        $commit = in_array($result['license_status'], ['valid', 'expired'], true);
        if ($commit) {
            $pdo->commit();
        } else {
            $pdo->rollBack();
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $response['status'] = 'error';
        $response['message'] = 'Erro no servidor ao validar a licença.';
        $response['license_status'] = 'server_error';
        $response['data'] = null;
        error_log("Erro API validate_license: " . $e->getMessage() . " | " . $e->getTraceAsString());
        $http_status_to_send = 500;
    }
}

if (function_exists('log_api_request') && isset($pdo)) {
    log_api_request(
        $pdo,
        $_SERVER['PHP_SELF'],
        $metodo_http_req,
        $_REQUEST,
        $ip_cliente,
        $user_agent_cliente,
        $http_status_to_send,
        $response,
        $license_key,
        $hardware_id,
        $response['license_status'],
        $response['message']
    );
}

http_response_code($http_status_to_send);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
