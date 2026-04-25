<?php
ob_start(); // Inicia o buffer de saída
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';

// Definir $project_base_url localmente para uso em redirecionamentos ANTES de incluir o portal_header
$protocol_ld = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host_ld = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_project_path_ld = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base_project_path_ld === '/' || $base_project_path_ld === '\\') {
    $base_project_path_ld = '';
}
$project_base_url_for_redirect_ld = $protocol_ld . $host_ld . $base_project_path_ld;


$cliente_id_associado = $_SESSION['cliente_id_associado'] ?? null;
$licenca_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT); // Renomeado para $licenca_id_get para evitar conflito

$licenca = null;
$ativacoes = [];
$solicitacao_renovacao = null; // Variável para armazenar a solicitação de renovação
$mensagem_feedback = $_SESSION['feedback_message'] ?? '';
$tipo_feedback = $_SESSION['feedback_type'] ?? '';

unset($_SESSION['feedback_message']);
unset($_SESSION['feedback_type']);

// Validação inicial do ID da licença
if (!$licenca_id) { // Usar $licenca_id_get aqui
    $_SESSION['feedback_message'] = 'ID da licença inválido.';
    $_SESSION['feedback_type'] = 'error';
    header("Location: " . $project_base_url_for_redirect_ld . "/portal/minhas_licencas.php");
    exit;
}

require_once __DIR__ . '/../includes/csrf_helper.php';

