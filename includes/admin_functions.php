<?php
// g:\PROJETOS\PHP\LicenseManager\includes\admin_functions.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica se um usuário administrador está logado.
 *
 * @return bool True se o administrador estiver logado, false caso contrário.
 */
function is_admin_logged_in() {
    return isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin';
}

/**
 * Gera um código de licença único e mais robusto.
 * Exemplo: XXXXX-XXXXX-XXXXX-XXXXX-XXXXX (5 blocos de 5 caracteres alfanuméricos)
 *
 * @return string Código de licença gerado.
 */
function generate_license_key_admin() {
    $segments = 5;
    $segment_length = 5;
    $charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Caracteres amigáveis (sem 0, O, 1, I)
    $key = '';
    for ($i = 0; $i < $segments; $i++) {
        for ($j = 0; $j < $segment_length; $j++) {
            $key .= $charset[random_int(0, strlen($charset) - 1)];
        }
        if ($i < $segments - 1) {
            $key .= '-';
        }
    }
    return $key;
}


// Você pode adicionar outras funções específicas do admin aqui, por exemplo:
// function get_admin_setting($key, $default = null) { ... }
// function check_admin_permission($permission_slug) { ... }

?>
