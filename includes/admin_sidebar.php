<?php
/**
 * Barra Lateral (Sidebar) da Área Administrativa
 */
// A linha abaixo pode sobrescrever o título definido no header ou na página principal.
// Se cada página deve ter seu próprio título, considere remover ou ajustar esta linha.
// $page_title = 'Dashboard'; 

// Determinar a página atual para destacar o link ativo
$current_page = basename($_SERVER['PHP_SELF']);

// Determinar o caminho base do projeto de forma mais dinâmica para os links
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
// Tenta obter o caminho base do projeto. Ex: /site/LicenseManager
// Se SCRIPT_NAME for /site/LicenseManager/admin/dashboard.php, dirname(dirname($_SERVER['SCRIPT_NAME'])) será /site/LicenseManager
$base_project_path_for_links = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base_project_path_for_links === '/' || $base_project_path_for_links === '\\') {
    $base_project_path_for_links = ''; // Evita barra dupla se estiver na raiz do servidor web
}

?>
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
<!-- Sidebar -->
<!--<aside id="adminSidebar" class="w-64 bg-gray-800 text-white p-4 space-y-2 flex flex-col fixed inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 transition-transform duration-200 ease-in-out z-30">-->
<aside id="sidebar" class="sidebar bg-primary-light w-64 flex flex-col border-r border-gray-700 w-64 flex flex-col" style="margin-left: -10px;">    
    <!--<h2 class="text-xl font-semibold mb-4">X2X License</h2>-->
	<div class="p-4 flex items-center border-b border-gray-800">
		<div class="flex items-center">
			<div class="bg-accent-yellow w-10 h-10 rounded-lg flex items-center justify-center">
				<i class="fas fa-key text-primary-dark text-xl"></i>
			</div>
			<!--<span class="logo-text text-xl font-bold" style="margin-left: 5px;">LicenseManager</span>-->
			<span><h1 class="logo-text text-xl font-bold text-2xl font-bold gradient-text" style="margin-left: 5px;">License Manager</h1></span>
		</div>
        <button id="toggleSidebar" class="ml-auto text-gray-300 hover:text-white focus:outline-none">
            <i class="fas fa-bars"></i>
        </button>
	</div>	
    <!--<nav class="flex-grow">-->
	<!-- Navigation -->
	<nav class="flex-1 overflow-y-auto" >	
		<div class="p-2">
			<!--<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/dashboard.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'dashboard.php') ? 'bg-gray-700' : ''; ?>">-->
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/dashboard.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'dashboard.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-tachometer-alt mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Dashboard</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/produtos.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'produtos.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-box-open mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Produtos</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/modulos.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'modulos.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-puzzle-piece mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Módulos</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/licencas.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'licencas.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-key mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Licenças</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/clientes.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'clientes.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-users mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Clientes</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/solicitacoes_renovacao.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'solicitacoes_renovacao.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-history fa-fw mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Solic. Renovação</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/empresas.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'empresas.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-building mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Empresas</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/notificacoes.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'notificacoes.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-bell mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Notificações</span>
			</a>
			<hr class="my-2 border-gray-700">
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/usuarios.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'usuarios.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-user-shield mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Usuários</span>
			</a>
			<hr class="my-2 border-gray-700">
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/api_logs.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'api_logs.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-clipboard-list mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Logs da API</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/admin_audit_logs.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'admin_audit_logs.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-user-secret mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Logs de Auditoria</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/precificacao.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'precificacao.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-tag mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Precificação</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/impostos_encargos.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'impostos_encargos.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-percentage mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Impostos e encargos</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/regras_comerciais.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'regras_comerciais.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-handshake mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Manutenção e suporte</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/relatorio_cliente_licencas_valores.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'relatorio_cliente_licencas_valores.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-chart-bar mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Relatório por cliente</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/configuracoes.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'configuracoes.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-cog mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Configurações</span>
			</a>
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/diagnostico_controle_licencas.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'diagnostico_controle_licencas.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-stethoscope mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Diagnóstico licenças</span>
			</a>
			<hr class="my-2 border-gray-700">
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/meu_perfil.php" class="nav-item flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg mb-1 <?php echo ($current_page == 'meu_perfil.php') ? 'bg-gray-700' : ''; ?>">
				<i class="fas fa-id-card mr-2 text-yellow-500" style="margin-left: 15px;"></i>
				<span class="nav-text">Meu Perfil</span>
			</a>
		</div>
    </nav>
		<!--<div class="mt-auto">-->
		<!-- Collapse Button -->
		<div class="p-4 border-t border-gray-800" style="margin-left: 15px;">
			
			<!--<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/logout.php" class="block py-2.5 px-4 rounded transition duration-200 hover:bg-red-600 bg-red-500 text-center">-->
			<a href="<?php echo htmlspecialchars($base_project_path_for_links); ?>/admin/logout.php" class="nav-item flex items-center px-4 py-2 text-gray-300 hover:text-white rounded-lg">
				<!--<i class="fas fa-sign-out-alt mr-2"></i>Sair-->
				<i class="fas fa-sign-out-alt mr-3 hover: text-yellow-500"></i>
				<span class="nav-text">Sair</span>			
				
			</a>


<!-- Exemplo de como o link de logout poderia estar no admin_sidebar.php ou admin_header.php -->
<!--
<a href="<?php echo htmlspecialchars($project_base_url); ?>/admin/logout.php" class="block px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">
    <i class="fas fa-sign-out-alt mr-2"></i>Logout
</a>
-->

		</div>
	
</aside>
