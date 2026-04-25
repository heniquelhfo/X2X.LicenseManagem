<?php
/**
 * Funções Auxiliares para a API
 */

if (!function_exists('api_get_license_params')) {
    /**
     * Obtém e valida parâmetros comuns da API (license_key, hardware_id).
     * Retorna [license_key, hardware_id] ou envia 400 JSON e encerra.
     */
    function api_get_license_params(): array {
        $license_key = trim($_REQUEST['license_key'] ?? '');
        $hardware_id = trim($_REQUEST['hardware_id'] ?? '');
        if ($license_key === '' || $hardware_id === '') {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Código da licença e Hardware ID são obrigatórios.',
                'license_status' => 'invalid'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        return [$license_key, $hardware_id];
    }
}

if (!function_exists('log_api_request')) {
    /**
     * Registra uma requisição à API na tabela apilogs.
     *
     * @param PDO $pdo Instância da conexão PDO.
     * @param string $endpoint O endpoint da API que foi chamado.
     * @param string $metodo O método HTTP da requisição.
     * @param array|null $params Os parâmetros da requisição.
     * @param string|null $ip O IP de origem da requisição.
     * @param string|null $userAgent O User-Agent da requisição.
     * @param int $httpStatus O código de status HTTP da resposta.
     * @param array $responseBody O corpo da resposta JSON.
     * @param string|null $licenseKey A chave de licença tentada (se aplicável).
     * @param string|null $hwId O Hardware ID tentado (se aplicável).
     * @param string|null $licenseStatus O status da licença retornado pela lógica da API.
     * @param string|null $message A mensagem retornada pela lógica da API.
     */
    function log_api_request(PDO $pdo, string $endpoint, string $metodo, ?array $params, ?string $ip, ?string $userAgent, int $httpStatus, array $responseBody, ?string $licenseKey, ?string $hwId, ?string $licenseStatus, ?string $message) {
        try {
            $sql = "INSERT INTO apilogs (endpoint, metodo_http, parametros_request, ip_origem, user_agent, status_resposta_http, corpo_resposta, licenca_key_tentativa, hardware_id_tentativa, status_licenca_retornado, mensagem_retornada)
                    VALUES (:endpoint, :metodo, :params, :ip, :userAgent, :httpStatus, :responseBody, :licenseKey, :hwId, :licenseStatus, :message)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':endpoint' => $endpoint, ':metodo' => $metodo, ':params' => json_encode($params),
                ':ip' => $ip, ':userAgent' => $userAgent, ':httpStatus' => $httpStatus,
                ':responseBody' => json_encode($responseBody), ':licenseKey' => $licenseKey, ':hwId' => $hwId,
                ':licenseStatus' => $licenseStatus, ':message' => $message
            ]);
        } catch (PDOException $e) {
            error_log("Erro ao registrar log da API (" . basename($endpoint) . "): " . $e->getMessage());
        }
    }
}

if (!function_exists('api_pagination_response')) {
    /**
     * Monta resposta padronizada para listagens paginadas da API.
     *
     * @param array $data Lista de itens da página atual.
     * @param int $total Total de registros (sem paginação).
     * @param int $limit Limite por página.
     * @param int $offset Offset atual.
     * @return array { data, pagination: { total, limit, offset, page, total_pages } }
     */
    function api_pagination_response(array $data, int $total, int $limit, int $offset): array {
        $page = $limit > 0 ? (int) floor($offset / $limit) + 1 : 1;
        $total_pages = $limit > 0 ? (int) ceil($total / $limit) : 1;
        return [
            'data'       => $data,
            'pagination' => [
                'total'        => $total,
                'limit'        => $limit,
                'offset'       => $offset,
                'page'         => $page,
                'total_pages'  => $total_pages
            ]
        ];
    }
}
?>