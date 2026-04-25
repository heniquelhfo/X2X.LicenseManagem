<?php
/**
 * API Endpoint: Desativar Licença
 *
 * Recebe um código de licença e um hardware_id para desativar uma ativação específica.
 * A reutilização do slot depende da flag 'api_permite_reutilizacao_slot' na licença.
 *
 * Parâmetros esperados (POST ou GET):
 * - license_key (string): O código da licença.
 * - hardware_id (string): O identificador único da máquina.
 * - (Opcional/Futuro: api_secret ou outro método de autenticação da API)
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/api_helper.php';
require_once __DIR__ . '/../includes/api_auth_helper.php';
require_once __DIR__ . '/../includes/api_rate_limit_helper.php';
api_require_key_or_continue();
$ip_origem = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$limite = (int) (getenv('API_RATE_LIMIT') ?: 60);
api_rate_limit_check($pdo, $ip_origem, $limite, 60);

$response = [
    'status' => 'error',
    'message' => 'Requisição inválida.',
    'deactivation_status' => 'failed'
];

$license_key = trim($_REQUEST['license_key'] ?? '');
$hardware_id = trim($_REQUEST['hardware_id'] ?? '');

if (empty($license_key) || empty($hardware_id)) {
    $response['message'] = 'Código da licença e Hardware ID são obrigatórios.';
    $http_status_code_for_log = 400;
    if (function_exists('log_api_request') && isset($pdo)) {
        log_api_request($pdo, 'deactivate_license.php', $_SERVER['REQUEST_METHOD'], $_REQUEST, $ip_origem, $_SERVER['HTTP_USER_AGENT'] ?? null, $http_status_code_for_log, $response, $license_key, $hardware_id, $response['deactivation_status'], $response['message']);
    }
    http_response_code($http_status_code_for_log);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$http_status_to_send = 200; // Padrão para respostas de lógica de negócio
try {
    $pdo->beginTransaction();

    // 1. Buscar a licença
    $stmt_lic = $pdo->prepare("SELECT id, api_permite_reutilizacao_slot, numero_ativacoes_permitidas FROM licencas WHERE codigo_licenca = :license_key");
    $stmt_lic->execute(['license_key' => $license_key]);
    $licenca = $stmt_lic->fetch(PDO::FETCH_ASSOC);

    if (!$licenca) {
        $response['message'] = 'Licença não encontrada.';
        $response['deactivation_status'] = 'license_not_found';
        $pdo->rollBack();
        // $http_status_to_send permanece 200, pois é um erro de lógica de negócio
    } else {
        // 2. Encontrar e desativar a ativação específica
        $stmt_deactivate = $pdo->prepare("UPDATE ativacoes SET ativa = 0, status_ativacao = 'inativa' 
                                          WHERE licenca_id = :licenca_id AND hardware_id = :hardware_id AND ativa = 1");
        $stmt_deactivate->execute(['licenca_id' => $licenca['id'], 'hardware_id' => $hardware_id]);
        if ($stmt_deactivate->rowCount() > 0) {
            // Ativação foi encontrada e marcada como inativa

            // 3. Reutilização do slot: api_permite_reutilizacao_slot = 1 → slot liberado; = 0 → slot consumido
            $permite_reuso = (int) ($licenca['api_permite_reutilizacao_slot'] ?? 0) === 1;
            if ($permite_reuso) {
                // Slot liberado: apenas atualizar contador de ativações realizadas
                $response['message'] = 'Licença desativada com sucesso. O slot está disponível para reutilização.';
            } else {
                // Slot consumido permanentemente: decrementar ativações permitidas
                $stmt_consume = $pdo->prepare("UPDATE licencas 
                    SET numero_ativacoes_permitidas = GREATEST(0, numero_ativacoes_permitidas - 1),
                        status_licenca = CASE WHEN (numero_ativacoes_permitidas - 1) <= 0 THEN 'Desativada' ELSE status_licenca END
                    WHERE id = :id");
                $stmt_consume->execute(['id' => $licenca['id']]);
                $response['message'] = 'Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.';
            }

            // Atualizar o contador de numero_ativacoes_realizadas
            $stmt_recount = $pdo->prepare("UPDATE licencas SET numero_ativacoes_realizadas = (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :lic_id AND ativa = 1) WHERE id = :id_lic_update");
            $stmt_recount->execute(['lic_id' => $licenca['id'], 'id_lic_update' => $licenca['id']]);
            
            // O código abaixo que você tinha para atualizar o status da licença para 'Pendente Ativação'
            // ao desativar parece incorreto. Uma desativação não deveria reverter o status da licença para pendente.
            // Vou comentar essa parte, pois a lógica acima já trata a contagem de ativações.
            /*
            $novo_status_licenca = 'Pendente Ativação'; 
            $stmt_recount = $pdo->prepare("UPDATE licencas SET numero_ativacoes_realizadas = 0, numero_ativacoes_permitidas = GREATEST(0, numero_ativacoes_permitidas - 1)
                                                status_licenca = :status_licenca, ultimo_heartbeat = NOW()
                                                WHERE id = :id");
            $stmt_recount->execute(['id' => $licenca['id'], 'status_licenca' => $novo_status_licenca]);
            */

            $response['status'] = 'success';
            $response['deactivation_status'] = 'deactivated';
            $pdo->commit();
        } else {
            // Nenhuma ativação ativa encontrada para esta licença e hardware_id
            $response['message'] = 'Nenhuma ativação ativa encontrada para esta licença e hardware ID.';
            $response['deactivation_status'] = 'not_active_on_hwid';
            $pdo->rollBack(); // Não houve alteração, mas por consistência
            // $http_status_to_send permanece 200
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['status'] = 'error';
    $response['message'] = 'Erro no servidor ao processar a desativação.';
    if (getenv('APP_ENV') === 'development') {
        $response['detailed_error'] = $e->getMessage();
    }
    $response['deactivation_status'] = 'server_error';
    error_log("API Deactivate Error: " . $e->getMessage() . " | " . $e->getTraceAsString());
    $http_status_to_send = 500; // Internal Server Error
}


// Determinar o código de status HTTP final com base no status da resposta
if ($http_status_to_send === 200 && $response['status'] === 'error' && $response['deactivation_status'] !== 'server_error') {
    // Para erros de lógica de licença (not_found, not_active_on_hwid, etc.), o status HTTP ainda é 200,
    // pois o servidor processou a requisição e está retornando um resultado de negócio.
    // A distinção do erro é feita no corpo JSON.
} elseif ($response['status'] === 'success') {
    $http_status_to_send = 200; // OK
}
// Se $http_status_to_send já foi definido como 400 (Bad Request) ou 500 (Internal Server Error), ele será mantido.

if (function_exists('log_api_request') && isset($pdo)) {
    log_api_request($pdo, 'deactivate_license.php', $_SERVER['REQUEST_METHOD'], $_REQUEST, $ip_origem, $_SERVER['HTTP_USER_AGENT'] ?? null, $http_status_to_send, $response, $license_key, $hardware_id, $response['deactivation_status'], $response['message']);
}

http_response_code($http_status_to_send);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>
