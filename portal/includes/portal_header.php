<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determinar o caminho base do projeto para links e assets
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
// Ajuste para subir dois níveis para a raiz do projeto a partir de /portal/includes/
$base_project_path = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))), '/\\'); 
if ($base_project_path === '/' || $base_project_path === '\\') {
    $base_project_path = '';
}
$project_base_url = $protocol . $host . $base_project_path;

// --- CONTROLE DE ACESSO ---
// Verificar se o usuário cliente está logado
if (!isset($_SESSION['cliente_usuario_id'])) {
    // Guardar a URL que ele tentou acessar para redirecioná-lo de volta após o login (opcional)
    $_SESSION['redirect_url_portal'] = $_SERVER['REQUEST_URI'];
    header("Location: " . $project_base_url . "/portal/login.php");
    exit;
}
// --- FIM DO CONTROLE DE ACESSO ---

$page_title = $page_title ?? 'Portal do Cliente'; // Define um título padrão se não for definido pela página que o inclui

require_once __DIR__ . '/../../includes/csrf_helper.php';

// Tenta buscar o nome da aplicação da configuração
// É importante que db_connection.php (que define $pdo) seja incluído ANTES deste header nas páginas do portal
// se você quiser usar get_config_value aqui.
$app_name_portal = 'Portal do Cliente'; // Valor padrão
if (function_exists('get_config_value') && isset($pdo)) { // $pdo deve estar disponível
    $app_name_portal = get_config_value('nome_aplicacao', 'Portal do Cliente', $pdo);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrf_token()); ?>">
    <title><?php echo htmlspecialchars($page_title) . ' - ' . htmlspecialchars($_SESSION['cliente_nome_cliente'] ?? 'Cliente'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!--<script src="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/style3416.css"></script> -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <!--<link href="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/all.min.css" rel="stylesheet">-->
    <!-- Você pode criar um assets/css/portal_style.css se quiser estilos específicos para o portal -->
    <link rel="stylesheet" href="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/style.css"> 
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f9fafb; /* Fundo mais claro para o portal */
        }
        .portal-navbar {
            background-color: #ffffff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .portal-nav-link {
            /* Cinza escuro */
            /*color: #4b5563; */ 
            color: #acb1b7; 
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            transition: background-color 0.2s, color 0.2s;
        }
        .portal-nav-link:hover, .portal-nav-link.active {
            background-color: #eef2ff; /* Indigo-100 */
            color: #4f46e5; /* Indigo-600 */
        }
        .portal-user-dropdown-content {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
        }
        .portal-user-dropdown-content a {
            color: #374151;
        }
        .portal-user-dropdown-content a:hover {
            background-color: #f3f4f6;
            color: #1f2937;
        }
        .portal-content-area {
            min-height: calc(100vh - 128px); /* Ajuste conforme altura do header + footer */
        }
        .portal-card {
            background-color: #ffffff;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 1.5rem; /* 24px */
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
        .table-row:hover {
            background: rgba(30, 41, 59, 0.5);
        }        
    </style>
    
</head>
<body class="glass flex flex-col min-h-screen">

    <!-- Navbar Superior do Portal -->
    <nav class="glass portal-navbar p-4 sticky top-0 z-50">
        <div class="container mx-auto flex justify-between items-center">
            <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/dashboard.php" class="text-2xl font-bold text-gray-200">
                <?php echo htmlspecialchars($app_name_portal); ?>
            </a>

            <div class="hidden md:flex items-center space-x-2">
                <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/dashboard.php" class="portal-nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
                </a>
                <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/minhas_licencas.php" class="portal-nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'minhas_licencas.php') ? 'active' : ''; ?>">
                    <i class="fas fa-key mr-1"></i> Minhas Licenças
                </a>
                <!-- Adicionar mais links conforme necessário -->
            </div>

            <div class="flex items-center space-x-4">
                <!-- Dropdown do Usuário -->
                <div class="relative">
                    <button id="portalUserMenuButton" class="flex items-center text-gray-300 hover:text-gray-200 focus:outline-none">
                        <span class="mr-2 hidden md:inline"><?php echo htmlspecialchars($_SESSION['cliente_nome_cliente'] ?? 'Cliente'); ?></span>
                        <i class="fas fa-user-circle fa-lg"></i>
                        <i class="fas fa-chevron-down text-xs ml-1"></i>
                    </button>
                    <div id="portalUserMenuDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 portal-user-dropdown-content">
                        <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/meu_perfil.php" class="block px-4 py-2 text-sm">Meu Perfil</a>
                        <div class="border-t border-gray-200 my-1"></div>
                        <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/logout.php" class="block px-4 py-2 text-sm">Sair</a>
                    </div>
                </div>

                <!-- Botão do Menu Mobile -->
                <button id="portalMobileMenuButton" class="md:hidden text-gray-300 hover:text-gray-200 focus:outline-none">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
            </div>
        </div>
    </nav>

    <!-- Menu Mobile (Dropdown) -->
    <div id="portalMobileMenu" class="hidden md:hidden bg-white shadow-md border-t border-gray-200">
        <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/dashboard.php" class="block px-4 py-3 text-sm text-gray-300 hover:bg-indigo-50">Dashboard</a>
        <a href="<?php echo htmlspecialchars($project_base_url); ?>/LicenseManager/portal/minhas_licencas.php" class="block px-4 py-3 text-sm text-gray-300 hover:bg-indigo-50">Minhas Licenças</a>
        <!-- Adicionar mais links conforme necessário -->
    </div>

    <!-- Área de Conteúdo Principal -->
    <div class="glass p-6 flex-grow portal-content-area">
        <!-- O conteúdo da página específica será inserido aqui -->
