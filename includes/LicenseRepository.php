<?php
/**
 * Repositório de acesso a dados de Licenças e Ativações.
 * Centraliza consultas SQL para facilitar testes e evolução.
 */

class LicenseRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Busca licença por código e hardware_id (join com ativação existente e produto).
     */
    public function findLicenseWithActivationByCodeAndHwid(string $codigoLicenca, string $hardwareId): ?array
    {
        $sql = "SELECT l.*, p.nome AS nome_produto, p.ativo AS produto_ativo,
                p.modo_controle_licenca AS produto_modo_controle_licenca
                FROM ativacoes a
                JOIN licencas l ON a.licenca_id = l.id
                JOIN produtos p ON l.produto_id = p.id
                WHERE l.codigo_licenca = :license_key AND a.hardware_id = :hardware_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['license_key' => $codigoLicenca, 'hardware_id' => $hardwareId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Busca licença por código (sem filtro de hardware).
     */
    public function findLicenseByCode(string $codigoLicenca): ?array
    {
        $sql = "SELECT l.*, p.nome AS nome_produto, p.ativo AS produto_ativo,
                p.modo_controle_licenca AS produto_modo_controle_licenca
                FROM licencas l 
                JOIN produtos p ON l.produto_id = p.id
                WHERE l.codigo_licenca = :license_key";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['license_key' => $codigoLicenca]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retorna ativação ativa para licença + hardware_id.
     */
    public function findActiveActivation(int $licencaId, string $hardwareId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM ativacoes WHERE licenca_id = :licenca_id AND hardware_id = :hardware_id AND status_ativacao = 'ativa'"
        );
        $stmt->execute(['licenca_id' => $licencaId, 'hardware_id' => $hardwareId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Conta ativações ativas para uma licença.
     */
    public function countActiveActivations(int $licencaId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :licenca_id AND status_ativacao = 'ativa'"
        );
        $stmt->execute(['licenca_id' => $licencaId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Cria nova ativação (opcional: identificador_instancia para licenças por instância).
     */
    public function createActivation(int $licencaId, string $hardwareId, string $ipAtivacao, ?string $identificadorInstancia = null): int
    {
        $sql = "INSERT INTO ativacoes (licenca_id, hardware_id, ip_ativacao, status_ativacao";
        $vals = "VALUES (:licenca_id, :hardware_id, :ip_ativacao, 'ativa'";
        $params = ['licenca_id' => $licencaId, 'hardware_id' => $hardwareId, 'ip_ativacao' => $ipAtivacao];
        if ($identificadorInstancia !== null && $identificadorInstancia !== '') {
            $sql .= ", identificador_instancia";
            $vals .= ", :identificador_instancia";
            $params['identificador_instancia'] = $identificadorInstancia;
        }
        $sql .= ") " . $vals . ")";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atualiza heartbeat da ativação e da licença.
     */
    public function updateHeartbeat(int $ativacaoId, int $licencaId): void
    {
        $this->pdo->prepare("UPDATE ativacoes SET ultimo_heartbeat = NOW() WHERE id = :id")
            ->execute(['id' => $ativacaoId]);
        $this->pdo->prepare("UPDATE licencas SET ultimo_heartbeat = NOW() WHERE id = :id")
            ->execute(['id' => $licencaId]);
    }

    /**
     * Marca licença como Expirada.
     */
    public function markLicenseExpired(int $licencaId): void
    {
        $this->pdo->prepare("UPDATE licencas SET status_licenca = 'Expirada' WHERE id = :id AND status_licenca != 'Expirada'")
            ->execute(['id' => $licencaId]);
    }

    /**
     * Atualiza contador de ativações e status da licença após nova ativação.
     */
    public function incrementActivationsAndSetStatus(int $licencaId, string $novoStatus): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE licencas SET numero_ativacoes_realizadas = numero_ativacoes_realizadas + 1, 
             status_licenca = :status_licenca, ultimo_heartbeat = NOW() WHERE id = :id"
        );
        $stmt->execute(['id' => $licencaId, 'status_licenca' => $novoStatus]);
    }

    /**
     * Retorna códigos dos módulos habilitados para a licença (entitlements) — lista simples para compatibilidade.
     */
    public function getEntitlementsByLicencaId(int $licencaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT m.codigo FROM licenca_modulos lm JOIN modulos m ON lm.modulo_id = m.id WHERE lm.licenca_id = :id AND m.ativo = 1"
        );
        $stmt->execute(['id' => $licencaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return $rows ?: [];
    }

    /**
     * Retorna módulos habilitados com quantidade (entitlements detalhados).
     * @return array<int, array{codigo: string, quantidade: int, volume_quota: int}>
     */
    public function getEntitlementsWithQuantityByLicencaId(int $licencaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT m.codigo, COALESCE(lm.quantidade, 1) AS quantidade, COALESCE(lm.volume_quota, 0) AS volume_quota
             FROM licenca_modulos lm JOIN modulos m ON lm.modulo_id = m.id
             WHERE lm.licenca_id = :id AND m.ativo = 1 ORDER BY m.nome"
        );
        $stmt->execute(['id' => $licencaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows ?: [] as $r) {
            $out[] = [
                'codigo' => $r['codigo'],
                'quantidade' => (int) $r['quantidade'],
                'volume_quota' => (int) ($r['volume_quota'] ?? 0),
            ];
        }
        return $out;
    }

    /**
     * Atualiza uso reportado (usuários ativos e/ou processos demo).
     */
    public function updateUsageReport(int $licencaId, ?int $numeroUsuariosAtivos = null, ?int $incrementoProcessos = null): void
    {
        $updates = [];
        $params = ['id' => $licencaId];
        if ($numeroUsuariosAtivos !== null) {
            $updates[] = "numero_usuarios_ativos_reportado = :num_usuarios";
            $params['num_usuarios'] = $numeroUsuariosAtivos;
        }
        if ($incrementoProcessos !== null && $incrementoProcessos > 0) {
            $updates[] = "uso_processos_demo = COALESCE(uso_processos_demo, 0) + :inc_processos";
            $params['inc_processos'] = $incrementoProcessos;
        }
        if (empty($updates)) {
            return;
        }
        $sql = "UPDATE licencas SET " . implode(', ', $updates) . " WHERE id = :id";
        $this->pdo->prepare($sql)->execute($params);
    }

    /**
     * Marca licença como expirada e status_assinatura = expirada.
     */
    public function markLicenseExpiredWithAssinatura(int $licencaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE licencas SET status_licenca = 'Expirada', status_assinatura = 'expirada' WHERE id = :id AND status_licenca != 'Expirada'"
        );
        $stmt->execute(['id' => $licencaId]);
    }

    /**
     * Período de quota volume vigente (datas inclusivas).
     */
    public function findActiveVolumePeriod(int $licencaId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM licenca_volume_periodo
             WHERE licenca_id = :lid AND ativo = 1
               AND periodo_inicio <= CURDATE()
               AND (periodo_fim IS NULL OR periodo_fim >= CURDATE())
             ORDER BY periodo_inicio DESC
             LIMIT 1"
        );
        $stmt->execute(['lid' => $licencaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listVolumePeriodsByLicencaId(int $licencaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM licenca_volume_periodo WHERE licenca_id = :lid ORDER BY periodo_inicio DESC, id DESC"
        );
        $stmt->execute(['lid' => $licencaId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows ?: [];
    }

    public function insertVolumePeriod(
        int $licencaId,
        string $periodoInicio,
        ?string $periodoFim,
        ?string $dataRenovacao,
        int $fullCount,
        string $unidade = 'pages'
    ): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO licenca_volume_periodo (licenca_id, periodo_inicio, periodo_fim, data_renovacao, full_count, consumed_count, unidade, ativo)
             VALUES (:lid, :pi, :pf, :dr, :fc, 0, :un, 1)"
        );
        $stmt->execute([
            'lid' => $licencaId,
            'pi' => $periodoInicio,
            'pf' => $periodoFim !== null && $periodoFim !== '' ? $periodoFim : null,
            'dr' => $dataRenovacao !== null && $dataRenovacao !== '' ? $dataRenovacao : null,
            'fc' => max(0, $fullCount),
            'un' => $unidade !== '' ? $unidade : 'pages',
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Incrementa consumo no período se não exceder full_count.
     */
    public function tryConsumeVolume(int $periodoId, int $amount): bool
    {
        if ($amount <= 0) {
            return true;
        }
        $stmt = $this->pdo->prepare(
            "UPDATE licenca_volume_periodo
             SET consumed_count = consumed_count + :amt
             WHERE id = :id AND ativo = 1 AND consumed_count + :amt2 <= full_count"
        );
        $stmt->execute(['amt' => $amount, 'amt2' => $amount, 'id' => $periodoId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Linhas de quota por módulo para um período de volume.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listVolumeModulosByPeriodId(int $periodoId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT lvpm.id, lvpm.modulo_id, lvpm.full_count, lvpm.consumed_count, m.codigo, m.nome
             FROM licenca_volume_periodo_modulo lvpm
             JOIN modulos m ON m.id = lvpm.modulo_id AND m.ativo = 1
             WHERE lvpm.volume_periodo_id = :pid
             ORDER BY m.nome"
        );
        $stmt->execute(['pid' => $periodoId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows ?: [];
    }

    /**
     * @param array<int, int> $moduloIdToFull modulo_id => full_count (>0 grava linha)
     */
    public function insertVolumePeriodModulos(int $periodoId, array $moduloIdToFull): void
    {
        $ins = $this->pdo->prepare(
            'INSERT INTO licenca_volume_periodo_modulo (volume_periodo_id, modulo_id, full_count, consumed_count)
             VALUES (:pid, :mid, :fc, 0)'
        );
        foreach ($moduloIdToFull as $mid => $fc) {
            $mid = (int) $mid;
            $fc = max(0, (int) $fc);
            if ($mid <= 0 || $fc <= 0) {
                continue;
            }
            $ins->execute(['pid' => $periodoId, 'mid' => $mid, 'fc' => $fc]);
        }
    }

    public function countVolumeModulosWithQuotaForPeriod(int $periodoId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM licenca_volume_periodo_modulo WHERE volume_periodo_id = :pid AND full_count > 0'
        );
        $stmt->execute(['pid' => $periodoId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Consumo atómico numa linha licenca_volume_periodo_modulo.
     */
    public function tryConsumeVolumeModulo(int $volumeModuloRowId, int $amount): bool
    {
        if ($amount <= 0) {
            return true;
        }
        $stmt = $this->pdo->prepare(
            'UPDATE licenca_volume_periodo_modulo
             SET consumed_count = consumed_count + :amt
             WHERE id = :id AND consumed_count + :amt2 <= full_count'
        );
        $stmt->execute(['amt' => $amount, 'amt2' => $amount, 'id' => $volumeModuloRowId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Mapa código módulo => id da linha em licenca_volume_periodo_modulo para o período ativo da licença.
     *
     * @return array<string, int> codigo lowercase => row id
     */
    public function mapVolumeModuloRowIdsByCodigoForActivePeriod(int $licencaId): array
    {
        $period = $this->findActiveVolumePeriod($licencaId);
        if (!$period) {
            return [];
        }
        $rows = $this->listVolumeModulosByPeriodId((int) $period['id']);
        $map = [];
        foreach ($rows as $r) {
            $cod = strtolower((string) ($r['codigo'] ?? ''));
            if ($cod !== '') {
                $map[$cod] = (int) $r['id'];
            }
        }
        return $map;
    }

    public function hasActiveActivationForLicenseAndHw(int $licencaId, string $hardwareId): bool
    {
        return $this->findActiveActivation($licencaId, $hardwareId) !== null;
    }
}
