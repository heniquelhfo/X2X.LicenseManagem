<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php'; // Necessário para $pdo
require_once __DIR__ . '/../includes/config_helper.php'; // Necessário para get_project_base_url
require_once __DIR__ . '/../includes/audit_log_helper.php';

$cliente_id_logado = $_SESSION['cliente_id_associado'] ?? null;

if ($cliente_id_logado && isset($pdo)) { // Garante que $pdo está disponível
    registrar_log_portal($pdo, $cliente_id_logado, "Logout Portal");
}

// Limpar token CSRF e variáveis de sessão do portal (logout consistente)
unset($_SESSION['_csrf_token']);
unset($_SESSION['cliente_usuario_id']);
unset($_SESSION['cliente_nome_usuario']);
unset($_SESSION['cliente_nome_cliente']);
unset($_SESSION['cliente_email_cliente']);
unset($_SESSION['cliente_tipo_usuario']);
unset($_SESSION['cliente_id_associado']);
unset($_SESSION['redirect_url_portal']);

// Destruir a sessão para invalidar qualquer token restante e garantir novo CSRF no próximo login
session_destroy();

// Determinar o caminho base do projeto para redirecionamento
// Este cálculo deve ser consistente com o usado no portal_header.php
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost'; // Fallback para CLI ou se HTTP_HOST não estiver definido
$script_name = $_SERVER['SCRIPT_NAME'] ?? ''; // Fallback
$base_script_path = dirname($script_name); // Ex: /licensemanager/portal
$project_root_path = dirname($base_script_path); // Ex: /licensemanager
if ($project_root_path === '/' || $project_root_path === '\\') {
    $project_root_path = ''; // Evita // no início da URL se o projeto estiver na raiz do host
}
$project_base_url = $protocol . $host . $project_root_path;

header("Location: " . $project_base_url . "/portal/login.php");
exit;
