<?php
/**
 * Autenticação opcional da API via chave (X-API-Key)
 *
 * Se a variável de ambiente API_SECRET_KEY estiver definida, exige que as requisições
 * enviem o header X-API-Key com o mesmo valor. Caso contrário, a API permanece aberta
 * (comportamento legado). Em produção recomenda-se sempre definir API_SECRET_KEY.
 */

if (!function_exists('api_require_key_or_continue')) {
    /**
     * Verifica o header X-API-Key. Se API_SECRET_KEY estiver definida e o header
     * não corresponder, envia 401 JSON e encerra. Caso contrário, retorna true.
     */
    function api_require_key_or_continue(): bool {
        $secret = getenv('API_SECRET_KEY');
        if ($secret === false || $secret === '') {
            return true; // Chave não configurada: não exige autenticação
        }
        $header = $_SERVER['HTTP_X_API_KEY'] ?? '';
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? '';
        }
        if (!hash_equals($secret, $header)) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Não autorizado. Forneça um X-API-Key válido.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        return true;
    }
}