// Lógica para desativar HWID (processamento do formulário do modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'desativar_hwid_confirmado') {
    if (!csrf_validate()) {
        $_SESSION['feedback_message'] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
        $_SESSION['feedback_type'] = 'error';
        header("Location: " . $project_base_url_for_redirect_ld . "/portal/licenca_detalhes.php?id=" . $licenca_id);
        exit;
    }
    $ativacao_id_para_desativar = filter_input(INPUT_POST, 'ativacao_id_modal', FILTER_VALIDATE_INT);

    if ($ativacao_id_para_desativar && $cliente_id_associado) {
        try {
            $pdo->beginTransaction();

            //$stmt_check = $pdo->prepare("SELECT a.id FROM ativacoes a
            $stmt_check = $pdo->prepare("SELECT a.id, l.id as id_licenca_db FROM ativacoes a
                                         JOIN licencas l ON a.licenca_id = l.id
                                         WHERE a.id = :ativacao_id AND l.id = :licenca_id AND l.cliente_id = :cliente_id_associado AND a.ativa = 1");
            $stmt_check->execute([
                'ativacao_id' => $ativacao_id_para_desativar,
                'licenca_id' => $licenca_id,
                'cliente_id_associado' => $cliente_id_associado
            ]);

            if ($stmt_check->fetch()) {
                $stmt_deactivate = $pdo->prepare("UPDATE ativacoes SET ativa = 0 WHERE id = :ativacao_id");
                $stmt_deactivate->execute(['ativacao_id' => $ativacao_id_para_desativar]);

                $stmt_update_count = $pdo->prepare("UPDATE licencas 
                                                    SET numero_ativacoes_realizadas = (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :licenca_id_count AND ativa = 1)
                                                    WHERE id = :licenca_id_update");
                $stmt_update_count->execute(['licenca_id_count' => $licenca_id, 'licenca_id_update' => $licenca_id]);
                
                $pdo->commit();
                $_SESSION['feedback_message'] = 'Licença desativada com sucesso!';
                $_SESSION['feedback_type'] = 'success';
            } else {
                $pdo->rollBack();
                $_SESSION['feedback_message'] = 'Não foi possível desativar. Ativação não encontrada, não pertence a você ou já está inativa.';
                $_SESSION['feedback_type'] = 'error';
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['feedback_message'] = 'Erro ao desativar a ativação: ' . $e->getMessage();
            $_SESSION['feedback_type'] = 'error';
            // error_log("Erro ao desativar HWID (portal): " . $e->getMessage());
        }
    } else {
        $_SESSION['feedback_message'] = 'ID de ativação inválido para desativação.';
        $_SESSION['feedback_type'] = 'error';
    }
    header("Location: " . $project_base_url_for_redirect_ld . "/portal/licenca_detalhes.php?id=" . $licenca_id);
    exit;
}

// Lógica para processar a solicitação de renovação (do modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'solicitar_renovacao_confirmado_detalhes') {
    if (!csrf_validate()) {
        $_SESSION['feedback_message'] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
        $_SESSION['feedback_type'] = 'error';
        header("Location: " . $project_base_url_for_redirect_ld . "/portal/licenca_detalhes.php?id=" . $licenca_id);
        exit;
    }
    $licenca_id_para_renovar_detalhes = filter_input(INPUT_POST, 'licenca_id_modal_renovacao_detalhes', FILTER_VALIDATE_INT);

    if ($licenca_id_para_renovar_detalhes && $licenca_id_para_renovar_detalhes == $licenca_id && $cliente_id_associado) {
        // Verificar se a licença pertence ao cliente e se é elegível para renovação
        $stmt_check_licenca_det = $pdo->prepare("SELECT id, codigo_licenca, status_licenca, data_termino_validade, tipo_licenca 
                                             FROM licencas 
                                             WHERE id = :licenca_id AND cliente_id = :cliente_id_associado");
        $stmt_check_licenca_det->execute([
            'licenca_id' => $licenca_id_para_renovar_detalhes,
            'cliente_id_associado' => $cliente_id_associado
        ]);
        $licenca_info_det = $stmt_check_licenca_det->fetch(PDO::FETCH_ASSOC);

        if ($licenca_info_det) {
            $status_real_check_det = $licenca_info_det['status_licenca'];
            if ($licenca_info_det['data_termino_validade'] && strtotime($licenca_info_det['data_termino_validade']) < time()) {
                $status_real_check_det = 'Expirada';
            }
            $dias_notificacao_expiracao_local = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);
            $pode_renovar_check_det = false;
            if ($status_real_check_det === 'Expirada' && $licenca_info_det['tipo_licenca'] !== 'Vitalicia') {
                $pode_renovar_check_det = true;
            } elseif (($status_real_check_det === 'Ativa' || $status_real_check_det === 'Renovada') && $licenca_info_det['data_termino_validade'] && $licenca_info_det['tipo_licenca'] !== 'Vitalicia') {
                $data_termino_ts_det = strtotime($licenca_info_det['data_termino_validade']);
                $limite_renovacao_ts_det = strtotime("+$dias_notificacao_expiracao_local days");
                if ($data_termino_ts_det <= $limite_renovacao_ts_det) {
                    $pode_renovar_check_det = true;
                }
            }

            if ($pode_renovar_check_det) {
                // AÇÃO DE RENOVAÇÃO:
                try {
                    $stmt_insert_solicitacao_det = $pdo->prepare("INSERT INTO solicitacoesrenovacao (licenca_id, cliente_id, status_solicitacao) VALUES (:licenca_id, :cliente_id, 'Pendente')");
                    $stmt_insert_solicitacao_det->execute([
                        'licenca_id' => $licenca_id_para_renovar_detalhes,
                        'cliente_id' => $cliente_id_associado
                    ]);
                    $_SESSION['feedback_message'] = 'Sua solicitação de renovação para a licença ' . htmlspecialchars($licenca_info_det['codigo_licenca']) . ' foi enviada com sucesso. Entraremos em contato em breve.';
                    $_SESSION['feedback_type'] = 'success';

                    // Registrar no log de auditoria do portal (se aplicável)
                    // registrar_log_portal($pdo, $cliente_id_associado, "Solicitação de Renovação (Detalhes)", "Licenca", $licenca_id_para_renovar_detalhes);

                } catch (PDOException $e) {
                    $_SESSION['feedback_message'] = 'Erro ao registrar sua solicitação de renovação. Tente novamente ou contate o suporte.';
                    $_SESSION['feedback_type'] = 'error';
                    error_log("Erro ao inserir solicitação de renovação (licenca_detalhes): " . $e->getMessage());
                }
            } else {
                $_SESSION['feedback_message'] = 'Esta licença não está elegível para renovação no momento.';
                $_SESSION['feedback_type'] = 'warning';
            }
        } else {
             $_SESSION['feedback_message'] = 'Licença para renovação não encontrada ou não pertence a você.';
             $_SESSION['feedback_type'] = 'error';
        }
    } else {
        $_SESSION['feedback_message'] = 'ID da licença inválido para renovação.';
        $_SESSION['feedback_type'] = 'error';
    }
    header("Location: " . $project_base_url_for_redirect_ld . "/portal/licenca_detalhes.php?id=" . $licenca_id);
    exit;
}

// Buscar detalhes da licença APÓS o processamento de POST e validações iniciais
try {
    $sql_licenca = "SELECT l.*, p.nome as nome_produto, p.versao as versao_produto,
                    DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                    DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                    DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt,
                    (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = l.id AND ativa = 1) as current_active_activations,
                    (CASE 
                        WHEN l.status_licenca = 'Expirada' THEN 'Expirada'
                        WHEN l.data_termino_validade IS NOT NULL AND l.data_termino_validade < CURDATE() THEN 'Expirada'
                        ELSE l.status_licenca 
                    END) as status_real
                    FROM licencas l 
                    LEFT JOIN produtos p ON l.produto_id = p.id
                    WHERE l.id = :licenca_id AND l.cliente_id = :cliente_id_associado";
    $stmt_licenca = $pdo->prepare($sql_licenca);
    $stmt_licenca->execute(['licenca_id' => $licenca_id, 'cliente_id_associado' => $cliente_id_associado]);
    $licenca = $stmt_licenca->fetch(PDO::FETCH_ASSOC);

    if (!$licenca) {
        $_SESSION['feedback_message'] = 'Licença não encontrada ou não pertence a você.';
        $_SESSION['feedback_type'] = 'error';
        header("Location: " . $project_base_url_for_redirect_ld . "/portal/minhas_licencas.php");
        exit;
    }

    $licenca['numero_ativacoes_realizadas'] = $licenca['current_active_activations'];

    // Mude 'Ativacoes' para 'ativacoes' se o nome da sua tabela for minúsculo
    $stmt_ativacoes = $pdo->prepare("SELECT id, hardware_id, DATE_FORMAT(data_ativacao, '%d/%m/%Y %H:%i') as data_ativacao_fmt, ip_ativacao, ativa 
                                     FROM ativacoes 
                                     WHERE licenca_id = :licenca_id 
                                     ORDER BY ativa DESC, data_ativacao DESC");
    $stmt_ativacoes->execute(['licenca_id' => $licenca_id]);
    $ativacoes = $stmt_ativacoes->fetchAll(PDO::FETCH_ASSOC);

    // Buscar a solicitação de renovação mais recente para esta licença
    $stmt_solicitacao = $pdo->prepare("SELECT status_solicitacao, DATE_FORMAT(data_solicitacao, '%d/%m/%Y %H:%i') as data_solicitacao_fmt 
                                       FROM solicitacoesrenovacao 
                                       WHERE licenca_id = :licenca_id 
                                       ORDER BY data_solicitacao DESC 
                                       LIMIT 1");
    $stmt_solicitacao->execute(['licenca_id' => $licenca_id]);
    $solicitacao_renovacao = $stmt_solicitacao->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $mensagem_feedback = "Erro ao buscar detalhes da licença: " . $e->getMessage();
    $tipo_feedback = "error";
    // error_log("Erro ao buscar detalhes da licença (portal): " . $e->getMessage());
}

$page_title = 'Detalhes da Licença';
if ($licenca && isset($licenca['codigo_licenca'])) {
    $page_title = 'Detalhes da Licença: ' . htmlspecialchars($licenca['codigo_licenca']);
}
require_once __DIR__ . '/includes/portal_header.php'; // Protege a página e define $project_base_url

?>

<div class="container mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-semibold text-gray-200"><?php echo htmlspecialchars($page_title); ?></h1>
        <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/minhas_licencas.php" class="text-indigo-100 hover:text-indigo-500">
            <i class="fas fa-arrow-left mr-2"></i>Voltar para Minhas Licenças
        </a>
    </div>


    <?php if ($mensagem_feedback): ?>
        <div class="mb-6 p-4 rounded-md <?php 
            if ($tipo_feedback === 'success') echo 'bg-green-100 border-green-400 text-green-700';
            elseif ($tipo_feedback === 'info') echo 'bg-blue-100 border-blue-400 text-blue-700';
            elseif ($tipo_feedback === 'warning') echo 'bg-yellow-100 border-yellow-400 text-yellow-700';
            else echo 'bg-red-100 border-red-400 text-red-700'; // error
        ?>" role="alert">
            <?php echo htmlspecialchars($mensagem_feedback); ?>
        </div>
    <?php endif; ?>

    <?php if ($licenca): ?>
        <div class="portal-card mb-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Informações da Licença</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><strong>Produto:</strong> <?php echo htmlspecialchars(($licenca['nome_produto'] ?? 'N/D') . ($licenca['versao_produto'] ? ' v' . $licenca['versao_produto'] : '')); ?></div>
                <div><strong>Código da Licença:</strong> <code class="bg-gray-200 p-1 rounded"><?php echo htmlspecialchars($licenca['codigo_licenca']); ?></code></div>
                <div><strong>Status:</strong> <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                    <?php
                        $status_real_display = $licenca['status_real'];
                        if ($status_real_display === 'Ativa' || $status_real_display === 'Renovada') echo 'bg-green-100 text-green-800';
                        elseif ($status_real_display === 'Expirada') echo 'bg-red-100 text-red-800';
                        elseif ($status_real_display === 'Pendente Ativação') echo 'bg-yellow-100 text-yellow-800';
                        elseif ($status_real_display === 'Bloqueada') echo 'bg-red-200 text-red-900';
                        else echo 'bg-gray-100 text-gray-800';
                    ?>">
                    <?php echo htmlspecialchars($status_real_display); ?></span>
                </div>
                <div><strong>Data de Criação:</strong> <?php echo htmlspecialchars($licenca['data_criacao_fmt']); ?></div>
                <div><strong>Início da Validade:</strong> <?php echo htmlspecialchars($licenca['data_inicio_validade_fmt'] ?: 'N/A'); ?></div>
                <div><strong>Término da Validade:</strong> <?php echo htmlspecialchars($licenca['data_termino_validade_fmt'] ?: 'Vitalícia'); ?></div>
                <div><strong>Ativações Permitidas:</strong> <?php echo (int)$licenca['numero_ativacoes_permitidas']; ?></div>
                <div><strong>Ativações Utilizadas:</strong> <?php echo (int)$licenca['numero_ativacoes_realizadas']; ?></div>
                <div><strong>Tipo de Licença:</strong> <?php echo htmlspecialchars($licenca['tipo_licenca']); ?></div>
                <?php if (!empty($licenca['notas'])): ?>
                    <div class="md:col-span-2"><strong>Notas:</strong> <?php echo nl2br(htmlspecialchars($licenca['notas'])); ?></div>
                <?php endif; ?>

                <?php if ($solicitacao_renovacao): ?>
                    <div class="md:col-span-2 mt-2 pt-2 border-t border-gray-200">
                        <strong>Status da Renovação:</strong> 
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        <?php
                            $status_solicitacao = $solicitacao_renovacao['status_solicitacao'];
                            if ($status_solicitacao === 'Aprovada') echo 'bg-blue-100 text-blue-800';
                            elseif ($status_solicitacao === 'Pendente') echo 'text-blue-800 bg-gray-400';
                            elseif ($status_solicitacao === 'em analise') echo 'bg-purple-100 text-purple-800';
                            elseif ($status_solicitacao === 'Recusada') echo 'bg-red-100 text-red-800';
                            else echo 'bg-gray-100 text-gray-800';
                        ?>">
                            <?php echo htmlspecialchars($status_solicitacao); ?> (em <?php echo htmlspecialchars($solicitacao_renovacao['data_solicitacao_fmt']); ?>)</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="portal-card">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Ativações Registradas</h2>
            <?php if (empty($ativacoes)): ?>
                <p class="text-gray-600">Nenhuma ativação registrada para esta licença.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hardware ID</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Data da Ativação</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ação</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($ativacoes as $ativacao): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-mono"><?php echo htmlspecialchars($ativacao['hardware_id']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($ativacao['data_ativacao_fmt']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($ativacao['ip_ativacao']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $ativacao['ativa'] ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700'; ?>">
                                            <?php echo $ativacao['ativa'] ? 'Ativa' : 'Desativada'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <?php if ($ativacao['ativa'] && ($licenca['status_real'] === 'Ativa' || $licenca['status_real'] === 'Renovada')): ?>
                                            <button type="button" 
                                                    onclick="abrirModalDesativar(<?php echo $ativacao['id']; ?>, '<?php echo htmlspecialchars(addslashes($ativacao['hardware_id'])); ?>')"
                                                    class="text-red-600 hover:text-red-800" title="Desativar esta máquina">
                                                <i class="fas fa-power-off mr-1"></i> Desativar
                                            </button>
                                        <?php elseif (!$ativacao['ativa']): ?>
                                            <span class="text-gray-400 italic">Desativada</span>
                                        <?php else: ?>
                                            <span class="text-gray-400 italic">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php
        $pode_renovar_detalhes = false;
        if ($licenca['tipo_licenca'] !== 'Vitalicia') { // Licenças vitalícias não são renováveis
            if ($licenca['status_real'] === 'Expirada') {
                $pode_renovar_detalhes = true;
            } elseif (($licenca['status_real'] === 'Ativa' || $licenca['status_real'] === 'Renovada') && $licenca['data_termino_validade']) {
                $dias_notificacao_expiracao_detalhes = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);
                $data_termino_ts_detalhes = strtotime($licenca['data_termino_validade']); 
                $limite_renovacao_ts_detalhes = strtotime("+$dias_notificacao_expiracao_detalhes days");
                
                if ($data_termino_ts_detalhes <= $limite_renovacao_ts_detalhes) {
                    $pode_renovar_detalhes = true;
                }
            }
        }
        
        // Só mostra o botão se for elegível E não houver uma solicitação em andamento (qualquer status que não seja 'Rejeitada')
        $solicitacao_em_andamento_detalhes = $solicitacao_renovacao && $solicitacao_renovacao['status_solicitacao'] !== 'Rejeitada';

        if ($pode_renovar_detalhes && !$solicitacao_em_andamento_detalhes):
        ?>
        <div class="mt-8 text-center">
            <button type="button" 
                    onclick="abrirModalRenovacaoDetalhes(<?php echo $licenca['id']; ?>, '<?php echo htmlspecialchars(addslashes($licenca['codigo_licenca'])); ?>', '<?php echo htmlspecialchars(addslashes(($licenca['nome_produto'] ?? 'N/D') . ($licenca['versao_produto'] ? ' v' . $licenca['versao_produto'] : ''))); ?>', '<?php echo htmlspecialchars($licenca['data_termino_validade_fmt'] ?: 'Vitalícia'); ?>')"
                    class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <i class="fas fa-sync-alt mr-2"></i> Solicitar Renovação
            </button>
        <?php elseif ($solicitacao_em_andamento_detalhes): ?>
            <p class="text-center mt-8 text-yellow-600 bg-yellow-100 p-3 rounded-md">Sua solicitação de renovação já está em andamento (Status: <?php echo htmlspecialchars($solicitacao_renovacao['status_solicitacao']); ?>).</p>
        <?php endif; ?>

    <?php elseif(!$mensagem_feedback): // Só mostra "Licença não encontrada" se não houver outra mensagem de feedback ?>
        <div class="portal-card">
            <p class="text-red-600">Licença não encontrada ou você não tem permissão para visualizá-la.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Desativar HWID -->
<div id="desativarHwidModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-6 border w-full max-w-lg shadow-xl rounded-lg bg-white transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="desativarHwidModalContent">
        <button onclick="fecharModalDesativar()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times fa-lg"></i>
        </button>
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                <i class="fas fa-exclamation-triangle fa-2x text-red-600"></i>
            </div>
            <h3 class="text-xl leading-6 font-medium text-gray-900 mt-3" id="modalTitle">Confirmar Desativação</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-600">
                    Tem certeza que deseja desativar esta máquina/ativação?
                </p>
                <p class="text-sm text-gray-700 mt-1">Hardware ID: <strong id="hwidParaDesativarModal" class="font-mono"></strong></p>
                <p class="text-xs text-gray-500 mt-2">Esta ação liberará uma ativação para esta licença e não poderá ser desfeita diretamente por aqui.</p>
            </div>
            <form id="formDesativarHwid" action="licenca_detalhes.php?id=<?php echo $licenca_id; ?>" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="acao" value="desativar_hwid_confirmado">
                <input type="hidden" name="ativacao_id_modal" id="ativacaoIdInputModal">
                <div class="mt-6 flex justify-center space-x-4">
                    <button type="button" onclick="fecharModalDesativar()" class="px-4 py-2 bg-gray-200 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                        Cancelar
                    </button>
                    <button id="confirmDesativarButton" type="submit" class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                        <i class="fas fa-power-off mr-2"></i>Confirmar Desativação
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Solicitar Renovação (para licenca_detalhes.php) -->
<div id="solicitarRenovacaoModalDetalhes" class="fixed inset-0 bg-gray-800 bg-opacity-75 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-6 border w-full max-w-lg shadow-xl rounded-lg bg-white transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="solicitarRenovacaoModalDetalhesContent">
        <button onclick="fecharModalRenovacaoDetalhes()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times fa-lg"></i>
        </button>
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                <i class="fas fa-sync-alt fa-2x text-blue-600"></i>
            </div>
            <h3 class="text-xl leading-6 font-medium text-gray-900 mt-3">Solicitar Renovação de Licença</h3>
            <div class="mt-2 px-7 py-3 text-left">
                <p class="text-sm text-gray-700 mb-2">
                    Você está prestes a solicitar a renovação para a seguinte licença:
                </p>
                <p class="text-sm text-gray-600"><strong>Produto:</strong> <span id="renovacaoProdutoNomeDetalhes"></span></p>
                <p class="text-sm text-gray-600"><strong>Código da Licença:</strong> <code id="renovacaoCodigoLicencaDetalhes" class="font-mono bg-gray-200 p-1 rounded"></code></p>
                <p class="text-sm text-gray-600"><strong>Expira em:</strong> <span id="renovacaoDataExpiracaoDetalhes"></span></p>
                <p class="text-xs text-gray-500 mt-4">Após a confirmação, nossa equipe entrará em contato para finalizar o processo de renovação.</p>
            </div>
            <form id="formSolicitarRenovacaoDetalhes" action="licenca_detalhes.php?id=<?php echo $licenca_id; ?>" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="acao" value="solicitar_renovacao_confirmado_detalhes">
                <input type="hidden" name="licenca_id_modal_renovacao_detalhes" id="licencaIdInputModalRenovacaoDetalhes">
                <div class="mt-6 flex justify-center space-x-4">
                    <button type="button" onclick="fecharModalRenovacaoDetalhes()" class="px-4 py-2 bg-gray-200 text-gray-800 text-base font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white text-base font-medium rounded-md shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                        <i class="fas fa-check-circle mr-2"></i>Confirmar Solicitação
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/portal_footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const desativarHwidModal = document.getElementById('desativarHwidModal');
    const desativarHwidModalContent = document.getElementById('desativarHwidModalContent');
    const ativacaoIdInputModal = document.getElementById('ativacaoIdInputModal');
    const hwidParaDesativarModal = document.getElementById('hwidParaDesativarModal');

    const solicitarRenovacaoModalDetalhes = document.getElementById('solicitarRenovacaoModalDetalhes');
    const solicitarRenovacaoModalDetalhesContent = document.getElementById('solicitarRenovacaoModalDetalhesContent');
    const licencaIdInputModalRenovacaoDetalhes = document.getElementById('licencaIdInputModalRenovacaoDetalhes');
    const renovacaoProdutoNomeDetalhes = document.getElementById('renovacaoProdutoNomeDetalhes');
    const renovacaoCodigoLicencaDetalhes = document.getElementById('renovacaoCodigoLicencaDetalhes');
    const renovacaoDataExpiracaoDetalhes = document.getElementById('renovacaoDataExpiracaoDetalhes');

    window.abrirModalDesativar = function(ativacaoId, hwid) {
        if (ativacaoIdInputModal && hwidParaDesativarModal && desativarHwidModal && desativarHwidModalContent) {
            ativacaoIdInputModal.value = ativacaoId;
            hwidParaDesativarModal.textContent = hwid;
            desativarHwidModal.classList.remove('hidden');
            // Forçar reflow para a transição funcionar na primeira vez
            void desativarHwidModalContent.offsetWidth; 
            desativarHwidModalContent.classList.remove('scale-95', 'opacity-0');
            desativarHwidModalContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalDesativar = function() {
        if (desativarHwidModal && desativarHwidModalContent) {
            desativarHwidModalContent.classList.remove('scale-100', 'opacity-100');
            desativarHwidModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                desativarHwidModal.classList.add('hidden');
            }, 300); // Tempo da transição
        }
    }

    window.abrirModalRenovacaoDetalhes = function(licencaId, codigoLicenca, produtoNome, dataExpiracao) {
        if (solicitarRenovacaoModalDetalhes && solicitarRenovacaoModalDetalhesContent && licencaIdInputModalRenovacaoDetalhes && renovacaoProdutoNomeDetalhes && renovacaoCodigoLicencaDetalhes && renovacaoDataExpiracaoDetalhes) {
            licencaIdInputModalRenovacaoDetalhes.value = licencaId;
            renovacaoProdutoNomeDetalhes.textContent = produtoNome;
            renovacaoCodigoLicencaDetalhes.textContent = codigoLicenca;
            renovacaoDataExpiracaoDetalhes.textContent = dataExpiracao;
            
            solicitarRenovacaoModalDetalhes.classList.remove('hidden');
            void solicitarRenovacaoModalDetalhesContent.offsetWidth; 
            solicitarRenovacaoModalDetalhesContent.classList.remove('scale-95', 'opacity-0');
            solicitarRenovacaoModalDetalhesContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalRenovacaoDetalhes = function() {
        if (solicitarRenovacaoModalDetalhes && solicitarRenovacaoModalDetalhesContent) {
            solicitarRenovacaoModalDetalhesContent.classList.remove('scale-100', 'opacity-100');
            solicitarRenovacaoModalDetalhesContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                solicitarRenovacaoModalDetalhes.classList.add('hidden');
            }, 300);
        }
    }

    // Fechar modais ao clicar fora
    if (desativarHwidModal) {
        desativarHwidModal.addEventListener('click', function(event) {
            if (event.target === desativarHwidModal) { 
                fecharModalDesativar();
            }
        });
    }
    if (solicitarRenovacaoModalDetalhes) {
        solicitarRenovacaoModalDetalhes.addEventListener('click', function(event) {
            if (event.target === solicitarRenovacaoModalDetalhes) {
                fecharModalRenovacaoDetalhes();
            }
        });
    }

    // Fechar modais com a tecla ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (desativarHwidModal && !desativarHwidModal.classList.contains('hidden')) {
                fecharModalDesativar();
            }
            if (solicitarRenovacaoModalDetalhes && !solicitarRenovacaoModalDetalhes.classList.contains('hidden')) {
                fecharModalRenovacaoDetalhes();
            }
        }
    });
});
</script>
<?php ob_end_flush(); // Envia o buffer de saída e o desliga ?>
