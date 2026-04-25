<?php
/**
 * Funções Auxiliares para Logs de Auditoria Administrativa
 */

if (!function_exists('registrar_log_admin')) {
    /**
     * Registra uma ação administrativa no log de auditoria.
     *
     * @param PDO $pdo Instância da conexão PDO.
     * @param string $acao_realizada Descrição da ação (ex: "Criação de Produto").
     * @param string|null $entidade_afetada Nome da entidade afetada (ex: "Produto", "Licenca").
     * @param string|int|null $id_entidade_afetada ID da entidade afetada.
     * @param array|null $detalhes_acao Array com detalhes adicionais (ex: dados antigos/novos). Será convertido para JSON.
     * @param int|null $usuario_id ID do usuário logado (opcional, tentará pegar da sessão).
     * @param string|null $nome_usuario_admin Nome do usuário logado (opcional, tentará pegar da sessão).
     * @return bool True se o log foi registrado com sucesso, False caso contrário.
     */
    function registrar_log_admin(
        PDO $pdo,
        string $acao_realizada,
        ?string $entidade_afetada = null,
        $id_entidade_afetada = null,
        ?array $detalhes_acao = null,
        ?int $usuario_id = null,
        ?string $nome_usuario_admin = null
    ): bool {
        if ($usuario_id === null && isset($_SESSION['usuario_id'])) {
            $usuario_id = (int)$_SESSION['usuario_id'];
        }
        if ($nome_usuario_admin === null && isset($_SESSION['nome_usuario'])) {
            $nome_usuario_admin = $_SESSION['nome_usuario'];
        }

        $ip_origem = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $detalhes_json = $detalhes_acao ? json_encode($detalhes_acao) : null;

        try {
            $sql = "INSERT INTO adminauditlogs (usuario_id, nome_usuario_admin, acao_realizada, entidade_afetada, id_entidade_afetada, detalhes_acao, ip_origem, user_agent)
                    VALUES (:uid, :uname, :acao, :entidade, :id_entidade, :detalhes, :ip, :ua)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':uid' => $usuario_id, ':uname' => $nome_usuario_admin, ':acao' => $acao_realizada,
                ':entidade' => $entidade_afetada, ':id_entidade' => $id_entidade_afetada,
                ':detalhes' => $detalhes_json, ':ip' => $ip_origem, ':ua' => $user_agent
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("Erro ao registrar log de auditoria administrativa: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('registrar_log_portal')) {
    /**
     * Registra uma ação do portal do cliente no log de auditoria.
     *
     * @param PDO $pdo Conexão PDO com o banco de dados.
     * @param int|null $cliente_id_associado ID do cliente que realizou a ação (da tabela Clientes).
     * @param string $acao Descrição da ação realizada.
     * @param string|null $entidade A entidade afetada (ex: "Licenca", "Usuario", "Login").
     * @param int|null $entidade_id O ID da entidade afetada.
     * @param array|null $detalhes_adicionais Um array associativo com detalhes extras a serem armazenados como JSON.
     * @return void
     */
    function registrar_log_portal(PDO $pdo, ?int $cliente_id_associado, string $acao, ?string $entidade = null, ?int $entidade_id = null, ?array $detalhes_adicionais = null): void {
        try {
            // Supondo que a tabela de auditoria geral se chama 'Auditoria'
            // e tem uma coluna 'tipo_usuario' para diferenciar 'Admin' de 'Cliente'
            // e 'cliente_id_associado' para o ID do cliente (da tabela Clientes).
            $sql = "INSERT INTO Auditoria (usuario_id, tipo_usuario, cliente_id_associado, acao, entidade, entidade_id, detalhes_adicionais, ip_address) 
                    VALUES (:usuario_id, :tipo_usuario, :cliente_id_associado, :acao, :entidade, :entidade_id, :detalhes, :ip)";
            $stmt = $pdo->prepare($sql);

            $detalhes_json = $detalhes_adicionais ? json_encode($detalhes_adicionais) : null;
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
            $usuario_id_sessao = $_SESSION['cliente_usuario_id'] ?? null; // ID do usuário logado no portal (tabela Usuarios)

            $stmt->execute([
                ':usuario_id' => $usuario_id_sessao, 
                ':tipo_usuario' => 'Cliente',
                ':cliente_id_associado' => $cliente_id_associado,
                ':acao' => $acao,
                ':entidade' => $entidade,
                ':entidade_id' => $entidade_id,
                ':detalhes' => $detalhes_json,
                ':ip' => $ip_address
            ]);
        } catch (PDOException $e) {
            error_log("Erro ao registrar log de auditoria do portal: " . $e->getMessage());
            // Não interromper a execução do portal por causa de um erro de log.
        }
    }
}
?>