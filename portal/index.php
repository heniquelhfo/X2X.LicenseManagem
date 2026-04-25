<?php
/**
 * Redireciona para a página de login do portal do cliente.
 */

// Determinar o caminho base do projeto de forma mais dinâmica para o redirecionamento
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_script_path = dirname($_SERVER['SCRIPT_NAME']); // Ex: /LicenseManager/portal
if ($base_script_path === '/' || $base_script_path === '\\') {
    $base_script_path = ''; // Evita // no início da URL se o portal estiver na raiz do host
}

// Este arquivo apenas redireciona para o login. Não há ação do usuário para logar aqui.
header("Location: " . $protocol . $host . $base_script_path . "/login.php");
exit;
?>