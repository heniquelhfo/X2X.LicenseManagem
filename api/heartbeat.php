<?php
/**
 * API Endpoint: Heartbeat da Licença
 *
 * Recebe um código de licença e um hardware_id para registrar um "sinal de vida"
 * de uma ativação existente.
 *
 * Parâmetros esperados (POST ou GET):
 * - license_key (string): O código da licença.
 * - hardware_id (string): Um identificador único da máquina do cliente.
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/api_helper.php';
require_once __DIR__ . '/../includes/api_auth_helper.php';
require_once __DIR__ . '/../includes/api_rate_limit_helper.php';
api_require_key_or_continue();
$ip_cliente = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rate_limit = (int) (getenv('API_RATE_LIMIT') ?: 60);
api_rate_limit_check($pdo, $ip_cliente, $rate_limit, 60);

$response = [
    'status' => 'error',
    'message' => 'Requisição de heartbeat inválida.',
    'heartbeat_status' => 'failed' // 'received', 'activation_not_found', 'license_inactive'
];

$license_key = trim($_REQUEST['license_key'] ?? '');
$hardware_id = trim($_REQUEST['hardware_id'] ?? '');
$ip_cliente = $_SERVER['REMOTE_ADDR'] ?? null;
$user_agent_cliente = $_SERVER['HTTP_USER_AGENT'] ?? null;
$metodo_http_req = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';

if (empty($license_key) || empty($hardware_id)) {
    $response['message'] = 'Código da licença e Hardware ID são obrigatórios para o heartbeat.';
    log_api_request($pdo, $_SERVER['PHP_SELF'], $metodo_http_req, $_REQUEST, $ip_cliente, $user_agent_cliente, 400, $response, $license_key, $hardware_id, $response['heartbeat_status'], $response['message']);
    http_response_code(400); echo json_encode($response); exit;
}

try {
    // 1. Buscar a ativação e a licença associada
    $sql_check = "SELECT a.id as ativacao_id, a.status_ativacao, 
                         l.id as licenca_id, l.status_licenca, p.ativo as produto_ativo
                  FROM ativacoes a
                  JOIN licencas l ON a.licenca_id = l.id
                  JOIN produtos p ON l.produto_id = p.id
                  WHERE l.codigo_licenca = :license_key AND a.hardware_id = :hardware_id";
    
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute(['license_key' => $license_key, 'hardware_id' => $hardware_id]);
    $ativacao_info = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if (!$ativacao_info) {
        $response['message'] = 'Ativação não encontrada para esta licença e hardware ID.';
        $response['heartbeat_status'] = 'activation_not_found';
        log_api_request($pdo, $_SERVER['PHP_SELF'], $metodo_http_req, $_REQUEST, $ip_cliente, $user_agent_cliente, 200, $response, $license_key, $hardware_id, $response['heartbeat_status'], $response['message']);
        http_response_code(200); echo json_encode($response); exit;
    }

    // 2. Verificar se a ativação, a licença e o produto estão ativos/válidos
    if ($ativacao_info['status_ativacao'] !== 'ativa' || 
        !in_array($ativacao_info['status_licenca'], ['Ativa', 'Renovada']) || // Permitir heartbeat para licenças ativas ou renovadas
        !$ativacao_info['produto_ativo']) {
        
        //$response['message'] = 'Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.';
        $response['message'] = 'Heartbeat não aceito. A ativação, licença ou produto está em um estado válido/ativo.';
        $response['heartbeat_status'] = 'license_inactive'; // Ou um status mais específico
        log_api_request($pdo, $_SERVER['PHP_SELF'], $metodo_http_req, $_REQUEST, $ip_cliente, $user_agent_cliente, 200, $response, $license_key, $hardware_id, $response['heartbeat_status'], $response['message']);
        http_response_code(200); echo json_encode($response); exit;
    }

    // 3. Se tudo ok, atualizar os timestamps de heartbeat
    $pdo->beginTransaction();

    $stmt_update_ativ = $pdo->prepare("UPDATE ativacoes SET ultimo_heartbeat = NOW() WHERE id = :ativacao_id");
    $stmt_update_ativ->execute(['ativacao_id' => $ativacao_info['ativacao_id']]);

    $stmt_update_lic = $pdo->prepare("UPDATE licencas SET ultimo_heartbeat = NOW() WHERE id = :licenca_id");
    $stmt_update_lic->execute(['licenca_id' => $ativacao_info['licenca_id']]);

    $pdo->commit();

    $response['status'] = 'success';
    $response['message'] = 'Heartbeat recebido com sucesso.';
    $response['heartbeat_status'] = 'received';

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $response['message'] = 'Erro no servidor ao processar o heartbeat.';
    error_log("Erro API heartbeat: " . $e->getMessage());
}

log_api_request($pdo, $_SERVER['PHP_SELF'], $metodo_http_req, $_REQUEST, $ip_cliente, $user_agent_cliente, ($response['status'] === 'success' ? 200 : 500), $response, $license_key, $hardware_id, $response['heartbeat_status'], $response['message']);
http_response_code(($response['status'] === 'success' ? 200 : 500));
echo json_encode($response);
?>