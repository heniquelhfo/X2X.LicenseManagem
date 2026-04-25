<?php
/**
 * AJAX Handler para buscar detalhes de uma licença e suas ativações.
 * Também lida com a revogação de ativações.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

require_once __DIR__ . '/../../includes/db_connection.php';
require_once __DIR__ . '/../../includes/audit_log_helper.php';
require_once __DIR__ . '/../../includes/csrf_helper.php';

// Validação CSRF para requisições que alteram estado (revogar)
if (isset($_GET['acao']) && $_GET['acao'] === 'revogar_ativacao') {
    // Para GET com ação destrutiva, validar token enviado via header X-CSRF-Token
    if (!csrf_validate()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token de segurança inválido. Recarregue a página.']);
        exit;
    }
}

// Função para enviar resposta JSON e terminar o script
function json_response($status, $data = []) {
    $data['status'] = $status;
    echo json_encode($data);
    exit;
}

// Verificação de segurança básica
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
    json_response('error', ['message' => 'Acesso não autorizado.']);
}

$licenca_id = filter_input(INPUT_GET, 'licenca_id', FILTER_VALIDATE_INT);
$acao = filter_input(INPUT_GET, 'acao', FILTER_SANITIZE_STRING);

if (!$licenca_id) {
    json_response('error', ['message' => 'ID da licença inválido.']);
}

// Ação: Revogar Ativação
if ($acao === 'revogar_ativacao') {
    $ativacao_id_revogar = filter_input(INPUT_GET, 'ativacao_id', FILTER_VALIDATE_INT);
    if (!$ativacao_id_revogar) {
        json_response('error', ['message' => 'ID da ativação inválido.']);
    }

    try {
        $pdo->beginTransaction();

        $stmt_get_hwid = $pdo->prepare("SELECT hardware_id FROM ativacoes WHERE id = :id");
        $stmt_get_hwid->execute(['id' => $ativacao_id_revogar]);
        $ativacao_info_log = $stmt_get_hwid->fetch(PDO::FETCH_ASSOC);

        $stmt_revogar = $pdo->prepare("UPDATE ativacoes SET status_ativacao = 'revogada', ativa = 0 WHERE id = :id AND licenca_id = :licenca_id AND status_ativacao = 'ativa'");
        $stmt_revogar->execute(['id' => $ativacao_id_revogar, 'licenca_id' => $licenca_id]);

        if ($stmt_revogar->rowCount() > 0) {
            $stmt_update_lic = $pdo->prepare("UPDATE licencas SET numero_ativacoes_realizadas = (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :id AND ativa = 1) WHERE id = :id");
            $stmt_update_lic->execute(['id' => $licenca_id]);
            
            $pdo->commit();
            
            registrar_log_admin(
                $pdo, "Revogação de Ativação (AJAX)", "Ativacao", $ativacao_id_revogar,
                ['licenca_id_associada' => $licenca_id, 'hardware_id_revogado' => $ativacao_info_log['hardware_id'] ?? 'N/A']
            );
            json_response('success', ['message' => 'Ativação revogada com sucesso!']);
        } else {
            $pdo->rollBack();
            json_response('error', ['message' => 'Ativação não encontrada ou já revogada.']);
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Erro ao revogar ativação (AJAX): " . $e->getMessage());
        json_response('error', ['message' => 'Erro de banco de dados ao revogar ativação.']);
    }
}

// Ação Padrão: Buscar Detalhes
try {
    // Buscar dados da licença
    $sql_licenca = "SELECT l.*, p.nome as nome_produto, p.versao as versao_produto, 
                    cl.nome_cliente, e.nome_fantasia as nome_empresa, e.razao_social,
                    DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                    DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                    DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt,
                    DATE_FORMAT(l.data_atualizacao, '%d/%m/%Y %H:%i') as data_atualizacao_fmt
                    FROM licencas l
                    JOIN produtos p ON l.produto_id = p.id
                    JOIN clientes cl ON l.cliente_id = cl.id
                    LEFT JOIN empresas e ON cl.empresa_id = e.id
                    WHERE l.id = :licenca_id";
    $stmt_licenca = $pdo->prepare($sql_licenca);
    $stmt_licenca->execute(['licenca_id' => $licenca_id]);
    $licenca = $stmt_licenca->fetch(PDO::FETCH_ASSOC);

    if (!$licenca) {
        json_response('error', ['message' => 'Licença não encontrada.']);
    }

    // Paginação para Ativações
    $limite_ativacoes = 5;
    $pagina_ativacoes = filter_input(INPUT_GET, 'pagina_ativacoes', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
    $offset_ativacoes = ($pagina_ativacoes - 1) * $limite_ativacoes;

    $stmt_total_ativacoes = $pdo->prepare("SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :licenca_id");
    $stmt_total_ativacoes->execute(['licenca_id' => $licenca_id]);
    $total_ativacoes = $stmt_total_ativacoes->fetchColumn();
    $total_paginas_ativacoes = ceil($total_ativacoes / $limite_ativacoes);

    // Buscar ativações da licença com paginação
    $sql_ativacoes = "SELECT *, 
                      DATE_FORMAT(data_ativacao, '%d/%m/%Y %H:%i:%s') as data_ativacao_fmt,
                      DATE_FORMAT(ultimo_heartbeat, '%d/%m/%Y %H:%i:%s') as ultimo_heartbeat_fmt
                      FROM ativacoes 
                      WHERE licenca_id = :licenca_id 
                      ORDER BY data_ativacao DESC
                      LIMIT :limit OFFSET :offset";
    $stmt_ativacoes = $pdo->prepare($sql_ativacoes);
    $stmt_ativacoes->bindParam(':licenca_id', $licenca_id, PDO::PARAM_INT);
    $stmt_ativacoes->bindParam(':limit', $limite_ativacoes, PDO::PARAM_INT);
    $stmt_ativacoes->bindParam(':offset', $offset_ativacoes, PDO::PARAM_INT);
    $stmt_ativacoes->execute();
    $ativacoes = $stmt_ativacoes->fetchAll(PDO::FETCH_ASSOC);

    // Montar resposta
    $response_data = [
        'licenca' => $licenca,
        'ativacoes' => [
            'data' => $ativacoes,
            'total_paginas' => $total_paginas_ativacoes,
            'pagina_atual' => $pagina_ativacoes,
            'total_registros' => (int)$total_ativacoes
        ]
    ];

    json_response('success', $response_data);

} catch (PDOException $e) {
    error_log("Erro ao buscar detalhes da licença (AJAX): " . $e->getMessage());
    json_response('error', ['message' => 'Erro de banco de dados ao buscar detalhes.']);
}
?>