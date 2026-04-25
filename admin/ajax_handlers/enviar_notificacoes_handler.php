<?php
// Apenas para depuração - REMOVER/COMENTAR EM PRODUÇÃO
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/../../includes/db_connection.php';
require_once __DIR__ . '/../../includes/config_helper.php';
require_once __DIR__ . '/../../includes/email_helper.php';
require_once __DIR__ . '/../../includes/audit_log_helper.php';
require_once __DIR__ . '/../../includes/csrf_helper.php';

header('Content-Type: application/json');

// Validação CSRF para envio de notificações (ação destrutiva)
if (!csrf_validate()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message_geral' => 'Token de segurança inválido. Recarregue a página.']);
    exit;
}

$resposta = [
    'status' => 'error',
    'message_geral' => 'Ação não especificada.',
    'details' => [],
    'total_a_processar' => 0,
    'total_enviado_sucesso' => 0,
    'total_falhas' => 0,
    'resumo' => ''
];

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'admin') {
    $resposta['message_geral'] = 'Acesso não autorizado.';
    echo json_encode($resposta);
    exit;
}

$configSmtp = [
    'smtp_host' => get_config_value('smtp_host', '', $pdo),
    'smtp_port' => get_config_value('smtp_port', '587', $pdo),
    'smtp_secure' => get_config_value('smtp_secure', 'tls', $pdo),
    'smtp_auth' => get_config_value('smtp_auth', '1', $pdo),
    'smtp_user' => get_config_value('smtp_user', '', $pdo),
    'smtp_pass' => get_config_value('smtp_pass', '', $pdo),
    'smtp_from_email' => get_config_value('smtp_from_email', '', $pdo),
    'smtp_from_name' => get_config_value('smtp_from_name', 'License Manager', $pdo),
    'nome_aplicacao' => get_config_value('nome_aplicacao', 'License Manager', $pdo),
    'email_suporte' => get_config_value('email_suporte', '', $pdo)
];

if (empty($configSmtp['smtp_host']) || empty($configSmtp['smtp_from_email'])) {
    $resposta['message_geral'] = "Configurações de SMTP não definidas. Verifique as Configurações do Sistema.";
    echo json_encode($resposta);
    exit;
}

$dias_notificacao_expiracao = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);
$data_limite_notificacao = date('Y-m-d', strtotime("+$dias_notificacao_expiracao days"));
$licencas_para_processar = [];

if (isset($_POST['acao']) && $_POST['acao'] === 'enviar_todas') {
    $sql_para_envio = "SELECT l.id, l.codigo_licenca, l.data_termino_validade, l.data_ultima_notificacao_expiracao,
                              DATEDIFF(l.data_termino_validade, CURDATE()) as dias_restantes,
                              p.nome as nome_produto, cl.nome_cliente, cl.email_cliente, e.nome_fantasia as nome_empresa
                       FROM licencas l
                       JOIN produtos p ON l.produto_id = p.id
                       JOIN clientes cl ON l.cliente_id = cl.id
                       LEFT JOIN empresas e ON cl.empresa_id = e.id
                       WHERE l.data_termino_validade IS NOT NULL
                         AND l.data_termino_validade <= :data_limite_envio
                         AND (l.data_ultima_notificacao_expiracao IS NULL OR l.data_ultima_notificacao_expiracao < CURDATE())";
    $stmt_para_envio = $pdo->prepare($sql_para_envio);
    $stmt_para_envio->execute([':data_limite_envio' => $data_limite_notificacao]);
    $licencas_para_processar = $stmt_para_envio->fetchAll(PDO::FETCH_ASSOC);
    $resposta['message_geral'] = "Processando todas as notificações elegíveis...";

} elseif (isset($_POST['licenca_id'])) {
    $licenca_id_individual = filter_input(INPUT_POST, 'licenca_id', FILTER_VALIDATE_INT);
        if ($licenca_id_individual) {
            $sql_individual = "SELECT l.id, l.codigo_licenca, l.data_termino_validade, l.data_ultima_notificacao_expiracao,
                                    DATEDIFF(l.data_termino_validade, CURDATE()) as dias_restantes,
                                    p.nome as nome_produto, cl.nome_cliente, cl.email_cliente, e.nome_fantasia as nome_empresa
                            FROM licencas l
                            JOIN produtos p ON l.produto_id = p.id
                            JOIN clientes cl ON l.cliente_id = cl.id
                            LEFT JOIN empresas e ON cl.empresa_id = e.id
                            WHERE l.id = :licenca_id
                                AND l.data_termino_validade IS NOT NULL
                                AND l.data_termino_validade <= :data_limite_envio
                                AND (l.data_ultima_notificacao_expiracao IS NULL OR l.data_ultima_notificacao_expiracao < CURDATE())"; // Revalida se precisa
            $stmt_individual = $pdo->prepare($sql_individual);
            $stmt_individual->execute([':licenca_id' => $licenca_id_individual, ':data_limite_envio' => $data_limite_notificacao]);
            $licenca_obj = $stmt_individual->fetch(PDO::FETCH_ASSOC);
            if ($licenca_obj) {
                $licencas_para_processar[] = $licenca_obj;
                $resposta['message_geral'] = "Processando notificação para licença ID: " . $licenca_id_individual;
            } else {
                // Licença individual não encontrada ou não elegível
                $resposta['status'] = 'info';
                $resposta['message_geral'] = "A licença ID {$licenca_id_individual} não foi encontrada ou não é elegível para notificação no momento (pode já ter sido notificada hoje ou não está no período de expiração).";
                $resposta['total_a_processar'] = 0;
                $resposta['resumo'] = $resposta['message_geral'];
                echo json_encode($resposta);
                exit;
            }
        } else {
            $resposta['message_geral'] = "ID de licença individual inválido.";
            echo json_encode($resposta);
            exit;
        }
    } else {
    // Nenhuma ação válida ('enviar_todas' ou 'licenca_id') foi fornecida
    $resposta['message_geral'] = 'Ação de envio não especificada ou ID de licença ausente.';
    echo json_encode($resposta);
    exit;
    
}

