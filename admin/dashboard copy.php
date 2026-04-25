<?php
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';

// A verificação de login e tipo de usuário agora é primariamente feita no admin_header.php
// Se admin_header.php for incluído corretamente, esta verificação aqui é uma redundância segura.
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
    // Determinar o caminho base do projeto de forma mais dinâmica para o redirecionamento
    $protocol_local = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host_local = $_SERVER['HTTP_HOST'];
    $base_project_path_local = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    if ($base_project_path_local === '/' || $base_project_path_local === '\\') {
        $base_project_path_local = '';
    }
    header("Location: " . $base_project_path_local . "/login.php");
    exit;
}

$page_title = 'Dashboard';
// $project_base_url é definido no admin_header.php e pode ser usado aqui se necessário,
// mas para os links do dropdown, usaremos o caminho absoluto conhecido para simplificar.
require_once __DIR__ . '/../includes/admin_header.php'; // Define $project_base_url
require_once __DIR__ . '/../includes/admin_sidebar.php';

// Buscar estatísticas
$total_produtos = $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn();
$total_clientes = $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$total_licencas = $pdo->query("SELECT COUNT(*) FROM licencas")->fetchColumn();

$licencas_por_status_stmt = $pdo->query("SELECT status_licenca, COUNT(*) as total FROM licencas GROUP BY status_licenca");
$licencas_por_status = $licencas_por_status_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Últimos 5 logs da API
$ultimos_logs_stmt = $pdo->query("SELECT *, DATE_FORMAT(data_log, '%d/%m/%Y %H:%i') as data_log_fmt
                                  FROM apilogs
                                  ORDER BY data_log DESC
                                  LIMIT 5");
$ultimos_logs = $ultimos_logs_stmt->fetchAll();

// Preparar dados para o gráfico de Licenças por Status
$licencas_status_labels = [];
$licencas_status_data = [];
$licencas_status_colors = ['#36A2EB', '#FF6384', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#C9CBCF'];

if (!empty($licencas_por_status)) {
    $licencas_status_labels = array_keys($licencas_por_status);
    $licencas_status_data = array_values($licencas_por_status);
}

// Dados para o gráfico de Licenças Criadas nos Últimos 7 Dias
$licencas_ultimos_dias_labels = [];
$licencas_ultimos_dias_data = [];
$dias_para_buscar = 7;

try {
    $sql_licencas_recentes = "SELECT DATE(data_criacao) as dia_criacao, COUNT(*) as total
                              FROM licencas
                              WHERE data_criacao >= CURDATE() - INTERVAL :dias_interval DAY
                              GROUP BY DATE(data_criacao)
                              ORDER BY DATE(data_criacao) ASC";
    $stmt_licencas_recentes = $pdo->prepare($sql_licencas_recentes);
    $stmt_licencas_recentes->bindParam(':dias_interval', $dias_para_buscar, PDO::PARAM_INT);
    $stmt_licencas_recentes->execute();
    $licencas_recentes_raw = $stmt_licencas_recentes->fetchAll(PDO::FETCH_ASSOC);

    for ($i = $dias_para_buscar - 1; $i >= 0; $i--) {
        $data_iter = date('Y-m-d', strtotime("-$i days"));
        $licencas_ultimos_dias_labels[] = date('d/m', strtotime($data_iter));
        $total_no_dia = 0;
        foreach ($licencas_recentes_raw as $row) {
            if ($row['dia_criacao'] == $data_iter) {
                $total_no_dia = (int)$row['total'];
                break;
            }
        }
        $licencas_ultimos_dias_data[] = $total_no_dia;
    }
} catch (PDOException $e) {
    // error_log("Erro ao buscar licenças recentes para dashboard: " . $e->getMessage());
}

?>

<!-- Conteúdo Principal do Dashboard -->
<div class="flex-1 flex flex-col overflow-hidden">
    <!-- Header da Página de Conteúdo -->
    <header class="bg-white shadow p-4 flex justify-between items-center sticky top-0 z-10">
        <div class="flex items-center">
            <button id="mobileMenuButton" class="text-gray-600 focus:outline-none md:hidden mr-4">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            <h1 class="text-xl md:text-2xl font-semibold text-gray-800"><?php echo htmlspecialchars($page_title); ?></h1>
        </div>

        <!-- Dropdown do Perfil -->
        <div class="relative">
            <button id="userMenuButton" class="flex items-center text-gray-600 focus:outline-none">
                <span class="mr-2 hidden md:inline"><?php echo htmlspecialchars($_SESSION['nome_usuario'] ?? 'Admin'); ?></span>
                <i class="fas fa-user-circle fa-lg"></i>
                <i class="fas fa-caret-down ml-1"></i>
            </button>
            <div id="userMenuDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50">
                <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/meu_perfil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Meu Perfil</a>
                <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/configuracoes.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Configurações</a>
                <hr class="my-1 border-gray-200">
                <a href="<?php echo htmlspecialchars($project_base_url); ?>/../admin/logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Sair</a>
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
        <div class="container mx-auto">
            <!-- Cards de Estatísticas -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                <div class="bg-white shadow-lg rounded-md p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-500 bg-opacity-75"><i class="fas fa-box-open fa-2x text-white"></i></div>
                        <div class="ml-4">
                            <p class="text-2xl font-semibold text-gray-700"><?php echo $total_produtos; ?></p>
                            <p class="text-gray-500">Produtos Cadastrados</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white shadow-lg rounded-md p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-500 bg-opacity-75"><i class="fas fa-users fa-2x text-white"></i></div>
                        <div class="ml-4">
                            <p class="text-2xl font-semibold text-gray-700"><?php echo $total_clientes; ?></p>
                            <p class="text-gray-500">Clientes Cadastrados</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white shadow-lg rounded-md p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-500 bg-opacity-75"><i class="fas fa-key fa-2x text-white"></i></div>
                        <div class="ml-4">
                            <p class="text-2xl font-semibold text-gray-700"><?php echo $total_licencas; ?></p>
                            <p class="text-gray-500">Licenças Geradas</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Licenças por Status e Últimos Logs -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Card Licenças por Status -->
                <div class="bg-white shadow-lg rounded-md p-6">
                    <h3 class="text-lg font-semibold text-gray-700 mb-3">Licenças por Status</h3>
                    <?php if (!empty($licencas_status_labels)): ?>
                        <div class="w-full h-64 md:h-72 lg:h-80">
                            <canvas id="licencasStatusChart"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500">Nenhuma licença encontrada para exibir no gráfico.</p>
                    <?php endif; ?>
                </div>

                <!-- Card Últimos Logs da API -->
                <div class="bg-white shadow-lg rounded-md p-6">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="text-lg font-semibold text-gray-700">Últimos Logs da API</h3>
                        <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/api_logs.php" class="text-sm text-blue-500 hover:text-blue-700">Ver todos</a>
                    </div>
                    <?php if (!empty($ultimos_logs)): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-gray-600">
                                        <th class="pb-2">Data</th>
                                        <th class="pb-2">Licença</th>
                                        <th class="pb-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ultimos_logs as $log): ?>
                                        <tr class="border-b border-gray-200 last:border-b-0">
                                            <td class="py-2 text-gray-500"><?php echo $log['data_log_fmt']; ?></td>
                                            <td class="py-2 text-gray-700 font-mono text-xs"><?php echo htmlspecialchars($log['licenca_key_tentativa'] ?: '-'); ?></td>
                                            <td class="py-2">
                                                <span class="px-2 py-1 text-xs rounded-full
                                                    <?php
                                                        switch ($log['status_licenca_retornado']) {
                                                            case 'valid': echo 'bg-green-100 text-green-700'; break;
                                                            case 'expired': echo 'bg-yellow-100 text-yellow-700'; break;
                                                            case 'not_found': echo 'bg-red-100 text-red-700'; break;
                                                            case 'max_activations': echo 'bg-orange-100 text-orange-700'; break;
                                                            default: echo 'bg-gray-100 text-gray-700'; break;
                                                        }
                                                    ?>">
                                                    <?php echo htmlspecialchars($log['status_licenca_retornado']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500">Nenhum log da API encontrado recentemente.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Gráfico de Licenças Criadas Recentemente -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <div class="bg-white shadow-lg rounded-md p-6 lg:col-span-2">
                    <h3 class="text-lg font-semibold text-gray-700 mb-3">Licenças Criadas (Últimos <?php echo $dias_para_buscar; ?> Dias)</h3>
                    <?php if (!empty($licencas_ultimos_dias_labels)): ?>
                        <div class="w-full h-64 md:h-72 lg:h-80">
                            <canvas id="licencasRecentesChart"></canvas>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500">Não há dados de licenças recentes para exibir.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
// O script dos gráficos foi movido para admin_footer.php para ser incluído globalmente
// e só será executado se as variáveis de dados dos gráficos estiverem definidas.
?>
