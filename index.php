<?php
/**
 * Redireciona para a página de login do painel administrativo
 */

// Determinar o caminho base do projeto de forma mais dinâmica para o redirecionamento
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost'; // Adicionado fallback para CLI ou ambientes sem HTTP_HOST
$base_project_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($base_project_path === '/' || $base_project_path === '\\') {
    $base_project_path = '';
}

// Redirecionar para a página de login do admin
header("Location: " . $protocol . $host . $base_project_path . "/admin/login.php");
exit;
?>