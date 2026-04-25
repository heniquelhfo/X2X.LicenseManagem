<?php
/**
 * Funções Auxiliares para Configurações do Sistema
 */

if (!function_exists('get_config_value')) {
    /**
     * Busca um valor de configuração do banco de dados.
     *
     * @param string $chave_config A chave da configuração a ser buscada.
     * @param mixed $valor_padrao O valor a ser retornado se a chave não for encontrada (opcional).
     * @param PDO|null $pdo_instance Instância PDO opcional. Se null, tentará usar a global $pdo.
     * @return mixed O valor da configuração ou o valor padrão.
     */
    function get_config_value(string $chave_config, $valor_padrao = null, ?PDO $pdo_instance = null) {
        global $pdo; // Tenta usar a instância PDO global se nenhuma for passada

        $db = $pdo_instance ?? $pdo;

        if (!$db) {
            // Log de erro ou tratamento se a conexão PDO não estiver disponível
            // error_log("Conexão PDO não disponível em get_config_value para a chave: " . $chave_config);
            return $valor_padrao;
        }

        try {
            $stmt = $db->prepare("SELECT valor_config FROM configuracoes WHERE chave_config = :chave_config");
            $stmt->execute(['chave_config' => $chave_config]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            return $resultado ? $resultado['valor_config'] : $valor_padrao;
        } catch (PDOException $e) {
            // Log de erro ou tratamento
            // error_log("Erro ao buscar configuração '" . $chave_config . "': " . $e->getMessage());
            return $valor_padrao;
        }
    }
}
?>