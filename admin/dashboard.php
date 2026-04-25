<?php
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/admin_functions.php'; 
require_once __DIR__ . '/../includes/audit_log_helper.php'; 

$page_title = 'Dashboard'; // Definir o título específico da página
require_once __DIR__ . '/../includes/admin_header.php'; // Inclui head, body, div flex, sidebar E o header da área de conteúdo

// NÃO precisa mais de: require_once __DIR__ . '/../includes/admin_sidebar.php';

// --- Lógica PHP específica do Dashboard ---
$total_produtos = 0;
$total_clientes = 0;
$total_licencas = 0;
// ... (resto das suas variáveis e consultas PHP) ...
$dias_notificacao_expiracao_config = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);
$data_limite_expiracao_config = date('Y-m-d', strtotime("+$dias_notificacao_expiracao_config days"));
$data_hoje_config = date('Y-m-d');

$ultimos_logs_stmt = $pdo->query("SELECT *, DATE_FORMAT(data_log, '%d/%m/%Y %H:%i') as data_log_fmt
                                  FROM apilogs
                                  ORDER BY data_log DESC
                                  LIMIT 5");
$ultimos_logs = $ultimos_logs_stmt->fetchAll();

try {
    $stmt_total_produtos = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE ativo = 1");
    $stmt_total_produtos->execute();
    $total_produtos = $stmt_total_produtos->fetchColumn();

    $stmt_total_clientes = $pdo->prepare("SELECT COUNT(*) FROM clientes");
    $stmt_total_clientes->execute();
    $total_clientes = $stmt_total_clientes->fetchColumn();

    $stmt_total_licencas = $pdo->prepare("SELECT COUNT(*) FROM licencas");
    $stmt_total_licencas->execute();
    $total_licencas = $stmt_total_licencas->fetchColumn();

    $stmt_total_usuarios_admin = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'admin' AND ativo = 1");
    $stmt_total_usuarios_admin->execute();
    $total_usuarios_admin = $stmt_total_usuarios_admin->fetchColumn();

    $licencas_por_status_stmt = $pdo->query("SELECT status_licenca, COUNT(*) as total FROM licencas GROUP BY status_licenca");
    $licencas_por_status = $licencas_por_status_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $stmt_solicitacoes_renovacao = $pdo->prepare("SELECT COUNT(*) FROM solicitacoesrenovacao WHERE status_solicitacao IN ('Pendente', 'Em Análise')");
    $stmt_solicitacoes_renovacao->execute();
    $total_solicitacoes_renovacao_pendentes = $stmt_solicitacoes_renovacao->fetchColumn();

    $stmt_expirando = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE  data_termino_validade IS NOT NULL AND data_termino_validade BETWEEN :data_hoje AND :data_limite");
    $stmt_expirando->execute([':data_hoje' => $data_hoje_config, ':data_limite' => $data_limite_expiracao_config]);
    $licencas_expirando_em_xx_dias = $stmt_expirando->fetchColumn();

    $stmt_expiradas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE status_licenca = 'Expirada' OR (data_termino_validade IS NOT NULL AND data_termino_validade < :data_hoje AND status_licenca != 'Cancelada' AND status_licenca != 'Bloqueada' AND status_licenca != 'Desativada')");
    $stmt_expiradas->execute([':data_hoje' => $data_hoje_config]);
    $licencas_expiradas = $stmt_expiradas->fetchColumn();

    $stmt_bloqueadas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE status_licenca = 'Bloqueada'");
    $stmt_bloqueadas->execute();
    $licencas_bloqueadas = $stmt_bloqueadas->fetchColumn();

    $stmt_desativadas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE status_licenca = 'Desativada'");
    $stmt_desativadas->execute();
    $licencas_desativadas = $stmt_desativadas->fetchColumn();

} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas do dashboard: " . $e->getMessage());
}

$licencas_status_labels = [];
$licencas_status_data = [];
$licencas_status_colors = ['#FFCB3A', '#36A2EB', '#FF6384', '#4BC0C0', '#9966FF', '#FF9F40', '#C9CBCF']; 

if (!empty($licencas_por_status)) {
    $licencas_status_labels = array_keys($licencas_por_status);
    $licencas_status_data = array_values($licencas_por_status);
}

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
    error_log("Erro ao buscar licenças recentes para dashboard: " . $e->getMessage());
}
?>