$resposta['total_a_processar'] = count($licencas_para_processar);

if (empty($licencas_para_processar)) {
    $resposta['status'] = 'info';
    $resposta['message_geral'] = "Nenhuma licença para notificar no momento.";
    //$resposta['resumo'] = "Nenhuma licença precisava de notificação.";
    // Se chegou aqui após 'enviar_todas', a mensagem é adequada.
    // Se foi individual, o bloco anterior já teria tratado.
    $resposta['resumo'] = $resposta['message_geral']; // Reutiliza a mensagem geral para o resumo
    echo json_encode($resposta);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt_update_notificacao = $pdo->prepare(
        "UPDATE licencas SET data_ultima_notificacao_expiracao = CURDATE() 
         WHERE id = :licenca_id"
    );
    $template_path = __DIR__ . '/../../templates/email_notificacao_expiracao.html';

    foreach ($licencas_para_processar as $licenca) {
        $detalhe_envio = [
            'licenca_id' => $licenca['id'],
            'codigo_licenca' => $licenca['codigo_licenca'],
            'email_cliente' => $licenca['email_cliente'] ?: 'N/A',
            'status' => 'falha',
            'message_individual' => ''
        ];

        if (empty($licenca['email_cliente'])) {
            $detalhe_envio['message_individual'] = 'E-mail do cliente não cadastrado.';
            error_log("Licença ID {$licenca['id']} não possui e-mail de cliente. Notificação pulada.");
            $resposta['total_falhas']++;
        } else {
            $email_enviado = enviar_email_notificacao_expiracao(
                $configSmtp,
                $licenca['email_cliente'],
                $licenca['nome_cliente'],
                $licenca,
                $template_path
            );

            if ($email_enviado) {
                $stmt_update_notificacao->execute(['licenca_id' => $licenca['id']]);
                if ($stmt_update_notificacao->rowCount() > 0) {
                    $detalhe_envio['status'] = 'enviado';
                    $detalhe_envio['message_individual'] = 'Notificação enviada e marcada.';
                    $resposta['total_enviado_sucesso']++;
                } else {
                    $detalhe_envio['message_individual'] = 'Notificação enviada, mas falha ao marcar no banco.';
                    $resposta['total_falhas']++; // Considera falha se não marcou
                }
            } else {
                $detalhe_envio['message_individual'] = 'Falha ao enviar o e-mail.';
                error_log("Falha ao enviar e-mail de notificação para licença ID {$licenca['id']}, cliente {$licenca['email_cliente']}");
                $resposta['total_falhas']++;
            }
        }
        $resposta['details'][] = $detalhe_envio;
    }

    $pdo->commit();
    $resposta['status'] = ($resposta['total_falhas'] == 0) ? 'success' : 'partial_failure';
    $resposta['message_geral'] = "Processamento de notificações concluído.";

    // Log de Auditoria
    $log_message_audit = "Processamento de notificações de expiração.";
    $log_details_audit = [
        'total_processadas' => $resposta['total_a_processar'],
        'total_enviadas_sucesso' => $resposta['total_enviado_sucesso'],
        'total_falhas' => $resposta['total_falhas'],
        'ids_licencas_sucesso' => array_column(array_filter($resposta['details'], fn($d) => $d['status'] === 'enviado'), 'licenca_id')
    ];
    registrar_log_admin($pdo, $log_message_audit, "Notificacao", null, $log_details_audit);


} catch (Exception $e) { // Captura PDOException e Exception genérica do email_helper
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $resposta['status'] = 'error';
    $resposta['message_geral'] = "Erro crítico durante o processo de envio: " . $e->getMessage();
    error_log("Erro CRÍTICO ao enviar notificações (AJAX): " . $e->getMessage());
}

$resposta['resumo'] = "Total processado: {$resposta['total_a_processar']}. Enviados com sucesso: {$resposta['total_enviado_sucesso']}. Falhas: {$resposta['total_falhas']}.";

echo json_encode($resposta);
?>
