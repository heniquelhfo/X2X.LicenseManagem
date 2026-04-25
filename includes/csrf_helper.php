<?php
/**
 * Proteção CSRF para formulários e requisições AJAX
 *
 * Gera e valida tokens para evitar Cross-Site Request Forgery.
 * Uso: incluir csrf_field() nos formulários e validar com csrf_validate() em handlers POST/AJAX.
 */

if (!function_exists('csrf_token')) {
    /**
     * Obtém o token CSRF da sessão, gerando um novo se necessário.
     */
    function csrf_token(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Retorna HTML do input hidden com o token para incluir em formulários.
     */
    function csrf_field(): string {
        $name = '_csrf_token';
        $token = csrf_token();
        return '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($token) . '">';
    }
}

if (!function_exists('csrf_validate')) {
    /**
     * Valida o token CSRF da requisição (POST ou header X-CSRF-Token).
     * Retorna true se válido, false caso contrário.
     */
    function csrf_validate(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = $_SESSION['_csrf_token'] ?? '';
        if ($token === '') {
            return false;
        }
        $submitted = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $submitted !== '' && hash_equals($token, $submitted);
    }
}

if (!function_exists('csrf_validate_or_fail')) {
    /**
     * Valida o token CSRF. Se inválido, envia 403 e encerra a execução.
     * Útil em handlers AJAX que retornam JSON.
     */
    function csrf_validate_or_fail(): void {
        if (!csrf_validate()) {
            if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
                || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Token de segurança inválido ou expirado. Recarregue a página e tente novamente.'], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(403);
                echo 'Ação não autorizada. Token de segurança inválido ou expirado.';
            }
            exit;
        }
    }
}
