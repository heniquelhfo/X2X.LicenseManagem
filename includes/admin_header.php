<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config_helper.php';
require_once __DIR__ . '/csrf_helper.php';

// Determinar o caminho base do projeto de forma mais dinâmica
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$project_base_url = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($project_base_url === '/' || $project_base_url === '\\') {
    $project_base_url = '';
}

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
    header("Location: " . $project_base_url . "/admin/login.php");
    exit;
}

$page_title = $page_title ?? 'License Manager'; // Define um título padrão

// --- Lógica de Notificações Solicitações de renovações ---
$renovacoes_dropdown = [];
$contagem_total_renovacoes = 0;

if (isset($pdo)) { // Garante que $pdo está disponível
    try {
        // Notificações de Solicitações de Renovação Pendentes/Em Análise
        $stmt_sol_renov = $pdo->prepare("
            SELECT sr.id as solicitacao_id, l.codigo_licenca, c.nome_cliente, sr.data_solicitacao
            FROM solicitacoesrenovacao sr
            JOIN licencas l ON sr.licenca_id = l.id
            JOIN clientes c ON sr.cliente_id = c.id
            WHERE sr.status_solicitacao IN ('Pendente', 'Em Análise')
            ORDER BY sr.data_solicitacao DESC
            LIMIT 5 -- Limita a 5 para o dropdown, mas a contagem será total
        ");
        $stmt_sol_renov->execute();
        $renovacoes_dropdown = $stmt_sol_renov->fetchAll(PDO::FETCH_ASSOC);

        $stmt_count_sol_renov = $pdo->prepare("SELECT COUNT(*) FROM solicitacoesrenovacao WHERE status_solicitacao IN ('Pendente', 'Em Análise')");
        $stmt_count_sol_renov->execute();
        $contagem_total_renovacoes = (int)$stmt_count_sol_renov->fetchColumn();

    } catch (PDOException $e) {
        error_log("Erro ao buscar notificações: " . $e->getMessage());
        // Não quebrar a página por causa de notificações
    }
}

$notificacoes_dropdown = [];
$contagem_total_notificacoes = 0;
// Buscar o número de dias para notificação da configuração
$dias_notificacao_expiracao = (int) get_config_value('dias_notificacao_expiracao', 30, $pdo);

// Calcular a data limite para notificação
$data_limite_notificacao = date('Y-m-d', strtotime("+$dias_notificacao_expiracao days"));
$data_hoje = date('Y-m-d');

if (isset($pdo)) { // Garante que $pdo está disponível
    try {
 
       // Buscar TODAS as licenças que realmente precisam ser notificadas, ignorando filtros de visualização e paginação
        $stmt_sol_renov = $pdo->prepare("SELECT l.id, l.codigo_licenca, l.data_termino_validade, l.data_ultima_notificacao_expiracao,
                                  DATEDIFF(l.data_termino_validade, CURDATE()) as dias_restantes,
                                  p.nome as nome_produto, cl.nome_cliente, cl.email_cliente, e.nome_fantasia as nome_empresa
                           FROM licencas l
                           JOIN produtos p ON l.produto_id = p.id
                           JOIN clientes cl ON l.cliente_id = cl.id
                           LEFT JOIN empresas e ON cl.empresa_id = e.id
                           WHERE l.data_termino_validade IS NOT NULL
                             AND l.data_termino_validade <= :data_limite_envio
                             AND (l.data_ultima_notificacao_expiracao IS NULL OR l.data_ultima_notificacao_expiracao < CURDATE())
                              LIMIT 5 -- Limita a 5 para o dropdown, mas a contagem será total");
        $stmt_sol_renov->execute([':data_limite_envio' => $data_limite_notificacao]);
        $notificacoes_dropdown = $stmt_sol_renov->fetchAll(PDO::FETCH_ASSOC);

        // Buscar TODAS as licenças que realmente precisam ser notificadas, ignorando filtros de visualização e paginação
        $stmt_count_sol_renov = $pdo->prepare("SELECT COUNT(*)
                           FROM licencas l
                           JOIN produtos p ON l.produto_id = p.id
                           JOIN clientes cl ON l.cliente_id = cl.id
                           LEFT JOIN empresas e ON cl.empresa_id = e.id
                           WHERE l.data_termino_validade IS NOT NULL
                             AND l.data_termino_validade <= :data_limite_envio
                             AND (l.data_ultima_notificacao_expiracao IS NULL OR l.data_ultima_notificacao_expiracao < CURDATE())
                             ");
        $stmt_count_sol_renov->execute([':data_limite_envio' => $data_limite_notificacao]);
        $contagem_total_notificacoes = (int)$stmt_count_sol_renov->fetchColumn();


    } catch (PDOException $e) {
        error_log("Erro ao buscar notificações: " . $e->getMessage());
        // Não quebrar a página por causa de notificações
    }
}




// --- Fim da Lógica de Notificações ---
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrf_token()); ?>">
    <title><?php echo htmlspecialchars($page_title); ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: { dark: '#111827', light: '#1F2937' },
                        accent: { yellow: '#FBBF24', orange: '#F97316', red: '#EF4444', green: '#10B981' },
                        secondary: '#6B7280',
                    }
                }
            }
        }
    </script>
    <!-- Adicionando ?v=... para cache busting do style.css -->
    <!-- <link rel="stylesheet" href="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/style.css?v=<?php echo filemtime(dirname(__DIR__,2) . '/assets/css/style.css'); ?>"> -->
    <link rel="stylesheet" href="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/style.css?v=<?php echo filemtime(dirname(__DIR__) . '/assets/css/style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-primary-dark text-gray-200 font-sans leading-normal tracking-normal">
    <div class="flex h-screen overflow-hidden">
        <?php require_once __DIR__ . '/admin_sidebar.php'; // Sidebar incluída aqui ?>

        <!-- Área de Conteúdo Principal -->
        <div id="content" class="content flex-1 flex flex-col overflow-hidden"> <!-- ID e classe 'content' para JS da sidebar -->
            <header class="bg-primary-light border-b border-gray-700 p-4 flex justify-between items-center sticky top-0 z-20">
                <div class="flex items-center">
                    <button id="headerMenuButton" class="text-gray-300 hover:text-white focus:outline-none mr-4 md:hidden">
                        <i class="fas fa-bars fa-lg"></i>
                    </button>
                    <h1 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($page_title); ?></h1>
                </div>
                <div class="flex items-center space-x-4">

                    <div class="relative">
                        <!-- <button class="text-secondary hover:text-white focus:outline-none" aria-label="Notificações"> -->
                        <button id="notificationDropdownButton" title="Solicitações de renovações pendentes" class="text-secondary hover:text-white focus:outline-none" aria-label="Notificações" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-history text-xl"></i>
                            <!-- <span class="notification-badge absolute -top-2 -right-2 bg-accent-red text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">0</span> -->
                            <?php if ($contagem_total_renovacoes > 0): ?>
                                </a>
                                <span class="notification-badge absolute -top-2 -right-2 bg-accent-red text-white text-xs rounded-full w-5 h-5 flex items-center justify-center animate-pulse">
                                    <?php echo $contagem_total_renovacoes; ?>
                                </span>
                            <?php endif; ?>                            
                        </button>
                        <!-- Dropdown de notificações pode ser adicionado aqui no futuro -->
                        <div id="notificationDropdownContent" class="dropdown-content mt-2 py-2 hidden absolute right-0 w-80 md:w-96 bg-primary-light rounded-md shadow-xl z-30 border border-gray-700 max-h-96 overflow-y-auto">
                            <div class="px-4 py-2 text-sm text-gray-400 border-b border-gray-700">Solicitações</div>
                            <?php if (!empty($renovacoes_dropdown)): ?>
                                <?php foreach ($renovacoes_dropdown as $notif): ?>
                                    <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/solicitacoes_renovacao.php?solicitacao_id=<?php echo $notif['solicitacao_id']; ?>" class="block px-4 py-3 hover:bg-gray-700 transition-colors duration-200">
                                        <p class="text-sm text-gray-200 font-semibold">Nova Solic. Renovação</p>
                                        <p class="text-xs text-gray-400 truncate">Licença: <?php echo htmlspecialchars($notif['codigo_licenca']); ?> (<?php echo htmlspecialchars($notif['nome_cliente']); ?>)</p>
                                        <p class="text-xs text-gray-500"><?php echo date('d/m/Y H:i', strtotime($notif['data_solicitacao'])); ?></p>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="px-4 py-3 text-sm text-gray-400">Nenhuma solicitação nova.</p>
                            <?php endif; ?>
                            <?php if ($contagem_total_renovacoes > 0): ?>
                                <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/solicitacoes_renovacao.php?filtro_status_sol=Pendente" class="block px-4 py-2 text-center text-xs text-accent-yellow hover:underline border-t border-gray-700">Ver todas as solicitações pendentes</a>
                            <?php endif; ?>
                        </div>                         
                    </div>

                    <div class="relative">
                        <!-- <button class="text-secondary hover:text-white focus:outline-none" aria-label="Notificações"> -->
                       
                        <button id="notificationDropdownButton" title="Notificações pendentes" class="text-secondary hover:text-white focus:outline-none" aria-label="Notificações" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-bell text-xl"></i>
                                <!-- <span class="notification-badge absolute -top-2 -right-2 bg-accent-red text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">0</span> -->
                                <?php if ($contagem_total_notificacoes > 0): ?>
                                    <span class="notification-badge absolute -top-2 -right-2 bg-accent-red text-white text-xs rounded-full w-5 h-5 flex items-center justify-center animate-pulse">
                                        <?php echo $contagem_total_notificacoes; ?>
                                    </span>
                                <?php endif; ?> 
                        </button>
                        <!-- Dropdown de notificações pode ser adicionado aqui no futuro -->
                        <div id="notificationDropdownContent" class="dropdown-content mt-2 py-2 hidden absolute right-0 w-80 md:w-96 bg-primary-light rounded-md shadow-xl z-30 border border-gray-700 max-h-96 overflow-y-auto">
                            <div class="px-4 py-2 text-sm text-gray-400 border-b border-gray-700">Notificações</div>
                            <?php if (!empty($notificacoes_dropdown)): ?>
                                <?php foreach ($notificacoes_dropdown as $notif): ?>
                                    <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/notificacoes.php?solicitacao_id=<?php echo $notif['solicitacao_id']; ?>" class="block px-4 py-3 hover:bg-gray-700 transition-colors duration-150">
                                        <p class="text-sm text-gray-200 font-semibold">Nova Solic. Renovação</p>
                                        <p class="text-xs text-gray-400 truncate">Licença: <?php echo htmlspecialchars($notif['codigo_licenca']); ?> (<?php echo htmlspecialchars($notif['nome_cliente']); ?>)</p>
                                        <p class="text-xs text-gray-500"><?php echo date('d/m/Y H:i', strtotime($notif['data_solicitacao'])); ?></p>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="px-4 py-3 text-sm text-gray-400">Nenhuma notificação nova.</p>
                            <?php endif; ?>
                            <?php if ($contagem_total_notificacoes > 0): ?>
                                <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/notificacoes.php?filtro_status_sol=Pendente" class="block px-4 py-2 text-center text-xs text-accent-yellow hover:underline border-t border-gray-700">Ver todas as solicitações pendentes</a>
                            <?php endif; ?>
                        </div>                         
                    </div>                    
                    <div class="dropdown relative">
                        <button id="userDropdownButton" class="flex items-center space-x-2 focus:outline-none" aria-haspopup="true" aria-expanded="false">
                            <div class="w-10 h-10 rounded-full bg-accent-orange flex items-center justify-center">
                                 <i class="fas fa-user text-white"></i>
                            </div>
                            <span class="hidden md:inline-block font-medium text-gray-200"><?php echo htmlspecialchars($_SESSION['nome_usuario'] ?? 'Admin'); ?></span>
                            <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                        </button>
                        <div id="userDropdownContent" class="dropdown-content mt-2 py-2 hidden absolute right-0 w-48 bg-primary-light rounded-md shadow-xl z-30 border border-gray-700">
                            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/meu_perfil.php" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">Meu Perfil</a>
                            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/configuracoes.php" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">Configurações</a>
                            <div class="border-t border-gray-700 my-1"></div>
                            <a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/logout.php" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">Logout</a>
                        </div>
                    </div>
                </div>
            </header>
            <!-- A tag <main> será aberta pela página que inclui este header -->
            <!-- O conteúdo da página específica (main) virá aqui, após este header ser incluído -->
