<?php
/**
 * Página de Visualização de Logs da API
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$mensagem_feedback = '';

$LIST_FILTERS_PAGE_ID = 'admin_api_logs';
$LIST_FILTERS_DEFAULTS = [
    'filtro_data_inicio' => '',
    'filtro_data_fim' => '',
    'filtro_endpoint' => '',
    'filtro_metodo_http' => '',
    'filtro_status_http' => '',
    'filtro_licenca_key' => '',
    'filtro_hardware_id' => '',
    'filtro_status_licenca' => '',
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
                header('Location: api_logs.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_data_inicio' => trim($_POST['filtro_data_inicio'] ?? ''),
                    'filtro_data_fim' => trim($_POST['filtro_data_fim'] ?? ''),
                    'filtro_endpoint' => trim($_POST['filtro_endpoint'] ?? ''),
                    'filtro_metodo_http' => trim($_POST['filtro_metodo_http'] ?? ''),
                    'filtro_status_http' => trim($_POST['filtro_status_http'] ?? ''),
                    'filtro_licenca_key' => trim($_POST['filtro_licenca_key'] ?? ''),
                    'filtro_hardware_id' => trim($_POST['filtro_hardware_id'] ?? ''),
                    'filtro_status_licenca' => trim($_POST['filtro_status_licenca'] ?? ''),
                    'filtro_ip' => trim($_POST['filtro_ip'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: api_logs.php');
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
                header('Location: api_logs.php');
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
        || isset($_GET['filtro_endpoint'])
        || isset($_GET['filtro_metodo_http'])
        || isset($_GET['filtro_status_http'])
        || isset($_GET['filtro_licenca_key'])
        || isset($_GET['filtro_hardware_id'])
        || isset($_GET['filtro_status_licenca'])
        || isset($_GET['filtro_ip']);
    if ($tem_legacy_query) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_data_inicio' => trim($_GET['filtro_data_inicio'] ?? ''),
            'filtro_data_fim' => trim($_GET['filtro_data_fim'] ?? ''),
            'filtro_endpoint' => trim($_GET['filtro_endpoint'] ?? ''),
            'filtro_metodo_http' => trim($_GET['filtro_metodo_http'] ?? ''),
            'filtro_status_http' => trim($_GET['filtro_status_http'] ?? ''),
            'filtro_licenca_key' => trim($_GET['filtro_licenca_key'] ?? ''),
            'filtro_hardware_id' => trim($_GET['filtro_hardware_id'] ?? ''),
            'filtro_status_licenca' => trim($_GET['filtro_status_licenca'] ?? ''),
            'filtro_ip' => trim($_GET['filtro_ip'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: api_logs.php');
        exit;
    }
}

$_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_data_inicio = $_fs['filtro_data_inicio'];
$filtro_data_fim = $_fs['filtro_data_fim'];
$filtro_endpoint = $_fs['filtro_endpoint'];
$filtro_metodo_http = $_fs['filtro_metodo_http'];
$filtro_status_http = $_fs['filtro_status_http'];
$filtro_licenca_key = $_fs['filtro_licenca_key'];
$filtro_hardware_id = $_fs['filtro_hardware_id'];
$filtro_status_licenca_retornado = $_fs['filtro_status_licenca'];
$filtro_ip = $_fs['filtro_ip'];

// Parâmetros de paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query de contagem e busca com filtros
$base_sql = "FROM apilogs";
$where_clauses = [];
$params = [];

if (!empty($filtro_data_inicio)) { $where_clauses[] = "DATE(data_log) >= :data_inicio"; $params[':data_inicio'] = $filtro_data_inicio; }
if (!empty($filtro_data_fim)) { $where_clauses[] = "DATE(data_log) <= :data_fim"; $params[':data_fim'] = $filtro_data_fim; }
if (!empty($filtro_endpoint)) { $where_clauses[] = "endpoint LIKE :endpoint"; $params[':endpoint'] = "%".$filtro_endpoint."%"; }
if (!empty($filtro_metodo_http)) { $where_clauses[] = "metodo_http = :metodo_http"; $params[':metodo_http'] = $filtro_metodo_http; }
if (!empty($filtro_status_http)) { $where_clauses[] = "status_resposta_http = :status_http"; $params[':status_http'] = $filtro_status_http; }
if (!empty($filtro_licenca_key)) { $where_clauses[] = "licenca_key_tentativa LIKE :licenca_key"; $params[':licenca_key'] = "%".$filtro_licenca_key."%"; }
if (!empty($filtro_hardware_id)) { $where_clauses[] = "hardware_id_tentativa LIKE :hardware_id"; $params[':hardware_id'] = "%".$filtro_hardware_id."%"; }
if (!empty($filtro_status_licenca_retornado)) { $where_clauses[] = "status_licenca_retornado = :status_licenca"; $params[':status_licenca'] = $filtro_status_licenca_retornado; }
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

// Buscar logs da API com paginação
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
$logs_api = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Logs da API';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Logs da API -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md bg-red-500 bg-opacity-20 text-red-300 border border-red-700" role="alert">
                    <?php echo $mensagem_feedback; ?>
                </div>
            <?php endif; ?>

            <!-- API Log Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-network-wired mr-2 text-yellow-500"></i> Gerenciamento de Logs da API</h2>
                    <!-- Não há botões de ação principais para logs -->
                </div>

                <!-- Search and Filter -->
                <form action="api_logs.php" method="POST" id="formFiltrosApiLogs">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-x-6 gap-y-4 mb-6 items-end">
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_licenca_key">Buscar por Chave de Licença</label>
                            <div class="relative">
                                <input type="text" name="filtro_licenca_key" id="filtro_licenca_key" placeholder="LIC-XXXX" class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" value="<?php echo htmlspecialchars($filtro_licenca_key); ?>">
                                <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                            </div>
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_endpoint">Endpoint</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_endpoint" name="filtro_endpoint" type="text" placeholder="Ex: validate_license.php" value="<?php echo htmlspecialchars($filtro_endpoint); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_metodo_http">Método HTTP</label>
                            <select id="filtro_metodo_http" name="filtro_metodo_http" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm">
                                <option value="" class="bg-gray-800">Todos</option>
                                <option value="GET" <?php echo ($filtro_metodo_http == 'GET') ? 'selected' : ''; ?> class="bg-gray-800">GET</option>
                                <option value="POST" <?php echo ($filtro_metodo_http == 'POST') ? 'selected' : ''; ?> class="bg-gray-800">POST</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_status_http">Status HTTP</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_status_http" name="filtro_status_http" type="number" placeholder="Ex: 200" value="<?php echo htmlspecialchars($filtro_status_http); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_hardware_id">Hardware ID</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_hardware_id" name="filtro_hardware_id" type="text" placeholder="ID da máquina" value="<?php echo htmlspecialchars($filtro_hardware_id); ?>">
                        </div>
                        <div>
                            <label class="block text-gray-400 mb-1 text-sm" for="filtro_status_licenca">Status Licença Retornado</label>
                            <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300 text-sm" id="filtro_status_licenca" name="filtro_status_licenca" type="text" placeholder="Ex: valid, expired" value="<?php echo htmlspecialchars($filtro_status_licenca_retornado); ?>">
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
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosApiLogs">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="api_logs.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>
            
                <!-- Tabela de Listagem de Logs da API -->
                <div class="glass-light rounded-lg overflow-hidden mt-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Data/Hora</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Endpoint</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Método</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">IP</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase tracking-wider">Status HTTP</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Licença</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">HW ID</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Status Licença</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Detalhes</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($logs_api)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="9" class="py-3 px-4 text-center text-gray-400">
                                            Nenhum log da API encontrado com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs_api as $log): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs text-gray-400"><?php echo $log['data_log_fmt']; ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['endpoint']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['metodo_http']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($log['ip_origem'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs text-center <?php echo ($log['status_resposta_http'] >= 200 && $log['status_resposta_http'] < 300) ? 'text-green-400' : 'text-red-400'; ?>"><?php echo htmlspecialchars($log['status_resposta_http']); ?></td>
                                        <td class="py-3 px-4 text-xs font-mono"><?php echo htmlspecialchars($log['licenca_key_tentativa'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs font-mono"><?php echo htmlspecialchars($log['hardware_id_tentativa'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <span class="px-2 py-1 rounded-full text-xs <?php 
                                                $status_class = 'bg-gray-500/10 text-gray-400'; // default
                                                if ($log['status_licenca_retornado'] === 'valid') $status_class = 'bg-green-500/10 text-green-400';
                                                else if ($log['status_licenca_retornado'] === 'expired') $status_class = 'bg-yellow-500/10 text-yellow-400';
                                                else if (in_array($log['status_licenca_retornado'], ['not_found', 'revoked', 'inactive_product', 'invalid_request'])) $status_class = 'bg-red-500/10 text-red-400';
                                                else if ($log['status_licenca_retornado'] === 'max_activations') $status_class = 'bg-orange-500/10 text-orange-400';
                                                echo $status_class;
                                            ?>">
                                                <?php echo htmlspecialchars($log['status_licenca_retornado'] ?: '-'); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-xs">
                                            <?php if (!empty($log['parametros_request']) || !empty($log['corpo_resposta'])): ?>
                                                <button onclick="this.nextElementSibling.classList.toggle('hidden')" class="text-blue-400 hover:text-blue-300" title="Ver Detalhes"><i class="fas fa-eye"></i></button>
                                                <div class="hidden absolute right-5 mt-1 w-auto max-w-md p-3 bg-primary-light border border-gray-700 rounded shadow-lg z-20">
                                                    <?php if(!empty($log['parametros_request'])): ?>
                                                        <p class="text-sm font-semibold text-white mb-1">Parâmetros:</p>
                                                        <pre class="text-xs text-gray-300 bg-primary-dark p-2 rounded whitespace-pre-wrap break-all"><?php echo htmlspecialchars(json_encode(json_decode($log['parametros_request']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></pre>
                                                    <?php endif; ?>
                                                    <?php if(!empty($log['corpo_resposta'])): ?>
                                                        <p class="text-sm font-semibold text-white mt-2 mb-1">Resposta:</p>
                                                        <pre class="text-xs text-gray-300 bg-primary-dark p-2 rounded whitespace-pre-wrap break-all"><?php echo htmlspecialchars(json_encode(json_decode($log['corpo_resposta']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></pre>
                                                    <?php endif; ?>
                                                    <?php if(!empty($log['mensagem_retornada'])): ?>
                                                        <p class="text-sm font-semibold text-white mt-2 mb-1">Mensagem API:</p>
                                                        <p class="text-xs text-gray-300 bg-primary-dark p-2 rounded"><?php echo htmlspecialchars($log['mensagem_retornada']); ?></p>
                                                    <?php endif; ?>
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
                            <form method="post" action="api_logs.php" class="inline">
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
                                <form method="post" action="api_logs.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="api_logs.php" class="inline">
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
