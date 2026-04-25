<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../includes/db_connection.php';
require_once __DIR__ . '/../../includes/audit_log_helper.php';
require_once __DIR__ . '/../../includes/csrf_helper.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['status' => 'error', 'message' => 'Requisição inválida.'];

if (!isset($_SESSION['cliente_usuario_id']) || !isset($_SESSION['cliente_tipo_usuario']) || $_SESSION['cliente_tipo_usuario'] !== 'cliente' || !isset($_SESSION['cliente_id_associado'])) {
    $response['message'] = 'Acesso não autorizado.';
    http_response_code(403);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$cliente_id_logado = $_SESSION['cliente_id_associado'];
$licenca_id_req = filter_input(INPUT_GET, 'licenca_id', FILTER_VALIDATE_INT);
$acao = filter_input(INPUT_GET, 'acao', FILTER_SANITIZE_STRING);

if (!$licenca_id_req) {
    $response['message'] = 'ID da licença inválido.';
    http_response_code(400);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// Validação CSRF para ação que altera estado (desativar ativação)
if ($acao === 'desativar_ativacao' && !csrf_validate()) {
    $response['message'] = 'Token de segurança inválido. Recarregue a página.';
    http_response_code(403);
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Verificar se a licença pertence ao cliente logado antes de qualquer ação
    $stmt_check_owner = $pdo->prepare("SELECT id, api_permite_reutilizacao_slot FROM licencas WHERE id = :licenca_id AND cliente_id = :cliente_id");
    $stmt_check_owner->execute(['licenca_id' => $licenca_id_req, 'cliente_id' => $cliente_id_logado]);
    $licenca_info_owner = $stmt_check_owner->fetch(PDO::FETCH_ASSOC);
    
    if (!$licenca_info_owner) {
        $response['message'] = 'Licença não encontrada ou não pertence a você.';
        http_response_code(403);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($acao === 'desativar_ativacao') {
        $ativacao_id_desativar = filter_input(INPUT_GET, 'ativacao_id', FILTER_VALIDATE_INT);
        if ($ativacao_id_desativar) {
            $pdo->beginTransaction();

            // Buscar informações da ativação
            $stmt_ativ_info = $pdo->prepare("SELECT a.hardware_id
                                             FROM ativacoes a
                                             WHERE a.id = :ativacao_id AND a.licenca_id = :licenca_id AND a.ativa = 1");
            $stmt_ativ_info->execute([
                'ativacao_id' => $ativacao_id_desativar,
                'licenca_id' => $licenca_id_req
            ]);
            $ativacao_info_db = $stmt_ativ_info->fetch(PDO::FETCH_ASSOC);

            if (!$ativacao_info_db) {
                $pdo->rollBack();
                $response['message'] = 'Ativação ativa não encontrada para esta licença.';
                http_response_code(404);
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Verificar se a licença permite reutilização de slot (já buscamos em $licenca_info_owner)
            if ($licenca_info_owner['api_permite_reutilizacao_slot'] != 1) {
                $pdo->rollBack();
                $response['message'] = 'Esta licença não permite a desativação de ativações pelo portal.';
                http_response_code(403); // Forbidden
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                exit;
            }


            // Marcar ativação como inativa_portal
            $stmt_deactivate = $pdo->prepare("UPDATE ativacoes SET ativa = 0, status_ativacao = 'inativa_portal' 
                                              WHERE id = :ativacao_id");
            $stmt_deactivate->execute(['ativacao_id' => $ativacao_id_desativar]);

            if ($stmt_deactivate->rowCount() > 0) {
                // A lógica de decrementar numero_ativacoes_permitidas se api_permite_reutilizacao_slot for false
                // já está na API de desativação. Aqui, como estamos no portal e a condição é que
                // api_permite_reutilizacao_slot DEVE ser true, não precisamos decrementar as permitidas.
                // Apenas atualizamos as realizadas.
                $response['message'] = 'Licença desativada com sucesso. O slot está disponível para reutilização.';
                
                // Atualizar o contador de numero_ativacoes_realizadas na tabela Licencas
                $stmt_recount = $pdo->prepare("UPDATE licencas SET numero_ativacoes_realizadas = (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :lic_id AND ativa = 1) WHERE id = :id_lic_update");
                $stmt_recount->execute(['lic_id' => $licenca_id_req, 'id_lic_update' => $licenca_id_req]);
                
                $pdo->commit();
                // Opcional: Logar esta ação
                registrar_log_admin(
                    $pdo, 
                    "Desativação de Ativação (Portal Cliente: " . ($_SESSION['cliente_nome_usuario'] ?? 'ID '.$_SESSION['cliente_usuario_id']) . ")", 
                    "Ativacao", 
                    $ativacao_id_desativar, 
                    [
                        'licenca_id_associada' => $licenca_id_req, 
                        'hardware_id_desativado' => $ativacao_info_db['hardware_id']
                    ]
                );
                $response['status'] = 'success';
            } else {
                $pdo->rollBack();
                $response['message'] = 'Não foi possível desativar a ativação.';
            }
        } else {
            $response['message'] = 'ID da ativação inválido para desativação.';
            http_response_code(400);
        }
    } else { // Ação padrão: buscar detalhes da licença e ativações
        $sql_licenca = "SELECT l.*, p.nome as nome_produto, p.versao as versao_produto,
                        DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                        DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                        DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt
                        FROM licencas l
                        JOIN produtos p ON l.produto_id = p.id
                        WHERE l.id = :licenca_id"; // cliente_id já foi verificado
        $stmt_licenca = $pdo->prepare($sql_licenca);
        $stmt_licenca->execute(['licenca_id' => $licenca_id_req]);
        $licenca_data = $stmt_licenca->fetch(PDO::FETCH_ASSOC);

        // Paginação para Ativações
        $limite_ativacoes_por_pagina = 5; // Menor para modal
        $pagina_atual_ativacoes = filter_input(INPUT_GET, 'pagina_ativacoes', FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
        if ($pagina_atual_ativacoes < 1) $pagina_atual_ativacoes = 1;
        $offset_ativacoes = ($pagina_atual_ativacoes - 1) * $limite_ativacoes_por_pagina;

        $stmt_total_ativacoes = $pdo->prepare("SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :licenca_id");
        $stmt_total_ativacoes->execute(['licenca_id' => $licenca_id_req]);
        $total_ativacoes = $stmt_total_ativacoes->fetchColumn();
        $total_paginas_ativacoes = ceil($total_ativacoes / $limite_ativacoes_por_pagina);

        $sql_ativacoes_paginada = "SELECT id, hardware_id, ip_ativacao, status_ativacao, 
                                  DATE_FORMAT(data_ativacao, '%d/%m/%Y %H:%i:%s') as data_ativacao_fmt,
                                  DATE_FORMAT(ultimo_heartbeat, '%d/%m/%Y %H:%i:%s') as ultimo_heartbeat_fmt
                                  FROM ativacoes 
                                  WHERE licenca_id = :licenca_id 
                                  ORDER BY data_ativacao DESC
                                  LIMIT :limit OFFSET :offset";
        $stmt_ativacoes = $pdo->prepare($sql_ativacoes_paginada);
        $params_ativacoes = [
            'licenca_id' => $licenca_id_req,
            'limit' => $limite_ativacoes_por_pagina,
            'offset' => $offset_ativacoes
        ];
        $stmt_ativacoes->execute($params_ativacoes);
        $ativacoes_data = $stmt_ativacoes->fetchAll(PDO::FETCH_ASSOC);

        $response = [
            'status' => 'success',
            'licenca' => $licenca_data, // Já contém api_permite_reutilizacao_slot
            'ativacoes' => [
                'data' => $ativacoes_data,
                'pagina_atual' => $pagina_atual_ativacoes,
                'total_paginas' => $total_paginas_ativacoes,
                'total_registros' => $total_ativacoes
            ]
        ];
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = 'Erro no servidor: ' . $e->getMessage();
    error_log("Erro no portal_licenca_details_handler.php: " . $e->getMessage());
    http_response_code(500);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>
