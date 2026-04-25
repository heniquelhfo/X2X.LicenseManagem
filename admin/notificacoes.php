<?php
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php'; // Para buscar get_config_value
require_once __DIR__ . '/../includes/email_helper.php'; // Nosso novo helper de e-mail
require_once __DIR__ . '/../includes/audit_log_helper.php'; // Para registrar a ação de "enviar notificações"
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$mensagem_feedback = '';
$tipo_feedback = '';

// Buscar o número de dias para notificação da configuração
$dias_notificacao_expiracao = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);

// Calcular a data limite para notificação
$data_limite_notificacao = date('Y-m-d', strtotime("+$dias_notificacao_expiracao days"));
$data_hoje = date('Y-m-d');

$LIST_FILTERS_PAGE_ID = 'admin_notificacoes';
$LIST_FILTERS_DEFAULTS = [
    'filtro_codigo_licenca' => '',
    'filtro_nome_cliente' => '',
    'filtro_nome_produto' => '',
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            $mensagem_feedback = 'Token de segurança inválido. Recarregue a página e tente novamente.';
            $tipo_feedback = 'error';
        } else {
            if ($la === 'limpar_filtros') {
                list_filter_session_clear($LIST_FILTERS_PAGE_ID);
                header('Location: notificacoes.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_codigo_licenca' => trim($_POST['filtro_codigo_licenca'] ?? ''),
                    'filtro_nome_cliente' => trim($_POST['filtro_nome_cliente'] ?? ''),
                    'filtro_nome_produto' => trim($_POST['filtro_nome_produto'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: notificacoes.php');
                exit;
            }
            if ($la === 'paginacao') {
                $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
                if ($p < 1) {
                    $p = 1;
                }
                $cur = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
                $cur['pagina'] = $p;
                list_filter_session_set($LIST_FILTERS_PAGE_ID, $cur, $LIST_FILTERS_DEFAULTS);
                header('Location: notificacoes.php');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_codigo_licenca'])
        || isset($_GET['filtro_nome_cliente'])
        || isset($_GET['filtro_nome_produto']);
    if ($tem_legacy_query) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_codigo_licenca' => trim($_GET['filtro_codigo_licenca'] ?? ''),
            'filtro_nome_cliente' => trim($_GET['filtro_nome_cliente'] ?? ''),
            'filtro_nome_produto' => trim($_GET['filtro_nome_produto'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: notificacoes.php');
        exit;
    }
}

$_notif_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_codigo_licenca = $_notif_fs['filtro_codigo_licenca'];
$filtro_nome_cliente = $_notif_fs['filtro_nome_cliente'];
$filtro_nome_produto = $_notif_fs['filtro_nome_produto'];

// Paginação
$limite_por_pagina = 15; // Ou um valor configurável
$pagina_atual = max(1, (int) $_notif_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query para visualização
$base_sql_select = "SELECT 
                        l.id, l.codigo_licenca, l.data_termino_validade,
                        l.data_ultima_notificacao_expiracao,
                        DATEDIFF(l.data_termino_validade, CURDATE()) as dias_restantes,
                        p.nome as nome_produto,
                        cl.nome_cliente, cl.email_cliente,
                        e.nome_fantasia as nome_empresa";
$base_sql_from = " FROM licencas l
                   JOIN produtos p ON l.produto_id = p.id
                   JOIN clientes cl ON l.cliente_id = cl.id
                   LEFT JOIN empresas e ON cl.empresa_id = e.id";

$where_clauses = [];
$params = [];

// Condições base para notificações
$where_clauses[] = "l.data_termino_validade IS NOT NULL";
$where_clauses[] = "l.data_termino_validade <= :data_limite";
$params[':data_limite'] = $data_limite_notificacao;
$where_clauses[] = "(l.data_ultima_notificacao_expiracao IS NULL OR l.data_ultima_notificacao_expiracao < CURDATE())";

// Adicionar filtros do usuário
if (!empty($filtro_codigo_licenca)) {
    $where_clauses[] = "l.codigo_licenca LIKE :codigo_licenca";
    $params[':codigo_licenca'] = "%" . $filtro_codigo_licenca . "%";
}
if (!empty($filtro_nome_cliente)) {
    $where_clauses[] = "cl.nome_cliente LIKE :nome_cliente";
    $params[':nome_cliente'] = "%" . $filtro_nome_cliente . "%";
}
if (!empty($filtro_nome_produto)) {
    $where_clauses[] = "p.nome LIKE :nome_produto";
    $params[':nome_produto'] = "%" . $filtro_nome_produto . "%";
}

$sql_where_clause = " WHERE " . implode(" AND ", $where_clauses);

// Contar total de registros para paginação (com filtros)
$total_registros_stmt = $pdo->prepare("SELECT COUNT(l.id) " . $base_sql_from . $sql_where_clause);
$total_registros_stmt->execute($params);
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Buscar licenças para a página atual (com filtros e paginação)
$sql_licencas_visualizacao = $base_sql_select . $base_sql_from . $sql_where_clause . " ORDER BY l.data_termino_validade ASC LIMIT :limit OFFSET :offset";
$stmt_licencas_visualizacao = $pdo->prepare($sql_licencas_visualizacao);

foreach ($params as $key => &$val) { // Passar por referência para bindParam
    $stmt_licencas_visualizacao->bindParam($key, $val);
}
unset($val); // Quebrar a referência
$stmt_licencas_visualizacao->bindParam(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_licencas_visualizacao->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt_licencas_visualizacao->execute();
$licencas_expirando_visualizacao = $stmt_licencas_visualizacao->fetchAll(PDO::FETCH_ASSOC);

// Licenças com uso próximo do limite (numero_usuarios vs numero_usuarios_ativos_reportado)
$licencas_uso_proximo_limite = [];
try {
    $sql_uso = "SELECT l.id, l.codigo_licenca, l.numero_usuarios, l.numero_usuarios_ativos_reportado,
                p.nome as nome_produto, cl.nome_cliente, cl.email_cliente
                FROM licencas l
                JOIN produtos p ON l.produto_id = p.id
                JOIN clientes cl ON l.cliente_id = cl.id
                WHERE l.numero_usuarios IS NOT NULL AND l.numero_usuarios > 0
                  AND (l.numero_usuarios_ativos_reportado IS NOT NULL AND l.numero_usuarios_ativos_reportado >= GREATEST(1, l.numero_usuarios * 0.8))";
    $licencas_uso_proximo_limite = $pdo->query($sql_uso)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { /* coluna pode não existir */ }

// Envio de notificações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'enviar_notificacoes') {
    // Carregar configurações de SMTP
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
        $mensagem_feedback = "Configurações de SMTP não definidas. Verifique as Configurações do Sistema.";
        $tipo_feedback = 'error';
    } else {
        // Buscar TODAS as licenças que realmente precisam ser notificadas, ignorando filtros de visualização e paginação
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
        $licencas_para_processar_envio = $stmt_para_envio->fetchAll(PDO::FETCH_ASSOC);

        if (empty($licencas_para_processar_envio)) {
            $mensagem_feedback = "Nenhuma licença para notificar no momento (já foram notificadas hoje ou não há licenças expirando).";
            $tipo_feedback = 'info';
        } else {
            $notificacoes_enviadas_count = 0;
            $ids_licencas_processadas = [];
            $falhas_envio = 0;

            try {
                $pdo->beginTransaction();

                $stmt_update_notificacao = $pdo->prepare(
                    "UPDATE licencas SET data_ultima_notificacao_expiracao = CURDATE() 
                     WHERE id = :licenca_id"
                );

                foreach ($licencas_para_processar_envio as $licenca) {
                    if (empty($licenca['email_cliente'])) {
                        error_log("Licença ID {$licenca['id']} não possui e-mail de cliente. Notificação pulada.");
                        continue; // Pula para a próxima licença
                    }

                    $template_path = __DIR__ . '/../templates/email_notificacao_expiracao.html';
                    $email_enviado = enviar_email_notificacao_expiracao(
                        $configSmtp,
                        $licenca['email_cliente'],
                        $licenca['nome_cliente'],
                        $licenca, // Passa todos os dados da licença para o template
                        $template_path
                    );

                    if ($email_enviado) {
                        $stmt_update_notificacao->execute(['licenca_id' => $licenca['id']]);
                        if ($stmt_update_notificacao->rowCount() > 0) {
                            $notificacoes_enviadas_count++;
                            $ids_licencas_processadas[] = $licenca['id'];
                        }
                    } else {
                        $falhas_envio++;
                        error_log("Falha ao enviar e-mail de notificação para licença ID {$licenca['id']}, cliente {$licenca['email_cliente']}");
                    }                
                }

                $pdo->commit();

                if ($notificacoes_enviadas_count > 0) {
                    $log_message = "Envio de notificações de expiração concluído.";
                    $log_details = ['total_licencas_notificadas' => $notificacoes_enviadas_count, 'ids_licencas_notificadas' => $ids_licencas_processadas];
                    if ($falhas_envio > 0) {
                        $log_message .= " Falhas no envio: " . $falhas_envio;
                        $log_details['falhas_envio'] = $falhas_envio;
                    }
                    registrar_log_admin($pdo, $log_message, "Notificacao", null, $log_details);
                    $mensagem_feedback = "Envio de notificações concluído para " . $notificacoes_enviadas_count . " licença(s). " . ($falhas_envio > 0 ? $falhas_envio . " e-mail(s) falharam ao enviar." : "Todas foram marcadas como notificadas hoje.");
                    $tipo_feedback = 'success';
                } else {
                    $mensagem_feedback = "Nenhuma licença necessitava de notificação ou falha ao marcar como notificadas.";
                    $tipo_feedback = 'info';
                }

            } catch (PDOException $e) {
                $pdo->rollBack();
                $mensagem_feedback = "Erro durante o processo de envio de notificações: " . $e->getMessage();
                $tipo_feedback = 'error';
                error_log("Erro ao enviar notificações: " . $e->getMessage());
            }
        }
    }
    // Redirecionar para limpar o POST e mostrar a mensagem
    header('Location: notificacoes.php');
    exit;
}

$page_title = 'Notificações de Licenças Expirando';
require_once __DIR__ . '/../includes/admin_header.php'; 
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Notificações -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">
            
            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php echo $tipo_feedback === 'success' ? 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700' : ($tipo_feedback === 'info' ? 'bg-blue-500 bg-opacity-20 text-blue-300 border border-blue-700' : 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'); ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback); ?>
                </div>
            <?php endif; ?>

            <!-- Notifications Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-bell-on mr-2 text-yellow-500"></i> Licenças Próximas da Expiração</h2>
                    <?php // O formulário foi removido, o botão agora será tratado por JS ?>
                    <!-- <form action="notificacoes.php" method="POST">
                        <input type="hidden" name="acao" value="enviar_notificacoes">
                        <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                            <i class="fas fa-paper-plane mr-2"></i> Enviar Notificações
                        </button>
                    </form>-->
                    <?php //endif; ?>
                    <button id="btnEnviarTodasNotificacoes" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-paper-plane mr-2"></i> Enviar Todas as Notificações
                    </button>

                </div>

                <div class="border-b border-gray-700 mb-6 pb-4">
                     <p class="text-gray-300">Listando licenças que precisam de notificação e expiram nos próximos <strong class="text-yellow-400"><?php echo $dias_notificacao_expiracao; ?></strong> dias (até <strong class="text-yellow-400"><?php echo date('d/m/Y', strtotime($data_limite_notificacao)); ?></strong>).</p>
                     <p class="text-sm text-gray-400 mt-1">O botão "Enviar Notificações" processará todas as licenças elegíveis, independentemente dos filtros de visualização abaixo.</p>
                </div>

                <?php if (!empty($licencas_uso_proximo_limite)): ?>
                <div class="mb-6 p-4 rounded-lg bg-amber-500 bg-opacity-10 border border-amber-600">
                    <h3 class="text-lg font-semibold text-amber-400 mb-2"><i class="fas fa-users mr-2"></i> Uso próximo do limite (usuários)</h3>
                    <p class="text-sm text-gray-400 mb-3">Licenças com limite por usuário em que o uso reportado é ≥ 80% do limite.</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b border-gray-600 text-gray-300"><th class="text-left py-2 px-2">Licença</th><th class="text-left py-2 px-2">Produto</th><th class="text-left py-2 px-2">Cliente</th><th class="text-center py-2 px-2">Limite</th><th class="text-center py-2 px-2">Reportado</th></tr></thead>
                            <tbody class="text-gray-300">
                                <?php foreach ($licencas_uso_proximo_limite as $lu): ?>
                                <tr class="border-b border-gray-700"><td class="py-2 px-2 font-mono"><?php echo htmlspecialchars($lu['codigo_licenca']); ?></td><td class="py-2 px-2"><?php echo htmlspecialchars($lu['nome_produto']); ?></td><td class="py-2 px-2"><?php echo htmlspecialchars($lu['nome_cliente']); ?></td><td class="py-2 px-2 text-center"><?php echo (int)$lu['numero_usuarios']; ?></td><td class="py-2 px-2 text-center text-amber-400"><?php echo (int)($lu['numero_usuarios_ativos_reportado'] ?? 0); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            
                <!-- Filtros -->
                <form action="notificacoes.php" method="POST" class="mb-6">
                    <?php echo csrf_field(); ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label for="filtro_codigo_licenca" class="block text-sm font-medium text-gray-300 mb-1">Cód. Licença</label>
                            <input type="text" name="filtro_codigo_licenca" id="filtro_codigo_licenca" value="<?php echo htmlspecialchars($filtro_codigo_licenca); ?>" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500">
                        </div>
                        <div>
                            <label for="filtro_nome_cliente" class="block text-sm font-medium text-gray-300 mb-1">Cliente</label>
                            <input type="text" name="filtro_nome_cliente" id="filtro_nome_cliente" value="<?php echo htmlspecialchars($filtro_nome_cliente); ?>" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500">
                        </div>
                        <div>
                            <label for="filtro_nome_produto" class="block text-sm font-medium text-gray-300 mb-1">Produto</label>
                            <input type="text" name="filtro_nome_produto" id="filtro_nome_produto" value="<?php echo htmlspecialchars($filtro_nome_produto); ?>" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500">
                        </div>
                        <div class="flex space-x-2">
                            <button type="submit" name="listagem_acao" value="aplicar_filtros" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition w-full">
                                <i class="fas fa-filter mr-1"></i> Filtrar
                            </button>
                            <button type="submit" name="listagem_acao" value="limpar_filtros" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition w-full">
                                Limpar
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Tabela de Listagem de Licenças Expirando -->
                <div class="glass-light rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Código Licença</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Produto</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cliente</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">E-mail Cliente</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Data Expiração</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Última Notif.</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase tracking-wider">Dias Rest.</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase tracking-wider">Ação</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($licencas_expirando_visualizacao)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="8" class="py-3 px-4 text-center text-gray-400">Nenhuma licença precisando de notificação hoje.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($licencas_expirando_visualizacao as $licenca): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs">
                                            <a href="licenca_detalhes.php?id=<?php echo $licenca['id']; ?>" class="text-yellow-400 hover:text-yellow-300 font-mono"><?php echo htmlspecialchars($licenca['codigo_licenca']); ?></a>
                                        </td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['nome_produto']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['nome_cliente'] . ($licenca['nome_empresa'] ? ' ('.$licenca['nome_empresa'].')' : '')); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($licenca['email_cliente'] ?: 'N/A'); ?></td>
                                        <td class="py-3 px-4 text-xs text-red-400 font-semibold"><?php echo date('d/m/Y', strtotime($licenca['data_termino_validade'])); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo $licenca['data_ultima_notificacao_expiracao'] ? date('d/m/Y', strtotime($licenca['data_ultima_notificacao_expiracao'])) : 'Nunca'; ?></td>
                                        <td class="py-3 px-4 text-xs text-center"><?php echo $licenca['dias_restantes']; ?></td>
                                        <td class="py-3 px-4 text-xs text-center">
                                            <button title="Enviar Notificação Individual" class="btn-enviar-individual text-blue-400 hover:text-blue-300" data-licenca-id="<?php echo $licenca['id']; ?>" data-cliente-nome="<?php echo htmlspecialchars($licenca['nome_cliente']); ?>">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </td>                                        
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                <div class="flex justify-between items-center mt-6 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> licenças para notificar)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="notificacoes.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Página anterior"><i class="fas fa-chevron-left"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-left"></i></button>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <?php if ($i === (int) $pagina_atual): ?>
                                <span class="bg-yellow-500 text-black px-3 py-1 rounded-lg font-medium"><?php echo $i; ?></span>
                            <?php else: ?>
                                <form method="post" action="notificacoes.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="notificacoes.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Próxima página"><i class="fas fa-chevron-right"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-right"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalOverlay = document.getElementById('modalEnvioNotificacoesOverlay');
    const modal = document.getElementById('modalEnvioNotificacoes');
    const modalTitle = document.getElementById('modalEnvioNotificacoesTitle');
    const modalBody = document.getElementById('modalEnvioNotificacoesBody');
    const statusGeralEnvio = document.getElementById('statusGeralEnvio');
    const progressoDetalhadoEnvio = document.getElementById('progressoDetalhadoEnvio');
    const resumoEnvioContainer = document.getElementById('resumoEnvioContainer');
    const resumoTexto = document.getElementById('resumoTexto');
    const btnFecharModal = document.getElementById('btnFecharModalEnvio');
    const closeModalButton = document.getElementById('closeModalEnvioNotificacoes');

    function abrirModal() {
        modalTitle.textContent = 'Processando Notificações...';
        statusGeralEnvio.textContent = 'Aguarde, iniciando o processo de envio...';
        progressoDetalhadoEnvio.innerHTML = '';
        resumoEnvioContainer.classList.add('hidden');
        btnFecharModal.classList.add('hidden');
        modalOverlay.classList.remove('hidden');
        modal.classList.remove('hidden');
        // Forçar reflow para a transição funcionar
        void modal.offsetWidth;
        modal.classList.remove('opacity-0', 'scale-95');
        modal.classList.add('opacity-100', 'scale-100');
    }

    function fecharModal() {
        modal.classList.remove('opacity-100', 'scale-100');
        modal.classList.add('opacity-0', 'scale-95');
        setTimeout(() => {
            modalOverlay.classList.add('hidden');
            modal.classList.add('hidden');
            window.location.reload(); // Recarrega a página para ver as atualizações
        }, 300);
    }

    btnFecharModal.addEventListener('click', fecharModal);
    closeModalButton.addEventListener('click', fecharModal);
    modalOverlay.addEventListener('click', function(event) {
        if (event.target === modalOverlay && !btnFecharModal.classList.contains('hidden')) {
            fecharModal();
        }
    });

    async function processarEnvio(licencaId = null) {
        abrirModal();
        let url = '<?php echo $project_base_url; ?>/admin/ajax_handlers/enviar_notificacoes_handler.php';
        let formData = new FormData();
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfMeta && csrfMeta.getAttribute('content')) {
            formData.append('_csrf_token', csrfMeta.getAttribute('content'));
        }

        if (licencaId) {
            formData.append('licenca_id', licencaId);
            modalTitle.textContent = `Enviando notificação para licença ID ${licencaId}...`;
        } else {
            formData.append('acao', 'enviar_todas');
            modalTitle.textContent = 'Enviando todas as notificações...';
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            const resultado = await response.json();
            console.log('Resposta do Handler AJAX:', resultado); // Adicionado para depuração

            modalTitle.textContent = 'Processamento Concluído';
            statusGeralEnvio.textContent = resultado.message_geral || 'Processo finalizado.';
            progressoDetalhadoEnvio.innerHTML = ''; // Limpa o progresso anterior

            if (resultado.details && resultado.details.length > 0) {
                resultado.details.forEach(detalhe => {
                    const p = document.createElement('p');
                    let statusIcon = detalhe.status === 'enviado' ? '<i class="fas fa-check-circle text-green-400"></i>' : '<i class="fas fa-times-circle text-red-400"></i>';
                    p.innerHTML = `${statusIcon} Licença ${detalhe.codigo_licenca} para ${detalhe.email_cliente}: ${detalhe.message_individual}`;
                    progressoDetalhadoEnvio.appendChild(p);
                });
            } else if (resultado.message_geral && (!resultado.details || resultado.details.length === 0)) {
                // Se há uma mensagem geral e nenhum detalhe específico, exibe a mensagem geral no corpo.
                // Isso cobre casos como "Nenhuma licença para notificar" ou erros de configuração SMTP.
                const p = document.createElement('p');
                p.textContent = resultado.message_geral;
                progressoDetalhadoEnvio.appendChild(p);
            }


            if (resultado.resumo) {
                resumoTexto.textContent = resultado.resumo;
                resumoEnvioContainer.classList.remove('hidden');
            }

        } catch (error) {
            console.error('Erro no AJAX:', error);
            modalTitle.textContent = 'Erro no Processamento';
            statusGeralEnvio.textContent = 'Ocorreu um erro ao tentar enviar as notificações.';
            progressoDetalhadoEnvio.innerHTML = `<p class="text-red-400">Detalhes do erro: ${error.message}. Verifique o console.</p>`;
        } finally {
            btnFecharModal.classList.remove('hidden');
        }
    }

    document.getElementById('btnEnviarTodasNotificacoes').addEventListener('click', function() {
        processarEnvio();
    });

    document.querySelectorAll('.btn-enviar-individual').forEach(button => {
        button.addEventListener('click', function() {
            const licencaId = this.dataset.licencaId;
            const clienteNome = this.dataset.clienteNome;
            if (confirm(`Tem certeza que deseja enviar a notificação para o cliente ${clienteNome} (Licença ID: ${licencaId})?`)) {
                processarEnvio(licencaId);
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>