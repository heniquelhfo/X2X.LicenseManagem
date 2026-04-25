<?php
/**
 * Página de Visualização de Logs de Auditoria Administrativa
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php'; // Para o título da página, se necessário
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$mensagem_feedback = '';

$LIST_FILTERS_PAGE_ID = 'admin_audit_logs';
$LIST_FILTERS_DEFAULTS = [
    'filtro_data_inicio' => '',
    'filtro_data_fim' => '',
    'filtro_usuario_admin' => '',
    'filtro_acao' => '',
    'filtro_entidade' => '',
    'filtro_id_entidade' => '',
    'filtro_ip' => '',
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            $mensagem_feedback = '<div class="p-3 rounded border border-red-700 bg-red-500/20 text-red-300">Token de segurança inválido. Recarregue a página e tente novamente.</div>';
        } else {
            if ($la === 'limpar_filtros') {
                list_filter_session_clear($LIST_FILTERS_PAGE_ID);
                header('Location: admin_audit_logs.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_data_inicio' => trim($_POST['filtro_data_inicio'] ?? ''),
                    'filtro_data_fim' => trim($_POST['filtro_data_fim'] ?? ''),
                    'filtro_usuario_admin' => trim($_POST['filtro_usuario_admin'] ?? ''),
                    'filtro_acao' => trim($_POST['filtro_acao'] ?? ''),
                    'filtro_entidade' => trim($_POST['filtro_entidade'] ?? ''),
                    'filtro_id_entidade' => trim($_POST['filtro_id_entidade'] ?? ''),
                    'filtro_ip' => trim($_POST['filtro_ip'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: admin_audit_logs.php');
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
                header('Location: admin_audit_logs.php');
                exit;
            }
        }
    }
}

// URLs antigas com query string → sessão + redirect
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_data_inicio'])
        || isset($_GET['filtro_data_fim'])
        || isset($_GET['filtro_usuario_admin'])
        || isset($_GET['filtro_acao'])
        || isset($_GET['filtro_entidade'])
        || isset($_GET['filtro_id_entidade'])
        || isset($_GET['filtro_ip']);
    if ($tem_legacy_query) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_data_inicio' => trim($_GET['filtro_data_inicio'] ?? ''),
            'filtro_data_fim' => trim($_GET['filtro_data_fim'] ?? ''),
            'filtro_usuario_admin' => trim($_GET['filtro_usuario_admin'] ?? ''),
            'filtro_acao' => trim($_GET['filtro_acao'] ?? ''),
            'filtro_entidade' => trim($_GET['filtro_entidade'] ?? ''),
            'filtro_id_entidade' => trim($_GET['filtro_id_entidade'] ?? ''),
            'filtro_ip' => trim($_GET['filtro_ip'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: admin_audit_logs.php');
        exit;
    }
}

$_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_data_inicio = $_fs['filtro_data_inicio'];
$filtro_data_fim = $_fs['filtro_data_fim'];
$filtro_usuario_admin = $_fs['filtro_usuario_admin'];
$filtro_acao_realizada = $_fs['filtro_acao'];
$filtro_entidade = $_fs['filtro_entidade'];
$filtro_id_entidade = $_fs['filtro_id_entidade'];
$filtro_ip = $_fs['filtro_ip'];

// Parâmetros de paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query de contagem e busca com filtros
$base_sql = "FROM adminauditlogs";
$where_clauses = [];
$params = [];

if (!empty($filtro_data_inicio)) { $where_clauses[] = "DATE(data_log) >= :data_inicio"; $params[':data_inicio'] = $filtro_data_inicio; }
if (!empty($filtro_data_fim)) { $where_clauses[] = "DATE(data_log) <= :data_fim"; $params[':data_fim'] = $filtro_data_fim; }
if (!empty($filtro_usuario_admin)) { $where_clauses[] = "nome_usuario_admin LIKE :usuario_admin"; $params[':usuario_admin'] = "%".$filtro_usuario_admin."%"; }
if (!empty($filtro_acao_realizada)) { $where_clauses[] = "acao_realizada LIKE :acao"; $params[':acao'] = "%".$filtro_acao_realizada."%"; }
if (!empty($filtro_entidade)) { $where_clauses[] = "entidade_afetada LIKE :entidade"; $params[':entidade'] = "%".$filtro_entidade."%"; }
if (!empty($filtro_id_entidade)) { $where_clauses[] = "id_entidade_afetada LIKE :id_entidade"; $params[':id_entidade'] = "%".$filtro_id_entidade."%"; }
if (!empty($filtro_ip)) { $where_clauses[] = "ip_origem LIKE :ip"; $params[':ip'] = "%".$filtro_ip."%"; }

$sql_where = "";
if (!empty($where_clauses)) {
    $sql_where = " WHERE " . implode(" AND ", $where_clauses);
}

// Contar total de logs para paginação
$total_logs_stmt = $pdo->prepare("SELECT COUNT(*) " . $base_sql . $sql_where);
$total_logs_stmt->execute($params);
$total_logs = $total_logs_stmt->fetchColumn();
$total_paginas = ceil($total_logs / $limite_por_pagina);

// Buscar logs de auditoria com paginação
$sql_logs = "SELECT *, DATE_FORMAT(data_log, '%d/%m/%Y %H:%i:%s') as data_log_fmt "
            . $base_sql . $sql_where
            . " ORDER BY data_log DESC LIMIT :limit OFFSET :offset";

$stmt_logs = $pdo->prepare($sql_logs);
$stmt_logs->bindParam(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_logs->bindParam(':offset', $offset, PDO::PARAM_INT);

foreach ($params as $key => &$val) { 
    $stmt_logs->bindParam($key, $val);
}
unset($val); 
$stmt_logs->execute(); 
$logs_auditoria = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Logs de Auditoria Administrativa';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Logs de Auditoria -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md bg-red-500 bg-opacity-20 text-red-300 border border-red-700" role="alert">
                    <?php echo $mensagem_feedback; ?>
                </div>
            <?php endif; ?>

            <!-- Audit Log Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-history mr-2 text-yellow-500"></i> Gerenciamento de Logs de Auditoria</h2>
                    <!-- Não há botões de ação principais para logs -->
                </div>

                <!-- Search and Filter -->
                <form action="admin_audit_logs.php" method="POST" id="formFiltrosAuditLogs">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-4 mb-6 items-end">
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_acao">Buscar por Ação</label>
                            <div class="relative">
                                <input type="text" name="filtro_acao" id="filtro_acao" placeholder="Ex: Criação de Produto" class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" value="<?php echo htmlspecialchars($filtro_acao_realizada); ?>">
                                <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                            </div>
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_usuario_admin">Usuário Admin</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_usuario_admin" name="filtro_usuario_admin" type="text" placeholder="Nome do usuário" value="<?php echo htmlspecialchars($filtro_usuario_admin); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_entidade">Entidade Afetada</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_entidade" name="filtro_entidade" type="text" placeholder="Ex: Produto, Licenca" value="<?php echo htmlspecialchars($filtro_entidade); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_id_entidade">ID da Entidade</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_id_entidade" name="filtro_id_entidade" type="text" placeholder="Ex: 123 ou LIC-XYZ" value="<?php echo htmlspecialchars($filtro_id_entidade); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_data_inicio">Data Inicial</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_data_inicio" name="filtro_data_inicio" type="date" value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_data_fim">Data Final</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_data_fim" name="filtro_data_fim" type="date" value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_ip">IP de Origem</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_ip" name="filtro_ip" type="text" placeholder="192.168.0.1" value="<?php echo htmlspecialchars($filtro_ip); ?>">
                        </div>
                    </div>
                </form>
                <div class="flex justify-end flex-wrap gap-2 mt-4" style="padding-bottom: 10px;">
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosAuditLogs">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="admin_audit_logs.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>
            
                <!-- Tabela de Listagem de Logs de Auditoria -->
                <div class="glass-light rounded-lg overflow-hidden mt-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Data/Hora</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Usuário Admin</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ação Realizada</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Entidade</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">ID Entidade</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">IP Origem</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Detalhes</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($logs_auditoria)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="7" class="py-3 px-4 text-center text-gray-400">
                                            Nenhum log de auditoria encontrado com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs_auditoria as $log): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs text-gray-400"><?php echo $log['data_log_fmt']; ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['nome_usuario_admin'] ?: ($log['usuario_id'] ? 'ID: '.$log['usuario_id'] : 'N/A')); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['acao_realizada']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['entidade_afetada'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['id_entidade_afetada'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['ip_origem'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <?php if (!empty($log['detalhes_acao'])): ?>
                                                <button onclick="this.nextElementSibling.classList.toggle('hidden')" class="text-blue-400 hover:text-blue-300"title="Ver Detalhes"><i class="fas fa-eye"></i></button>
                                                <div class="hidden absolute right-5 mt-1 w-auto max-w-md p-3 bg-primary-light border border-gray-700 rounded shadow-lg z-20">
                                                    <pre class="text-xs text-gray-300 bg-primary-dark p-2 rounded whitespace-pre-wrap break-all"><?php echo htmlspecialchars(json_encode(json_decode($log['detalhes_acao']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></pre>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-gray-400">-</span>
                                            <?php endif; ?>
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
                <div class="flex justify-between items-center mt-4 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_logs; ?> logs)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="admin_audit_logs.php" class="inline">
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
                                <form method="post" action="admin_audit_logs.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="admin_audit_logs.php" class="inline">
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

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
