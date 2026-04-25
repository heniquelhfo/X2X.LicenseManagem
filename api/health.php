<?php
/**
 * API Endpoint: Health Check
 *
 * Retorna o status do serviço e da conexão com o banco (sem exigir autenticação).
 * Útil para monitoramento e load balancers.
 *
 * GET /api/health.php
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$status = 'ok';
$db_ok = false;
$message = 'Serviço em execução';

try {
    require_once __DIR__ . '/../includes/db_connection.php';
    if ($pdo && $pdo->query('SELECT 1')) {
        $db_ok = true;
    }
} catch (Throwable $e) {
    $status = 'error';
    $message = 'Falha na verificação';
    error_log('Health check DB: ' . $e->getMessage());
}

http_response_code($status === 'ok' ? 200 : 503);
echo json_encode([
    'status'       => $status,
    'message'      => $message,
    'database'     => $db_ok ? 'connected' : 'disconnected',
    'timestamp'    => date('c'),
    'version'      => '1.0'
], JSON_UNESCAPED_UNICODE);