<!-- O <main> começa aqui, dentro da estrutura criada pelo admin_header.php -->
<main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
    <div class="container mx-auto">
        <!-- Cards de Estatísticas Principais -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
            <div class="glass p-6 rounded-lg shadow-xl">
                <div class="flex items-center">
                    <div class="p-4 rounded-full bg-accent-blue text-white flex items-center justify-center mr-4">
                        <i class="fas fa-box-open fa-2x"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-white"><?php echo $total_produtos; ?></p>
                        <p class="text-secondary">Produtos Cadastrados</p>
                    </div>
                </div>
            </div>
            <div class="glass p-6 rounded-lg shadow-xl">
                <div class="flex items-center">
                    <div class="p-4 rounded-full bg-accent-green text-white flex items-center justify-center mr-4">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-white"><?php echo $total_clientes; ?></p>
                        <p class="text-secondary">Clientes Cadastrados</p>
                    </div>
                </div>
            </div>
            <div class="glass p-6 rounded-lg shadow-xl">
                <div class="flex items-center">
                    <div class="p-4 rounded-full bg-accent-yellow text-primary-dark flex items-center justify-center mr-4">
                        <i class="fas fa-key fa-2x"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-white"><?php echo $total_licencas; ?></p>
                        <p class="text-secondary">Licenças Geradas</p>
                    </div>
                </div>
            </div>
        </div>
        <!-- Novos Cards de Estatísticas de Licenças -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6 mb-6">
            <!-- Card: Solicitações de Renovação Pendentes -->
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/solicitacoes_renovacao.php?filtro_status_sol=Pendente" class="glass portal-card block hover:shadow-lg transition-shadow duration-300">
                <div class="flex items-center p-4">
                    <div class="p-3 rounded-lg text-white mr-4 bg-blue-600 bg-opacity-80 border border-blue-400">
                        <i class="fas fa-history text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-400">Solic. Renovação</p>
                        <p class="text-2xl font-bold text-gray-200"><?php echo $total_solicitacoes_renovacao_pendentes; ?></p>
                    </div>
                </div>
            </a>

            <!-- Card: Licenças Expirando em Breve -->
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/licencas.php?filtro_status=Ativa&expirando_em=<?php echo $dias_notificacao_expiracao_config; ?>" class="glass portal-card block hover:shadow-lg transition-shadow duration-300">
                <div class="flex items-center p-4">
                    <div class="p-3 rounded-lg text-white mr-4 bg-accent-orange bg-opacity-80 <?php echo $licencas_expirando_em_xx_dias > 0 ? 'blink-warning' : ''; ?> border border-accent-orange">
                        <i class="fas fa-clock text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-400">Expirando (<?php echo $dias_notificacao_expiracao_config; ?> dias)</p>
                        <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_expirando_em_xx_dias; ?></p>
                    </div>
                </div>
            </a>

            <!-- Card: Licenças Expiradas -->
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/licencas.php?filtro_status=Expirada" class="glass portal-card block hover:shadow-lg transition-shadow duration-300">
                <div class="flex items-center p-4">
                     <div class="p-3 rounded-lg text-white mr-4 bg-accent-red bg-opacity-80 <?php echo $licencas_expiradas > 0 ? 'blink-alert' : ''; ?> border border-accent-red">
                        <i class="fas fa-calendar-times text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-400">Lic. Expiradas</p>
                        <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_expiradas; ?></p>
                    </div>
                </div>
            </a>

            <!-- Card: Licenças Bloqueadas -->
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/licencas.php?filtro_status=Bloqueada" class="glass portal-card block hover:shadow-lg transition-shadow duration-300">
                <div class="flex items-center p-4">
                    <div class="p-3 rounded-lg text-white mr-4 bg-red-900 bg-opacity-80 border border-red-700">
                        <i class="fas fa-ban text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-400">Lic. Bloqueadas</p>
                        <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_bloqueadas; ?></p>
                    </div>
                </div>
            </a>

            <!-- Card: Licenças Desativadas -->
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/licencas.php?filtro_status=Desativada" class="glass portal-card block hover:shadow-lg transition-shadow duration-300">
                <div class="flex items-center p-4">
                     <div class="p-3 rounded-lg text-white mr-4 bg-gray-600 bg-opacity-80 border border-gray-500">
                        <i class="fas fa-power-off text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-400">Lic. Desativadas</p>
                        <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_desativadas; ?></p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Licenças por Status e Últimos Logs -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="glass p-6 rounded-lg shadow-xl">
                <h3 class="text-xl font-bold text-white mb-4">Licenças por Status</h3>
                <?php if (!empty($licencas_status_labels)): ?>
                    <div class="w-full h-64 md:h-72 lg:h-80">
                        <canvas id="licencasStatusChart"></canvas>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400">Nenhuma licença encontrada para exibir no gráfico.</p>
                <?php endif; ?>
            </div>

            <div class="glass p-6 rounded-lg shadow-xl">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-xl font-bold text-white">Últimos Logs da API</h3>
                    <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/api_logs.php" class="text-sm text-accent-yellow hover:text-yellow-300">Ver todos</a>
                </div>
                <?php if (!empty($ultimos_logs)): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm divide-y divide-gray-700">
                            <thead>
                                <tr class="text-left text-secondary">
                                    <th class="py-2 px-3">Data</th>
                                    <th class="py-2 px-3">Licença</th>
                                    <th class="py-2 px-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700">
                                <?php foreach ($ultimos_logs as $log): ?>
                                    <tr class="hover:bg-primary-dark transition-colors duration-150">
                                        <td class="py-2 px-3 text-gray-400"><?php echo $log['data_log_fmt']; ?></td>
                                        <td class="py-2 px-3 text-gray-300 font-mono text-xs"><?php echo htmlspecialchars($log['licenca_key_tentativa'] ?: '-'); ?></td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-1 text-xs rounded-full
                                                <?php
                                                    switch ($log['status_licenca_retornado']) {
                                                        case 'valid': echo 'bg-accent-green bg-opacity-20 text-accent-green'; break;
                                                        case 'expired': echo 'bg-accent-yellow bg-opacity-20 text-accent-yellow'; break;
                                                        case 'not_found': case 'revoked': case 'inactive_product': echo 'bg-accent-red bg-opacity-20 text-accent-red'; break;
                                                        case 'max_activations': echo 'bg-accent-orange bg-opacity-20 text-accent-orange'; break;
                                                        default: echo 'bg-gray-600 bg-opacity-30 text-gray-300'; break;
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
                    <p class="text-gray-400">Nenhum log da API encontrado recentemente.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="glass p-6 rounded-lg shadow-xl lg:col-span-2">
                <h3 class="text-xl font-bold text-white mb-4">Licenças Criadas (Últimos <?php echo $dias_para_buscar; ?> Dias)</h3>
                <?php if (!empty($licencas_ultimos_dias_labels)): ?>
                    <div class="w-full h-64 md:h-72 lg:h-80">
                        <canvas id="licencasRecentesChart"></canvas>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400">Não há dados de licenças recentes para exibir.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
