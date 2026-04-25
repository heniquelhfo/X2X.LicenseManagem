<?php
/**
 * Serviço de regras de negócio para validação e ativação de licenças.
 * Utiliza LicenseRepository para persistência.
 */

require_once __DIR__ . '/LicenseRepository.php';
require_once __DIR__ . '/license_control_types.php';

class LicenseService
{
    private LicenseRepository $repo;

    public function __construct(LicenseRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Valida a licença e, se aplicável, registra nova ativação ou atualiza heartbeat.
     * Parâmetros opcionais: numero_usuarios_ativos (para validar limite), identificador_instancia (por instância).
     * Retorna array com: status, message, license_status, data (com entitlements quando aplicável).
     */
    public function validateAndActivate(
        string $licenseKey,
        string $hardwareId,
        string $ipCliente,
        ?int $numeroUsuariosAtivos = null,
        ?string $identificadorInstancia = null
    ): array {
        $licenca = $this->repo->findLicenseWithActivationByCodeAndHwid($licenseKey, $hardwareId);
        if (!$licenca) {
            $licenca = $this->repo->findLicenseByCode($licenseKey);
            if (!$licenca) {
                return [
                    'status' => 'error',
                    'message' => 'Licença não encontrada.',
                    'license_status' => 'not_found',
                    'data' => null
                ];
            }
        }

        if (!$licenca['produto_ativo']) {
            return [
                'status' => 'error',
                'message' => 'O produto associado a esta licença não está mais ativo.',
                'license_status' => 'inactive_product',
                'data' => null
            ];
        }

        if (in_array($licenca['status_licenca'], ['Cancelada', 'Bloqueada', 'Desativada'])) {
            return [
                'status' => 'error',
                'message' => 'Esta licença foi ' . strtolower($licenca['status_licenca']) . '.',
                'license_status' => 'revoked',
                'data' => null
            ];
        }

        $statusAssinatura = $licenca['status_assinatura'] ?? 'ativa';
        if (in_array($statusAssinatura, ['cancelada', 'expirada'])) {
            return [
                'status' => 'error',
                'message' => 'Assinatura ' . $statusAssinatura . '.',
                'license_status' => 'revoked',
                'data' => null
            ];
        }

        $vitalicia = !empty($licenca['vitalicia']);
        if (!$vitalicia && !empty($licenca['data_termino_validade']) && strtotime($licenca['data_termino_validade']) < time()) {
            $this->repo->markLicenseExpiredWithAssinatura((int) $licenca['id']);
            return [
                'status' => 'error',
                'message' => 'Licença expirada.',
                'license_status' => 'expired',
                'data' => null
            ];
        }

        $limiteProcessos = isset($licenca['limite_processos_demo']) ? (int) $licenca['limite_processos_demo'] : null;
        $usoProcessos = (int) ($licenca['uso_processos_demo'] ?? 0);
        if ($limiteProcessos !== null && $limiteProcessos > 0 && $usoProcessos >= $limiteProcessos) {
            return [
                'status' => 'error',
                'message' => 'Limite de uso da demonstração atingido.',
                'license_status' => 'demo_limit_exceeded',
                'data' => null
            ];
        }

        $volumeBlock = $this->assertVolumeAllowsUse($licenca);
        if ($volumeBlock !== null) {
            return $volumeBlock;
        }

        $limiteUsuarios = isset($licenca['numero_usuarios']) ? (int) $licenca['numero_usuarios'] : null;
        if ($limiteUsuarios !== null && $limiteUsuarios > 0 && $numeroUsuariosAtivos !== null && $numeroUsuariosAtivos > $limiteUsuarios) {
            return [
                'status' => 'error',
                'message' => 'Número de usuários ativos excede o limite da licença.',
                'license_status' => 'user_limit_exceeded',
                'data' => null
            ];
        }

        if ($numeroUsuariosAtivos !== null) {
            $this->repo->updateUsageReport((int) $licenca['id'], $numeroUsuariosAtivos, null);
        }

        $ativacaoExistente = $this->repo->findActiveActivation((int) $licenca['id'], $hardwareId);
        if ($ativacaoExistente) {
            $this->repo->updateHeartbeat((int) $ativacaoExistente['id'], (int) $licenca['id']);
            return [
                'status' => 'success',
                'message' => 'Licença válida e já ativa nesta máquina.',
                'license_status' => 'valid',
                'data' => $this->formatLicenseData($licenca)
            ];
        }

        // Regra: se a licença já estiver ativa em outro Hardware ID, não permite ativar aqui.
        // Somente após desativar no outro equipamento poderá ativar neste. Evita uso indevido.
        $count = $this->repo->countActiveActivations((int) $licenca['id']);
        if ($count > 0) {
            return [
                'status' => 'error',
                'message' => 'Licença já ativa em outro equipamento. Desative no outro equipamento para ativar aqui.',
                'license_status' => 'active_on_another_machine',
                'data' => null
            ];
        }

        $maxAtiv = (int) ($licenca['numero_ativacoes_permitidas'] ?? 1);
        if ($maxAtiv > 0 && $count >= $maxAtiv) {
            return [
                'status' => 'error',
                'message' => 'Limite máximo de ativações para esta licença foi atingido.',
                'license_status' => 'max_activations',
                'data' => null
            ];
        }

        $this->repo->createActivation((int) $licenca['id'], $hardwareId, $ipCliente, $identificadorInstancia);
        $novoStatus = ($licenca['status_licenca'] === 'Pendente Ativação') ? 'Ativa' : $licenca['status_licenca'];
        $this->repo->incrementActivationsAndSetStatus((int) $licenca['id'], $novoStatus);

        return [
            'status' => 'success',
            'message' => 'Licença ativada com sucesso!',
            'license_status' => 'valid',
            'data' => $this->formatLicenseData($licenca)
        ];
    }

    /**
     * Regista consumo de quota (modo volume). Exige ativação ativa no HWID indicado.
     * Com quotas por módulo no período ativo, use $porModuloCodigo (código do módulo => unidades) em vez de $units.
     *
     * @param array<string, int>|null $porModuloCodigo ex.: ['OCR' => 10, 'DocProcessing.API' => 1]
     * @return array{status: string, message: string, volume_consumed: bool, remaining?: int|null, remaining_by_module?: array<string, int>}
     */
    public function reportVolumeConsumption(string $licenseKey, string $hardwareId, int $units, ?array $porModuloCodigo = null): array
    {
        $porModuloCodigo = $this->normalizeVolumePorModulo($porModuloCodigo);
        if ($units <= 0 && empty($porModuloCodigo)) {
            return ['status' => 'success', 'message' => 'Nenhuma unidade a consumir.', 'volume_consumed' => false];
        }
        $licenca = $this->repo->findLicenseByCode($licenseKey);
        if (!$licenca) {
            return ['status' => 'error', 'message' => 'Licença não encontrada.', 'volume_consumed' => false];
        }
        if (!$this->repo->hasActiveActivationForLicenseAndHw((int) $licenca['id'], $hardwareId)) {
            return ['status' => 'error', 'message' => 'Não existe ativação ativa para este Hardware ID.', 'volume_consumed' => false];
        }
        $modo = resolve_modo_controle_licenca($licenca['modo_controle_licenca'] ?? null, $licenca['produto_modo_controle_licenca'] ?? null);
        if ($modo !== 'volume') {
            return ['status' => 'error', 'message' => 'Consumo de volume só é permitido para licenças em modo volume.', 'volume_consumed' => false];
        }
        $period = $this->repo->findActiveVolumePeriod((int) $licenca['id']);
        if (!$period) {
            return ['status' => 'error', 'message' => 'Sem período de quota ativo para esta licença.', 'volume_consumed' => false];
        }
        $periodId = (int) $period['id'];
        $usesPerModule = $this->repo->countVolumeModulosWithQuotaForPeriod($periodId) > 0;

        if (!empty($porModuloCodigo)) {
            if (!$usesPerModule) {
                return ['status' => 'error', 'message' => 'Este período não tem quotas por módulo; use volume_unidades.', 'volume_consumed' => false];
            }
            $idByCodigo = $this->repo->mapVolumeModuloRowIdsByCodigoForActivePeriod((int) $licenca['id']);
            foreach ($porModuloCodigo as $codigo => $amt) {
                $k = strtolower((string) $codigo);
                if ($amt <= 0) {
                    continue;
                }
                if (!isset($idByCodigo[$k])) {
                    return ['status' => 'error', 'message' => 'Módulo sem quota de volume no período: ' . $codigo, 'volume_consumed' => false];
                }
                if (!$this->repo->tryConsumeVolumeModulo((int) $idByCodigo[$k], $amt)) {
                    return ['status' => 'error', 'message' => 'Quota insuficiente para o módulo: ' . $codigo, 'volume_consumed' => false];
                }
            }
            $remainingBy = $this->buildRemainingByModuleCodigo($periodId);
            $sum = array_sum($remainingBy);
            return [
                'status' => 'success',
                'message' => 'Consumo de volume por módulo registado.',
                'volume_consumed' => true,
                'remaining' => $sum,
                'remaining_by_module' => $remainingBy,
            ];
        }

        if ($units > 0 && $usesPerModule) {
            return ['status' => 'error', 'message' => 'Esta licença usa quota por módulo; envie volume_por_modulo (JSON) com consumo por código de módulo.', 'volume_consumed' => false];
        }

        if ($units <= 0) {
            return ['status' => 'success', 'message' => 'Nenhuma unidade a consumir.', 'volume_consumed' => false];
        }
        if ($this->repo->tryConsumeVolume($periodId, $units)) {
            $updated = $this->repo->findActiveVolumePeriod((int) $licenca['id']);
            $remaining = $updated ? max(0, (int) $updated['full_count'] - (int) $updated['consumed_count']) : null;
            return [
                'status' => 'success',
                'message' => 'Consumo de volume registado.',
                'volume_consumed' => true,
                'remaining' => $remaining,
            ];
        }
        return ['status' => 'error', 'message' => 'Quota insuficiente para este consumo.', 'volume_consumed' => false];
    }

    /**
     * @param array<string, int>|null $raw
     * @return array<string, int>
     */
    private function normalizeVolumePorModulo(?array $raw): array
    {
        if ($raw === null || $raw === []) {
            return [];
        }
        $out = [];
        foreach ($raw as $k => $v) {
            $code = trim((string) $k);
            if ($code === '') {
                continue;
            }
            $n = is_numeric($v) ? (int) $v : 0;
            if ($n === 0) {
                continue;
            }
            $lk = strtolower($code);
            $out[$lk] = ($out[$lk] ?? 0) + $n;
        }
        return $out;
    }

    /**
     * @return array<string, int> codigo original => remaining
     */
    private function buildRemainingByModuleCodigo(int $periodId): array
    {
        $rows = $this->repo->listVolumeModulosByPeriodId($periodId);
        $out = [];
        foreach ($rows as $r) {
            if ((int) ($r['full_count'] ?? 0) <= 0) {
                continue;
            }
            $cod = (string) ($r['codigo'] ?? '');
            $out[$cod] = max(0, (int) $r['full_count'] - (int) $r['consumed_count']);
        }
        return $out;
    }

    /**
     * @return array<string, mixed>|null Erro a devolver na API ou null se OK.
     */
    private function assertVolumeAllowsUse(array $licenca): ?array
    {
        $modo = resolve_modo_controle_licenca($licenca['modo_controle_licenca'] ?? null, $licenca['produto_modo_controle_licenca'] ?? null);
        if ($modo !== 'volume') {
            return null;
        }
        $id = (int) $licenca['id'];
        $period = $this->repo->findActiveVolumePeriod($id);
        if (!$period) {
            return [
                'status' => 'error',
                'message' => 'Licença em modo volume sem período de quota configurado. Contacte o suporte.',
                'license_status' => 'volume_not_configured',
                'data' => null,
            ];
        }
        $periodId = (int) $period['id'];
        if ($this->repo->countVolumeModulosWithQuotaForPeriod($periodId) > 0) {
            $rows = $this->repo->listVolumeModulosByPeriodId($periodId);
            $tracked = [];
            foreach ($rows as $r) {
                if ((int) ($r['full_count'] ?? 0) > 0) {
                    $tracked[] = $r;
                }
            }
            if ($tracked === []) {
                return [
                    'status' => 'error',
                    'message' => 'Período de volume sem quotas por módulo (>0). Configure as quotas em Detalhes da licença.',
                    'license_status' => 'volume_not_configured',
                    'data' => null,
                ];
            }
            $someLeft = false;
            foreach ($tracked as $r) {
                if (max(0, (int) $r['full_count'] - (int) $r['consumed_count']) > 0) {
                    $someLeft = true;
                    break;
                }
            }
            if (!$someLeft) {
                return [
                    'status' => 'error',
                    'message' => 'Quota de volume esgotada em todos os módulos do período atual.',
                    'license_status' => 'volume_exhausted',
                    'data' => null,
                ];
            }
            return null;
        }

        $remaining = (int) $period['full_count'] - (int) $period['consumed_count'];
        if ($remaining <= 0) {
            return [
                'status' => 'error',
                'message' => 'Quota de volume esgotada para o período atual.',
                'license_status' => 'volume_exhausted',
                'data' => null,
            ];
        }
        return null;
    }

    private function formatLicenseData(array $licenca): array
    {
        $licencaId = (int) $licenca['id'];
        $entitlementsWithQty = $this->repo->getEntitlementsWithQuantityByLicencaId($licencaId);
        $modulosHab = array_column($entitlementsWithQty, 'codigo');
        $modo = resolve_modo_controle_licenca($licenca['modo_controle_licenca'] ?? null, $licenca['produto_modo_controle_licenca'] ?? null);
        $activeCount = $this->repo->countActiveActivations($licencaId);
        $maxAtiv = (int) ($licenca['numero_ativacoes_permitidas'] ?? 1);
        $station = [
            'active_installations' => $activeCount,
            'maximum' => $maxAtiv,
            'available' => $maxAtiv > 0 ? max(0, $maxAtiv - $activeCount) : null,
        ];
        $volume = null;
        if ($modo === 'volume') {
            $p = $this->repo->findActiveVolumePeriod($licencaId);
            if ($p) {
                $entByCod = [];
                $entVolByCod = [];
                foreach ($entitlementsWithQty as $e) {
                    $lk = strtolower((string) $e['codigo']);
                    $entByCod[$lk] = (int) $e['quantidade'];
                    $entVolByCod[$lk] = (int) ($e['volume_quota'] ?? 0);
                }
                $pid = (int) $p['id'];
                $volRows = $this->repo->listVolumeModulosByPeriodId($pid);
                $modulesOut = [];
                foreach ($volRows as $r) {
                    if ((int) ($r['full_count'] ?? 0) <= 0) {
                        continue;
                    }
                    $cod = (string) ($r['codigo'] ?? '');
                    $lc = strtolower($cod);
                    $modulesOut[] = [
                        'codigo' => $cod,
                        'nome' => (string) ($r['nome'] ?? ''),
                        'full_count' => (int) $r['full_count'],
                        'consumed_count' => (int) $r['consumed_count'],
                        'remaining' => max(0, (int) $r['full_count'] - (int) $r['consumed_count']),
                        'entitlement_quantidade' => $entByCod[$lc] ?? 0,
                        'volume_quota_licenca' => $entVolByCod[$lc] ?? 0,
                    ];
                }
                $volume = [
                    'remaining' => max(0, (int) $p['full_count'] - (int) $p['consumed_count']),
                    'full_count' => (int) $p['full_count'],
                    'consumed_count' => (int) $p['consumed_count'],
                    'periodo_inicio' => $p['periodo_inicio'],
                    'periodo_fim' => $p['periodo_fim'],
                    'data_renovacao' => $p['data_renovacao'],
                    'unidade' => $p['unidade'],
                ];
                if ($modulesOut !== []) {
                    $volume['modules'] = $modulesOut;
                    $volume['remaining'] = array_sum(array_column($modulesOut, 'remaining'));
                }
            }
        }
        return [
            'produto_nome' => $licenca['nome_produto'],
            'tipo_licenca' => $licenca['tipo_licenca'],
            'data_termino_validade' => $licenca['data_termino_validade'] ?? null,
            'numero_usuarios' => isset($licenca['numero_usuarios']) ? (int) $licenca['numero_usuarios'] : null,
            'vitalicia' => !empty($licenca['vitalicia']),
            'versao_software_associada' => $licenca['versao_software_associada'] ?? null,
            'modulos_habilitados' => $modulosHab,
            'entitlements' => $entitlementsWithQty,
            'modo_controle_licenca' => $modo,
            'station' => $station,
            'volume' => $volume,
        ];
    }
}
