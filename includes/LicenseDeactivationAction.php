<?php
/**
 * Lógica partilhada: desativar ativação por código de licença e Hardware ID.
 * Usada por api/deactivate_license.php e pelas telas em /ativacao/.
 */
declare(strict_types=1);

if (!function_exists('lm_deactivate_license_pair')) {
    /**
     * @return array{status: string, message: string, deactivation_status: string}
     */
    function lm_deactivate_license_pair(PDO $pdo, string $licenseKey, string $hardwareId): array
    {
        $response = [
            'status' => 'error',
            'message' => 'Requisição inválida.',
            'deactivation_status' => 'failed',
        ];

        $licenseKey = trim($licenseKey);
        $hardwareId = trim($hardwareId);
        if ($licenseKey === '' || $hardwareId === '') {
            $response['message'] = 'Código da licença e Hardware ID são obrigatórios.';
            $response['deactivation_status'] = 'invalid_input';
            return $response;
        }

        $pdo->beginTransaction();
        try {
            $stmt_lic = $pdo->prepare('SELECT id, api_permite_reutilizacao_slot, numero_ativacoes_permitidas FROM licencas WHERE codigo_licenca = :license_key');
            $stmt_lic->execute(['license_key' => $licenseKey]);
            $licenca = $stmt_lic->fetch(PDO::FETCH_ASSOC);

            if (!$licenca) {
                $response['message'] = 'Licença não encontrada.';
                $response['deactivation_status'] = 'license_not_found';
                $pdo->rollBack();
                return $response;
            }

            $stmt_deactivate = $pdo->prepare("UPDATE ativacoes SET ativa = 0, status_ativacao = 'inativa'
                WHERE licenca_id = :licenca_id AND hardware_id = :hardware_id AND ativa = 1");
            $stmt_deactivate->execute(['licenca_id' => $licenca['id'], 'hardware_id' => $hardwareId]);

            if ($stmt_deactivate->rowCount() > 0) {
                $permite_reuso = (int) ($licenca['api_permite_reutilizacao_slot'] ?? 0) === 1;
                if ($permite_reuso) {
                    $response['message'] = 'Licença desativada com sucesso. O slot está disponível para reutilização.';
                } else {
                    $stmt_consume = $pdo->prepare("UPDATE licencas
                    SET numero_ativacoes_permitidas = GREATEST(0, numero_ativacoes_permitidas - 1),
                        status_licenca = CASE WHEN (numero_ativacoes_permitidas - 1) <= 0 THEN 'Desativada' ELSE status_licenca END
                    WHERE id = :id");
                    $stmt_consume->execute(['id' => $licenca['id']]);
                    $response['message'] = 'Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.';
                }

                $stmt_recount = $pdo->prepare('UPDATE licencas SET numero_ativacoes_realizadas = (SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :lic_id AND ativa = 1) WHERE id = :id_lic_update');
                $stmt_recount->execute(['lic_id' => $licenca['id'], 'id_lic_update' => $licenca['id']]);

                $response['status'] = 'success';
                $response['deactivation_status'] = 'deactivated';
                $pdo->commit();
                return $response;
            }

            $response['message'] = 'Nenhuma ativação ativa encontrada para esta licença e hardware ID.';
            $response['deactivation_status'] = 'not_active_on_hwid';
            $pdo->rollBack();
            return $response;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response['status'] = 'error';
            $response['message'] = 'Erro no servidor ao processar a desativação.';
            $response['deactivation_status'] = 'server_error';
            error_log('lm_deactivate_license_pair: ' . $e->getMessage());
            return $response;
        }
    }
}
