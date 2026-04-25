<?php
/**
 * Logout para o Painel Administrativo — limpa sessão e token CSRF de forma consistente.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Limpar token CSRF e todas as variáveis de sessão (evita reuso de token após logout)
$_SESSION['_csrf_token'] = null;
unset($_SESSION['_csrf_token']);
$_SESSION = array();

// Se for desejado destruir a sessão completamente, apague também o cookie de sessão.
// Nota: Isso destruirá a sessão, e não apenas os dados da sessão!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruir a sessão.
session_destroy();

// Determinar o caminho base do projeto para o redirecionamento
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$project_base_url = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($project_base_url === '/' || $project_base_url === '\\') {
    $project_base_url = '';
}

// Redirecionar para a página de login do admin
header("Location: " . $protocol . $host . $project_base_url . "/admin/login.php");
exit;
?>