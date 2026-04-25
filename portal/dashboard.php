<?php
// g:\PROJETOS\PHP\LicenseManager\portal\dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connection.php'; // Necessário para buscar $pdo e config_helper
require_once __DIR__ . '/../includes/config_helper.php'; // Para get_config_value

$page_title = 'Dashboard do Cliente';
require_once __DIR__ . '/includes/portal_header.php'; // Já faz a verificação de login do cliente
require_once __DIR__ . '/../includes/audit_log_helper.php';


$cliente_id = $_SESSION['cliente_id_associado']; // Obtido do portal_header.php (após login bem-sucedido)

// Buscar estatísticas para o cliente logado
$total_licencas_cliente = 0;
$licencas_ativas_cliente = 0;
$licencas_expirando_cliente = 0; 
$licencas_pendentes_ativacao_cliente = 0;
$licencas_desativadas_cliente = 0;
$licencas_bloqueadas_cliente = 0;
$licencas_expiradas_cliente = 0; // Adicionada inicialização
$solicitacoes_renovacao_cliente = 0; // Para o novo card

$dias_notificacao_expiracao = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);
$data_limite_notificacao = date('Y-m-d', strtotime("+$dias_notificacao_expiracao days"));
$data_hoje = date('Y-m-d');

try {
    // Total de licenças e licenças desativadas do cliente
    $stmt_counts = $pdo->prepare("SELECT 
                                    COUNT(*) as total,
                                    SUM(CASE WHEN status_licenca = 'Desativada' THEN 1 ELSE 0 END) as desativadas
                                 FROM licencas WHERE cliente_id = :cliente_id");
    $stmt_counts->execute(['cliente_id' => $cliente_id]);
    $counts = $stmt_counts->fetch(PDO::FETCH_ASSOC);
    $total_licencas_cliente = $counts['total'] ?? 0;
    $licencas_desativadas_cliente = $counts['desativadas'] ?? 0;

    // Licenças ativas do cliente
    $stmt_ativas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE cliente_id = :cliente_id AND status_licenca IN ('Ativa', 'Renovada') AND (data_termino_validade IS NULL OR data_termino_validade >= CURDATE())");
    $stmt_ativas->execute(['cliente_id' => $cliente_id]);
    $licencas_ativas_cliente = $stmt_ativas->fetchColumn();

    // Licenças expirando em breve
    $stmt_expirando = $pdo->prepare("SELECT COUNT(*) FROM licencas 
                                     WHERE cliente_id = :cliente_id 
                                     -- AND status_licenca IN ('Ativa', 'Renovada') -- Comentado para incluir todas que expiram no período
                                     AND data_termino_validade IS NOT NULL
                                     AND data_termino_validade BETWEEN CURDATE() AND :data_limite"); // Usar CURDATE() para precisão
    $stmt_expirando->execute(['cliente_id' => $cliente_id, 'data_limite' => $data_limite_notificacao]);
    $licencas_expirando_cliente = $stmt_expirando->fetchColumn();

    // Licenças pendentes de ativação
    $stmt_pendentes = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE cliente_id = :cliente_id AND status_licenca = 'Pendente Ativação'");
    $stmt_pendentes->execute(['cliente_id' => $cliente_id]);
    $licencas_pendentes_ativacao_cliente = $stmt_pendentes->fetchColumn();

    // Licenças bloqueadas
    $stmt_bloqueadas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE cliente_id = :cliente_id AND status_licenca = 'Bloqueada'");
    $stmt_bloqueadas->execute(['cliente_id' => $cliente_id]);
    $licencas_bloqueadas_cliente = $stmt_bloqueadas->fetchColumn(); 

    // Licenças expiradas (baseado na data)
    $stmt_expiradas = $pdo->prepare("SELECT COUNT(*) FROM licencas WHERE cliente_id = :cliente_id AND data_termino_validade IS NOT NULL AND data_termino_validade < CURDATE()");
    $stmt_expiradas->execute(['cliente_id' => $cliente_id]);    
    $licencas_expiradas_cliente = $stmt_expiradas->fetchColumn();

    // Contar solicitações de renovação
    $stmt_solicitacoes = $pdo->prepare("SELECT COUNT(*) FROM solicitacoesrenovacao WHERE cliente_id = :cliente_id");
    $stmt_solicitacoes->execute(['cliente_id' => $cliente_id]);
    $solicitacoes_renovacao_cliente = $stmt_solicitacoes->fetchColumn();


} catch (PDOException $e) {
    // Lidar com erro de banco de dados, talvez logar
    // error_log("Erro ao buscar estatísticas do cliente no portal: " . $e->getMessage());
    // Você pode definir mensagens de erro aqui se desejar exibi-las
}

?>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestão de Licenças</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            dark: '#111827',
                            light: '#1F2937',
                        },
                        accent: {
                            yellow: '#FBBF24',
                            orange: '#F97316',
                            red: '#EF4444',
                            green: '#10B981', // Adicionado para consistência
                            blue: '#3B82F6'   // Adicionado para consistência
                        },
                        secondary: '#6B7280',
                    }
                }
            }
        }
    </script>
    <style>
       .sidebar {
            transition: all 0.3s;
        }
        .sidebar.collapsed {
            width: 70px;
        }
        .sidebar.collapsed .nav-text {
            display: none;
        }
        .sidebar.collapsed .logo-text {
            display: none;
        }
        .sidebar.collapsed .nav-item {
            justify-content: center;
        }
        .content {
            transition: all 0.3s;
        }
        .content.expanded {
            margin-left: 70px;
        }
        .chart-container {
            height: 300px;
        }
        .license-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .license-card {
            transition: all 0.3s ease;
        }
        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            background-color: white;
            min-width: 200px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.1);
            z-index: 1;
            border-radius: 0.5rem;
        }
        .dropdown:hover .dropdown-content {
            display: block;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
		        .glass {
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            /*box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);*/
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }
        .glass-light {
            background: rgba(30, 41, 59, 0.5);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .gradient-text {
            background: linear-gradient(90deg, #f59e0b, #f97316, #ef4444);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #1e293b, #0f172a);
        }
        .license-card {
            transition: all 0.3s ease;
        }
        .license-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(239, 68, 68, 0.2);
        }
        .tab-active {
            border-bottom: 2px solid #f59e0b;
            color: #f59e0b;
        }
        .input-field {
            transition: all 0.3s ease;
        }
        .input-field:focus {
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.3);
        }
    </style>
</head>
<div class=" p-6 rounded-lg mb-8 container mx-auto p-6">
    <h1 class="text-3xl font-semibold text-gray-300 mb-8">Bem-vindo, <?php echo htmlspecialchars($_SESSION['cliente_nome_cliente']); ?>!</h1>

    <!-- Cards de Estatísticas do Cliente -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="glass portal-card">
            <div class="flex items-center">
                <div class="p-4 rounded-full text-white mr-4 bg-indigo-500 bg-opacity-80 p-3 rounded-lg border border-indigo-400">
                    <i class="fas fa-key text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-400">Total de Licenças</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $total_licencas_cliente; ?></p>
                </div>
            </div>
        </div>
        <div class="glass portal-card">
            <div class="flex items-center">
                <div class="p-4 rounded-full text-white mr-4 bg-accent-green bg-opacity-80 p-3 rounded-lg border border-green-400">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-400">Licenças Ativas</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_ativas_cliente; ?></p>
                </div>
            </div>
        </div>
        <div class="glass portal-card">
            <div class="flex items-center">
                    <?php if(($licencas_expirando_cliente > 0)) :?>
                        <div class="p-4 text-white mr-4 bg-accent-orange bg-opacity-80 p-3 rounded-lg blink-warning border border-accent-orange">
                            <i class="fas fa-clock fa-lg"></i>
                        </div>
                    <?php else :?>
                        <div class="p-4 text-white mr-4 bg-accent-orange bg-opacity-80 p-3 rounded-lg border border-accent-orange">
                            <i class="fas fa-clock fa-lg"></i>
                        </div>
                    <?php endif ?>
                <div>
                    <p class="text-sm text-accent-orange mt-1"><i class="fas fa-exclamation-triangle mr-1"></i> Expirando (<?php echo $dias_notificacao_expiracao; ?> dias)</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_expirando_cliente; ?></p>
                </div>
            </div>
        </div>
        <div class="glass portal-card">
            <div class="flex items-center">
                <div class="p-4 rounded-full text-white mr-4 bg-accent-blue bg-opacity-80 p-3 rounded-lg border border-blue-400">
                    <i class="fas fa-hourglass-start text-xl"></i>
                </div>                
                <div>
                    <p class="text-sm text-gray-400">Pendentes de Ativação</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_pendentes_ativacao_cliente; ?></p>
                </div>
            </div>
        </div>
        <!-- Card Licenças Desativadas -->
        <div class="glass portal-card">
            <div class="flex items-center">
                    <?php if($licencas_desativadas_cliente > 0) :?>
                        <div class="p-4 text-white mr-4 bg-gray-500 bg-opacity-80 p-3 rounded-lg blink-danger border border-gray-400">
                            <i class="fas fa-power-off fa-lg"></i>
                        </div>
                    <?php else :?>
                        <div class="p-4 text-white mr-4 bg-gray-500 bg-opacity-80 p-3 rounded-lg border border-gray-400">
                            <i class="fas fa-power-off fa-lg"></i>
                        </div>
                    <?php endif ?>
                <div>
                    <p class="text-sm text-gray-400">Licenças Desativadas</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_desativadas_cliente; ?></p>
                </div>
            </div>
        </div>
        <!-- Card Licenças Expiradas -->
        <div class="glass portal-card">
            <div class="flex items-center">
                    <?php if($licencas_expiradas_cliente > 0) :?>
                        <div class="p-4 text-white mr-4 bg-accent-red bg-opacity-80 p-3 rounded-lg blink-alert border border-red-400">
                            <i class="fas fa-exclamation-circle fa-lg"></i>
                        </div>
                    <?php else :?>
                        <div class="p-4 text-white mr-4 bg-accent-red bg-opacity-80 p-3 rounded-lg border border-red-400">
                            <i class="fas fa-exclamation-circle fa-lg"></i>
                        </div>
                    <?php endif ?>
                <div>
                    <p class="text-sm text-accent-red mt-1"><i class="fas fa-exclamation-circle mr-1"></i> Expiradas</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_expiradas_cliente; ?></p>
                </div>
            </div>
        </div>

        <!-- Card Licenças Bloqueadas -->
        <div class="glass portal-card">
            <div class="flex items-center">
                    <?php if($licencas_bloqueadas_cliente > 0) :?>
                        <div class="p-4 text-white mr-4 bg-red-900 bg-opacity-80 p-3 rounded-lg blink-power border border-red-700">
                            <i class="fas fa-window-close fa-lg"></i>
                        </div>
                    <?php else :?>
                        <div class="p-4 text-white mr-4 bg-red-900 bg-opacity-80 p-3 rounded-lg border border-red-700">
                            <i class="fas fa-window-close fa-lg"></i>
                        </div>
                    <?php endif ?>
                <div>
                    <p class="text-sm text-red-400 mt-1"><i class="fa fa-window-close mr-1"></i> Bloqueadas</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $licencas_bloqueadas_cliente; ?></p>
                </div>
            </div>
        </div>

        <!-- Card Solicitações de Renovação -->
        <div class="glass portal-card">
            <div class="flex items-center">
                <div class="p-4 rounded-full text-white mr-4 bg-purple-500 bg-opacity-80 p-3 rounded-lg border border-purple-400">
                    <i class="fas fa-history text-xl"></i>
                </div>                
                <div>
                    <p class="text-sm text-gray-400">Solicitações de Renovação</p>
                    <p class="text-2xl font-bold text-gray-200"><?php echo $solicitacoes_renovacao_cliente; ?></p>
                </div>
            </div>
        </div>

    </div>

    <div class="glass portal-card">
        <h2 class="text-xl font-semibold text-gray-200 mb-4">Ações Rápidas</h2>
        <div class="space-y-3 sm:space-y-0 sm:space-x-3">
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/minhas_licencas.php" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-list-alt mr-2"></i>Ver Minhas Licenças
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/portal_footer.php';
?>
