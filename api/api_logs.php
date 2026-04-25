<?php
/**
 * Página de Visualização de Logs da API
 */

session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$mensagem_feedback = '';

$LIST_FILTERS_PAGE_ID = 'api_api_logs';
$LIST_FILTERS_DEFAULTS = ['pagina' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao']) && $_POST['listagem_acao'] === 'paginacao') {
    if (!csrf_validate()) {
        header('Location: api_logs.php');
        exit;
    }
    $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
    if ($p < 1) {
        $p = 1;
    }
    list_filter_session_set($LIST_FILTERS_PAGE_ID, ['pagina' => $p], $LIST_FILTERS_DEFAULTS);
    header('Location: api_logs.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['pagina'])) {
    $p = max(1, (int) $_GET['pagina']);
    list_filter_session_set($LIST_FILTERS_PAGE_ID, ['pagina' => $p], $LIST_FILTERS_DEFAULTS);
    header('Location: api_logs.php');
    exit;
}

$_api_logs_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);

// Parâmetros de paginação (sessão; URL sem query string)
$limite_por_pagina = 25;
$pagina_atual = max(1, (int) $_api_logs_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Contar total de logs para paginação
$total_logs_stmt = $pdo->query("SELECT COUNT(*) FROM apilogs");
$total_logs = $total_logs_stmt->fetchColumn();
$total_paginas = (int) ceil($total_logs / $limite_por_pagina);

// Buscar logs da API com paginação
$sql_logs = "SELECT *, DATE_FORMAT(data_log, '%d/%m/%Y %H:%i:%s') as data_log_fmt 
             FROM apilogs 
             ORDER BY data_log DESC 
             LIMIT :limit OFFSET :offset";
$stmt_logs = $pdo->prepare($sql_logs);
$stmt_logs->bindParam(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_logs->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt_logs->execute();
$logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Logs da API';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Logs da API -->
<div class="flex-1 flex flex-col overflow-hidden">
    <header class="bg-white shadow p-4 flex justify-between items-center">
        <h1 class="text-2xl font-semibold text-gray-800"><?php echo htmlspecialchars($page_title); ?></h1>
        <div><span class="text-gray-600">Usuário: <?php echo htmlspecialchars($_SESSION['nome_usuario'] ?? 'Admin'); ?></span></div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4"><?php echo $mensagem_feedback; ?></div>
            <?php endif; ?>

            <!-- Tabela de Listagem de Logs -->
            <div class="bg-white shadow-md rounded my-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full leading-normal">
                        <thead>
                            <tr>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Data/Hora</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Endpoint</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">IP Origem</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Licença Tentada</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">HW ID Tentado</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status Licença</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Mensagem</th>
                                <th class="px-5 py-3 border-b-2 border-gray-200 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">HTTP Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="8" class="px-5 py-5 border-b border-gray-200 bg-white text-sm text-center text-gray-500">
                                        Nenhum log da API encontrado.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap"><?php echo $log['data_log_fmt']; ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap"><?php echo htmlspecialchars($log['endpoint']); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap"><?php echo htmlspecialchars($log['ip_origem']); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap font-mono text-xs"><?php echo htmlspecialchars($log['licenca_key_tentativa'] ?: '-'); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap font-mono text-xs"><?php echo htmlspecialchars($log['hardware_id_tentativa'] ?: '-'); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap"><?php echo htmlspecialchars($log['status_licenca_retornado']); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap text-xs"><?php echo htmlspecialchars(substr($log['mensagem_retornada'], 0, 100)) . (strlen($log['mensagem_retornada']) > 100 ? '...' : ''); ?></p></td>
                                    <td class="px-5 py-5 border-b border-gray-200 bg-white text-sm"><p class="text-gray-900 whitespace-no-wrap"><?php echo htmlspecialchars($log['status_resposta_http']); ?></p></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Paginação Simples -->
                <?php if ($total_paginas > 1): ?>
                <div class="px-5 py-5 bg-white border-t flex flex-col xs:flex-row items-center xs:justify-between">
                    <div class="inline-flex mt-2 xs:mt-0">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="api_logs.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                <button type="submit" class="text-sm bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-2 px-4 rounded-l">Anterior</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="api_logs.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                <button type="submit" class="text-sm bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-2 px-4 rounded-r">Próxima</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <span class="text-xs xs:text-sm text-gray-900">Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_logs; ?> logs)</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
