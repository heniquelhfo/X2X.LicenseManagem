<?php
/**
 * Rate limiting para a API (por IP ou por identificador).
 * Utiliza a tabela api_rate_limit; janela deslizante em segundos.
 */

if (!function_exists('api_rate_limit_check')) {
    /**
     * Verifica e incrementa o contador de requisições.
     * Se o limite for excedido, envia 429 JSON e encerra.
     *
     * @param PDO $pdo
     * @param string $identificador IP ou outro identificador (ex.: hash da API key)
     * @param int $limite Máximo de requisições na janela
     * @param int $janela_segundos Duração da janela em segundos (ex.: 60 = 1 minuto)
     * @return void Encerra com 429 se exceder; caso contrário retorna (sem valor)
     */
    function api_rate_limit_check(PDO $pdo, string $identificador, int $limite = 60, int $janela_segundos = 60): void {
        $tabela = 'api_rate_limit';
        $agora = date('Y-m-d H:i:s');
        $limite_janela = date('Y-m-d H:i:s', time() - $janela_segundos);

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `$tabela` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `identificador` VARCHAR(128) NOT NULL,
                `janela_inicio` DATETIME NOT NULL,
                `quantidade_requisicoes` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_identificador` (`identificador`),
                KEY `idx_janela` (`janela_inicio`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $stmt = $pdo->prepare("SELECT janela_inicio, quantidade_requisicoes FROM $tabela WHERE identificador = :id");
            $stmt->execute(['id' => $identificador]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->prepare("INSERT INTO $tabela (identificador, janela_inicio, quantidade_requisicoes) VALUES (:id, :agora, 1)")
                    ->execute(['id' => $identificador, 'agora' => $agora]);
                return;
            }

            $janela_inicio = strtotime($row['janela_inicio']);
            $qtd = (int) $row['quantidade_requisicoes'];

            if (time() - $janela_inicio >= $janela_segundos) {
                // Nova janela
                $pdo->prepare("UPDATE $tabela SET janela_inicio = :agora, quantidade_requisicoes = 1 WHERE identificador = :id")
                    ->execute(['agora' => $agora, 'id' => $identificador]);
                return;
            }

            if ($qtd >= $limite) {
                header('Content-Type: application/json; charset=utf-8');
                header('Retry-After: ' . max(1, $janela_segundos - (time() - $janela_inicio)));
                http_response_code(429);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Muitas requisições. Tente novamente mais tarde.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $pdo->prepare("UPDATE $tabela SET quantidade_requisicoes = quantidade_requisicoes + 1 WHERE identificador = :id")
                ->execute(['id' => $identificador]);
        } catch (PDOException $e) {
            error_log("Rate limit check: " . $e->getMessage());
            // Em falha na tabela, não bloquear a API
        }
    }
}
