<?php
/**
 * Retorna os módulos disponíveis para um produto (para uso nas telas de licença).
 * GET produto_id (int). Resposta JSON: [{ id, codigo, nome }, ...]
 * Se o produto não tiver módulos associados em produto_modulos, retorna todos os módulos ativos (retrocompat).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../includes/db_connection.php';

header('Content-Type: application/json; charset=utf-8');

$produto_id = isset($_GET['produto_id']) ? (int) $_GET['produto_id'] : 0;
if ($produto_id <= 0) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT m.id, m.codigo, m.nome
        FROM produto_modulos pm
        JOIN modulos m ON m.id = pm.modulo_id AND m.ativo = 1
        WHERE pm.produto_id = :pid
        ORDER BY m.nome
    ");
    $stmt->execute(['pid' => $produto_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        // Retrocompat: se não há vínculos, retorna todos os módulos ativos
        $r = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome");
        $rows = $r ? $r->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    echo json_encode($rows);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao carregar módulos.']);
}
