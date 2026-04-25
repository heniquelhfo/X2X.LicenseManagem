<?php
/**
 * API: Reportar uso (heartbeat de uso)
 *
 * Parâmetros: license_key, hardware_id (obrigatórios),
 * numero_usuarios_ativos (opcional), processos_incremento (opcional),
 * volume_unidades (opcional, int > 0) — quota global do período (só se o período não tiver quotas por módulo).
 * volume_por_modulo (opcional, JSON objeto) — ex.: {"OCR":10,"DocProcessing.API":1}; obrigatório quando existem
 *   linhas em licenca_volume_periodo_modulo para o período ativo. Exige ativação ativa no HWID.
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/api_helper.php';
require_once __DIR__ . '/../includes/api_auth_helper.php';
require_once __DIR__ . '/../includes/api_rate_limit_helper.php';
require_once __DIR__ . '/../includes/LicenseRepository.php';
require_once __DIR__ . '/../includes/LicenseService.php';

api_require_key_or_continue();
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rate_limit = (int) (getenv('API_RATE_LIMIT') ?: 60);
api_rate_limit_check($pdo, $ip, $rate_limit, 60);

$response = [
    'status' => 'error',
    'message' => 'Requisição inválida.',
    'usage_reported' => false,
    'volume_consumed' => false,
    'volume_remaining_by_module' => null,
];

$license_key = trim($_REQUEST['license_key'] ?? '');
$hardware_id = trim($_REQUEST['hardware_id'] ?? '');
$numero_usuarios_ativos = isset($_REQUEST['numero_usuarios_ativos']) ? (int) $_REQUEST['numero_usuarios_ativos'] : null;
$processos_incremento = isset($_REQUEST['processos_incremento']) ? (int) $_REQUEST['processos_incremento'] : null;
$volume_unidades = isset($_REQUEST['volume_unidades']) ? (int) $_REQUEST['volume_unidades'] : 0;
$volume_por_modulo = null;
if (isset($_REQUEST['volume_por_modulo'])) {
    $rawVm = $_REQUEST['volume_por_modulo'];
    if (is_string($rawVm)) {
        $dec = json_decode($rawVm, true);
        if (is_array($dec)) {
            $volume_por_modulo = $dec;
        }
    } elseif (is_array($rawVm)) {
        $volume_por_modulo = $rawVm;
    }
}

if (empty($license_key) || empty($hardware_id)) {
    $response['message'] = 'license_key e hardware_id são obrigatórios.';
    http_response_code(400);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id FROM licencas WHERE codigo_licenca = :ck');
    $stmt->execute(['ck' => $license_key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $response['message'] = 'Licença não encontrada.';
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $licenca_id = (int) $row['id'];

    $repo = new LicenseRepository($pdo);
    $service = new LicenseService($repo);

    $pdo->beginTransaction();

    if ($volume_unidades > 0 || (!empty($volume_por_modulo) && is_array($volume_por_modulo))) {
        $vol = $service->reportVolumeConsumption($license_key, $hardware_id, $volume_unidades, $volume_por_modulo);
        $response['volume_consumed'] = !empty($vol['volume_consumed']);
        if (isset($vol['remaining'])) {
            $response['volume_remaining'] = $vol['remaining'];
        }
        if (!empty($vol['remaining_by_module']) && is_array($vol['remaining_by_module'])) {
            $response['volume_remaining_by_module'] = $vol['remaining_by_module'];
        }
        if ($vol['status'] !== 'success') {
            $pdo->rollBack();
            $response['message'] = $vol['message'];
            http_response_code(400);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $repo->updateUsageReport($licenca_id, $numero_usuarios_ativos, $processos_incremento);

    $pdo->commit();

    $response['status'] = 'success';
    $response['message'] = 'Uso reportado com sucesso.';
    $response['usage_reported'] = true;
    http_response_code(200);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('API report_usage: ' . $e->getMessage());
    $response['message'] = 'Erro ao registrar uso.';
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
