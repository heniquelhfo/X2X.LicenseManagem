<?php
/**
 * Página de Detalhes da Licença e Gerenciamento de Ativações
 */

session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';
require_once __DIR__ . '/../includes/license_control_types.php';
require_once __DIR__ . '/../includes/LicenseRepository.php';

$mensagem_feedback = '';
$licenca_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$licenca_id) {
    header("Location: licencas.php");
    exit;
}

$LIST_FILTERS_PAGE_ID = 'admin_licenca_ativacoes_' . $licenca_id;
$LIST_FILTERS_DEFAULTS = ['pagina' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao']) && $_POST['listagem_acao'] === 'paginacao') {
    if (!csrf_validate()) {
        $view_q = (isset($_POST['view_context']) && $_POST['view_context'] === 'modal') ? '&view=modal' : '';
        header('Location: licenca_detalhes.php?id=' . (int) $licenca_id . $view_q);
        exit;
    }
    $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
    if ($p < 1) {
        $p = 1;
    }
    $cur = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
    $cur['pagina'] = $p;
    list_filter_session_set($LIST_FILTERS_PAGE_ID, $cur, $LIST_FILTERS_DEFAULTS);
    $view_q = (isset($_POST['view_context']) && $_POST['view_context'] === 'modal') ? '&view=modal' : '';
    header('Location: licenca_detalhes.php?id=' . (int) $licenca_id . $view_q);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['pagina_ativacoes'])) {
    $p = max(1, (int) $_GET['pagina_ativacoes']);
    list_filter_session_set($LIST_FILTERS_PAGE_ID, ['pagina' => $p], $LIST_FILTERS_DEFAULTS);
    $view_q = (isset($_GET['view']) && $_GET['view'] === 'modal') ? '&view=modal' : '';
    header('Location: licenca_detalhes.php?id=' . (int) $licenca_id . $view_q);
    exit;
}

// Ação: Revogar Ativação
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'revogar_ativacao' && isset($_GET['ativacao_id'])) {
    $ativacao_id_revogar = filter_input(INPUT_GET, 'ativacao_id', FILTER_VALIDATE_INT);
    if ($ativacao_id_revogar) {
        try {
            $pdo->beginTransaction();

            // Buscar hardware_id para o log antes de revogar
            $stmt_get_hwid = $pdo->prepare("SELECT hardware_id FROM ativacoes WHERE id = :id");
            $stmt_get_hwid->execute(['id' => $ativacao_id_revogar]);
            $ativacao_info_log = $stmt_get_hwid->fetch(PDO::FETCH_ASSOC);

            // Marcar ativação como revogada
            $stmt_revogar = $pdo->prepare("UPDATE ativacoes SET status_ativacao = 'revogada' WHERE id = :id AND licenca_id = :licenca_id");
            $stmt_revogar->execute(['id' => $ativacao_id_revogar, 'licenca_id' => $licenca_id]);

            if ($stmt_revogar->rowCount() > 0) {
                // Decrementar o contador de ativações realizadas na licença
                $stmt_update_lic = $pdo->prepare("UPDATE licencas SET numero_ativacoes_realizadas = GREATEST(0, numero_ativacoes_realizadas - 1) WHERE id = :id");
                $stmt_update_lic->execute(['id' => $licenca_id]);
                
                $pdo->commit();
                
                registrar_log_admin(
                    $pdo,
                    "Revogação de Ativação",
                    "Ativacao",
                    $ativacao_id_revogar,
                    ['licenca_id_associada' => $licenca_id, 'hardware_id_revogado' => $ativacao_info_log['hardware_id'] ?? 'N/A']
                );
                $mensagem_feedback = '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">Ativação revogada com sucesso!</div>';

            } else {
                $mensagem_feedback = '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded relative" role="alert">Ativação não encontrada ou já revogada.</div>';
                $pdo->rollBack();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem_feedback = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">Erro ao revogar ativação: ' . $e->getMessage() . '</div>';
        }
    }
}


// Buscar dados da licença
$sql_licenca = "SELECT l.*, p.nome as nome_produto, p.versao as versao_produto,
                p.modo_controle_licenca AS produto_modo_controle_licenca,
                cl.nome_cliente, e.nome_fantasia as nome_empresa, e.razao_social,
                DATE_FORMAT(l.data_criacao, '%d/%m/%Y %H:%i') as data_criacao_fmt,
                DATE_FORMAT(l.data_inicio_validade, '%d/%m/%Y') as data_inicio_validade_fmt,
                DATE_FORMAT(l.data_termino_validade, '%d/%m/%Y') as data_termino_validade_fmt,
                DATE_FORMAT(l.data_atualizacao, '%d/%m/%Y %H:%i') as data_atualizacao_fmt,
                DATE_FORMAT(l.ultimo_heartbeat, '%d/%m/%Y %H:%i') as ultimo_heartbeat_fmt
                FROM licencas l
                JOIN produtos p ON l.produto_id = p.id
                JOIN clientes cl ON l.cliente_id = cl.id
                LEFT JOIN empresas e ON cl.empresa_id = e.id
                WHERE l.id = :licenca_id";
$stmt_licenca = $pdo->prepare($sql_licenca);
$stmt_licenca->execute(['licenca_id' => $licenca_id]);
$licenca = $stmt_licenca->fetch(PDO::FETCH_ASSOC);

if (!$licenca) {
    // Guardar mensagem de erro na sessão para exibir na página de licenças, se desejar
    // $_SESSION['mensagem_erro_licencas'] = "Licença não encontrada."; 
    header("Location: licencas.php"); // Redireciona de volta para a lista
    exit;
}

$stmt_mods_vol = $pdo->prepare(
    'SELECT m.id, m.codigo, m.nome, COALESCE(lm.volume_quota, 0) AS volume_quota_prefill FROM licenca_modulos lm
     INNER JOIN modulos m ON m.id = lm.modulo_id AND m.ativo = 1
     WHERE lm.licenca_id = ? ORDER BY m.nome'
);
$stmt_mods_vol->execute([$licenca_id]);
$modulos_licenca_volume = $stmt_mods_vol->fetchAll(PDO::FETCH_ASSOC) ?: [];

$repoVol = new LicenseRepository($pdo);
$modo_efetivo = resolve_modo_controle_licenca($licenca['modo_controle_licenca'] ?? null, $licenca['produto_modo_controle_licenca'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'salvar_volume_periodo') {
    if (!csrf_validate()) {
        $mensagem_feedback = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">Token de segurança inválido.</div>';
    } elseif ($modo_efetivo !== 'volume') {
        $mensagem_feedback = '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded relative" role="alert">Esta licença não está em modo volume.</div>';
    } else {
        $pi = trim($_POST['periodo_inicio'] ?? '');
        $pf = trim($_POST['periodo_fim'] ?? '');
        $dr = trim($_POST['data_renovacao'] ?? '');
        $fc = isset($_POST['full_count']) ? (int) $_POST['full_count'] : -1;
        $un = trim($_POST['unidade'] ?? 'pages');
        if ($pi === '' || $fc < 0) {
            $mensagem_feedback = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">Informe início do período e quota total (≥ 0).</div>';
        } else {
            try {
                $newPid = $repoVol->insertVolumePeriod(
                    (int) $licenca_id,
                    $pi,
                    $pf !== '' ? $pf : null,
                    $dr !== '' ? $dr : null,
                    $fc,
                    $un !== '' ? $un : 'pages'
                );
                $allowedModIds = array_map('intval', array_column($modulos_licenca_volume, 'id'));
                $vmQuota = [];
                if (!empty($_POST['vol_mod_full']) && is_array($_POST['vol_mod_full'])) {
                    foreach ($_POST['vol_mod_full'] as $mid => $q) {
                        $mid = (int) $mid;
                        if (!in_array($mid, $allowedModIds, true)) {
                            continue;
                        }
                        $vmQuota[$mid] = max(0, (int) $q);
                    }
                }
                if ($vmQuota !== []) {
                    $repoVol->insertVolumePeriodModulos($newPid, $vmQuota);
                }
                registrar_log_admin(
                    $pdo,
                    'Período de volume criado',
                    'Licenca',
                    (int) $licenca_id,
                    ['periodo_inicio' => $pi, 'full_count' => $fc, 'unidade' => $un, 'modulos_quota' => $vmQuota]
                );
                $vq = (isset($_POST['view_context']) && $_POST['view_context'] === 'modal') ? '&view=modal' : '';
                header('Location: licenca_detalhes.php?id=' . (int) $licenca_id . $vq);
                exit;
            } catch (PDOException $e) {
                $mensagem_feedback = '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">Erro ao gravar período: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}

$volume_periodos = $repoVol->listVolumePeriodsByLicencaId((int) $licenca_id);

// Configurações de Paginação para Ativações (estado na sessão; URL sem pagina_ativacoes)
$limite_ativacoes_por_pagina = 10;
$_ativ_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$pagina_atual_ativacoes = max(1, (int) $_ativ_fs['pagina']);
$offset_ativacoes = ($pagina_atual_ativacoes - 1) * $limite_ativacoes_por_pagina;

// Contar total de ativações para esta licença
$stmt_total_ativacoes = $pdo->prepare("SELECT COUNT(*) FROM ativacoes WHERE licenca_id = :licenca_id");
$stmt_total_ativacoes->execute(['licenca_id' => $licenca_id]);
$total_ativacoes = $stmt_total_ativacoes->fetchColumn();
$total_paginas_ativacoes = ceil($total_ativacoes / $limite_ativacoes_por_pagina);

// Buscar ativações da licença com paginação
$sql_ativacoes_paginada = "SELECT *, 
                  DATE_FORMAT(data_ativacao, '%d/%m/%Y %H:%i:%s') as data_ativacao_fmt,
                  DATE_FORMAT(ultimo_heartbeat, '%d/%m/%Y %H:%i:%s') as ultimo_heartbeat_fmt
                  FROM ativacoes 
                  WHERE licenca_id = :licenca_id 
                  ORDER BY data_ativacao DESC
                  LIMIT :limit OFFSET :offset";
$stmt_ativacoes = $pdo->prepare($sql_ativacoes_paginada);
$params_ativacoes = [
    'licenca_id' => $licenca_id,
    'limit' => $limite_ativacoes_por_pagina,
    'offset' => $offset_ativacoes
];
$stmt_ativacoes->execute($params_ativacoes);
$ativacoes = $stmt_ativacoes->fetchAll(PDO::FETCH_ASSOC);

// Verifica se a página está sendo exibida em um modal
$is_modal_view = isset($_GET['view']) && $_GET['view'] === 'modal';

$page_title = 'Detalhes da Licença: ' . htmlspecialchars($licenca['codigo_licenca']);

if (!$is_modal_view) {
    require_once __DIR__ . '/../includes/admin_header.php';
    require_once __DIR__ . '/../includes/admin_sidebar.php';
} else {
    // Se for modal, incluir apenas o necessário para o estilo funcionar
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'.$page_title.'</title><link rel="stylesheet" href="../assets/css/style.css"><script src="https://cdn.tailwindcss.com"></script><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"></head><body class="bg-primary-dark text-gray-300">';
}
?>

<!-- Conteúdo Principal da Página de Detalhes da Licença -->
<div class="<?php echo $is_modal_view ? '' : 'flex-1 flex flex-col overflow-hidden'; ?>">
    <?php if (!$is_modal_view): ?>
        <header class="bg-gray-800 text-white shadow p-4 flex justify-between items-center">
            <h1 class="text-2xl font-semibold"><?php echo $page_title; ?></h1>
            <div class="flex items-center">
                <span class="text-sm mr-4 text-gray-400">Usuário: <?php echo htmlspecialchars($_SESSION['nome_usuario'] ?? 'Admin'); ?></span>
                <a href="licencas.php" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg text-sm transition duration-150 ease-in-out">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Voltar para Licenças
                </a>
            </div>
        </header>
    <?php endif; ?>
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-4 md:p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php
                    if (strpos($mensagem_feedback, 'sucesso') !== false) {
                        echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                    } elseif (strpos($mensagem_feedback, 'yellow-') !== false) {
                        echo 'bg-yellow-500 bg-opacity-20 text-yellow-200 border border-yellow-700';
                    } else {
                        echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700';
                    }
                ?>" role="alert">
                    <?php echo $mensagem_feedback; ?>
                </div>
            <?php endif; ?>

            <!-- Detalhes da Licença -->
            <div class="glass p-6 rounded-lg mb-8">
                <?php if ($is_modal_view): ?>
                    <h1 class="text-2xl font-bold text-white mb-4"><?php echo 'Licença: ' . htmlspecialchars($licenca['codigo_licenca']); ?></h1>
                <?php endif; ?>
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-info-circle mr-2 text-yellow-500"></i>Informações da Licença</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-sm text-gray-300">
                    <div><strong>Produto:</strong> <?php echo htmlspecialchars($licenca['nome_produto'] . ($licenca['versao_produto'] ? ' v' . $licenca['versao_produto'] : '')); ?></div>
                    <div><strong>Cliente:</strong> <?php echo htmlspecialchars($licenca['nome_cliente']); ?></div>
                    <div><strong>Empresa:</strong> <?php echo htmlspecialchars($licenca['nome_empresa'] ?: ($licenca['razao_social'] ?: 'N/A')); ?></div>
                    <div><strong>Tipo:</strong> <?php echo htmlspecialchars($licenca['tipo_licenca']); ?></div>
                    <div><strong>Status:</strong> <span class="px-2 py-1 rounded-full text-xs <?php switch ($licenca['status_licenca']) { case 'Ativa': echo 'text-green-400 bg-green-500/10'; break; case 'Pendente Ativação': echo 'text-yellow-400 bg-yellow-500/10'; break; case 'Expirada': echo 'text-red-400 bg-red-500/10'; break; case 'Cancelada': case 'Bloqueada': case 'Desativada': echo 'text-gray-400 bg-gray-500/10'; break; default: echo 'text-blue-400 bg-blue-500/10'; break; } ?>"><?php echo htmlspecialchars($licenca['status_licenca']); ?></span></div>
                    <div><strong>Ativações:</strong> <?php echo (int)$licenca['numero_ativacoes_realizadas']; ?> / <?php echo (int)$licenca['numero_ativacoes_permitidas']; ?></div>
                    <div><strong>Início Validade:</strong> <?php echo $licenca['data_inicio_validade_fmt'] ?: 'N/A'; ?></div>
                    <div><strong>Término Validade:</strong> <?php echo $licenca['data_termino_validade_fmt'] ?: 'N/A'; ?></div>
                    <div><strong>Nº Usuários:</strong> <?php echo $licenca['numero_usuarios'] ?: 'N/A'; ?></div>
                    <div><strong>Criada em:</strong> <?php echo $licenca['data_criacao_fmt']; ?></div>
                    <div><strong>Última Atualização:</strong> <?php echo $licenca['data_atualizacao_fmt'] ?: 'N/A'; ?></div>
                    <div><strong>Último Heartbeat (Licença):</strong> <?php echo $licenca['ultimo_heartbeat_fmt'] ?: 'N/A'; ?></div>
                    <div><strong>Modo de controlo (efetivo):</strong> <span class="font-mono text-yellow-400"><?php echo htmlspecialchars($modo_efetivo); ?></span>
                        <span class="text-gray-500 text-xs block mt-1">Produto: <?php echo htmlspecialchars($licenca['produto_modo_controle_licenca'] ?? 'station'); ?> · Licença: <?php echo ($licenca['modo_controle_licenca'] ?? '') !== '' && $licenca['modo_controle_licenca'] !== null ? htmlspecialchars((string) $licenca['modo_controle_licenca']) : 'herdado'; ?></span>
                    </div>
                    <div class="lg:col-span-3"><strong>Observações:</strong> <?php echo nl2br(htmlspecialchars($licenca['observacoes'] ?: 'Nenhuma')); ?></div>
                </div>
                <!--
                <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end">
                     <a href="licencas.php?acao=editar&id=<?php echo $licenca['id']; ?>" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition text-sm">
                        <i class="fas fa-pencil-alt mr-2"></i>Editar Licença (Abrir Modal)
                    </a>
                </div>
                -->
            </div>

            <?php if ($modo_efetivo === 'volume'): ?>
            <?php $periodo_ativo_vol = $repoVol->findActiveVolumePeriod((int) $licenca_id); ?>
            <div class="glass p-6 rounded-lg mb-8">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-chart-area mr-2 text-yellow-500"></i>Quota volume (períodos)</h2>
                <?php if ($periodo_ativo_vol): ?>
                    <p class="text-sm text-green-300 mb-4">Período ativo: <?php echo htmlspecialchars($periodo_ativo_vol['periodo_inicio']); ?> —
                        <?php echo $periodo_ativo_vol['periodo_fim'] ? htmlspecialchars($periodo_ativo_vol['periodo_fim']) : 'sem fim'; ?> ·
                        Restante: <strong><?php echo max(0, (int) $periodo_ativo_vol['full_count'] - (int) $periodo_ativo_vol['consumed_count']); ?></strong> /
                        <?php echo (int) $periodo_ativo_vol['full_count']; ?> <?php echo htmlspecialchars($periodo_ativo_vol['unidade']); ?></p>
                <?php else: ?>
                    <p class="text-sm text-yellow-300 mb-4">Sem período ativo para a data de hoje. Adicione um período abaixo ou a validação da API falhará com <code>volume_not_configured</code>.</p>
                <?php endif; ?>
                <?php if (!empty($volume_periodos)): ?>
                <div class="glass-light rounded-lg overflow-x-auto mb-6">
                    <table class="w-full text-sm text-gray-300">
                        <thead><tr class="border-b border-gray-700">
                            <th class="text-left py-2 px-3">Início</th><th class="text-left py-2 px-3">Fim</th><th class="text-left py-2 px-3">Renovação</th>
                            <th class="text-right py-2 px-3">Total</th><th class="text-right py-2 px-3">Consumido</th><th class="text-left py-2 px-3">Unidade</th><th class="text-center py-2 px-3">Ativo</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($volume_periodos as $vp): ?>
                            <tr class="border-b border-gray-700 <?php echo ($periodo_ativo_vol && (int) $vp['id'] === (int) $periodo_ativo_vol['id']) ? 'bg-yellow-500/10' : ''; ?>">
                                <td class="py-2 px-3"><?php echo htmlspecialchars($vp['periodo_inicio']); ?></td>
                                <td class="py-2 px-3"><?php echo $vp['periodo_fim'] ? htmlspecialchars($vp['periodo_fim']) : '—'; ?></td>
                                <td class="py-2 px-3"><?php echo $vp['data_renovacao'] ? htmlspecialchars($vp['data_renovacao']) : '—'; ?></td>
                                <td class="py-2 px-3 text-right"><?php echo (int) $vp['full_count']; ?></td>
                                <td class="py-2 px-3 text-right"><?php echo (int) $vp['consumed_count']; ?></td>
                                <td class="py-2 px-3"><?php echo htmlspecialchars($vp['unidade']); ?></td>
                                <td class="py-2 px-3 text-center"><?php echo !empty($vp['ativo']) ? 'Sim' : 'Não'; ?></td>
                            </tr>
                            <?php
                            $vpm_rows = $repoVol->listVolumeModulosByPeriodId((int) $vp['id']);
                            $vpm_show = array_filter($vpm_rows, static function ($r) {
                                return (int) ($r['full_count'] ?? 0) > 0;
                            });
                            if (!empty($vpm_show)):
                            ?>
                            <tr class="border-b border-gray-700 bg-gray-800/40">
                                <td class="py-2 px-3 text-xs text-gray-400" colspan="7">Por módulo:
                                    <?php
                                    $bits = [];
                                    foreach ($vpm_show as $mr) {
                                        $rem = max(0, (int) $mr['full_count'] - (int) $mr['consumed_count']);
                                        $bits[] = htmlspecialchars((string) $mr['codigo']) . ' ' . $rem . '/' . (int) $mr['full_count'];
                                    }
                                    echo implode(' · ', $bits);
                                    ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                <h3 class="text-lg font-semibold text-white mb-3">Novo período</h3>
                <form method="post" action="licenca_detalhes.php?id=<?php echo (int) $licenca_id; ?><?php echo $is_modal_view ? '&view=modal' : ''; ?>" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="acao" value="salvar_volume_periodo">
                    <?php if ($is_modal_view): ?><input type="hidden" name="view_context" value="modal"><?php endif; ?>
                    <div>
                        <label class="block text-gray-400 mb-1" for="periodo_inicio_vol">Início período <span class="text-red-400">*</span></label>
                        <input class="input-field glass-light w-full px-3 py-2 rounded-lg" type="date" id="periodo_inicio_vol" name="periodo_inicio" required>
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-1" for="periodo_fim_vol">Fim período</label>
                        <input class="input-field glass-light w-full px-3 py-2 rounded-lg" type="date" id="periodo_fim_vol" name="periodo_fim">
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-1" for="data_renovacao_vol">Data renovação</label>
                        <input class="input-field glass-light w-full px-3 py-2 rounded-lg" type="date" id="data_renovacao_vol" name="data_renovacao">
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-1" for="full_count_vol">Quota total <span class="text-red-400">*</span></label>
                        <input class="input-field glass-light w-full px-3 py-2 rounded-lg" type="number" id="full_count_vol" name="full_count" min="0" value="0" required>
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-1" for="unidade_vol">Unidade</label>
                        <input class="input-field glass-light w-full px-3 py-2 rounded-lg" type="text" id="unidade_vol" name="unidade" value="pages" placeholder="pages, documents…">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-medium py-2 px-4 rounded-lg hover:opacity-90">Adicionar período</button>
                    </div>
                    <?php if (!empty($modulos_licenca_volume)): ?>
                    <div class="lg:col-span-3 border-t border-gray-700 pt-4 mt-2">
                        <p class="text-sm text-gray-400 mb-2">Quota por módulo (opcional). Se preencher pelo menos um valor &gt; 0, a API passa a exigir <code class="text-yellow-200">volume_por_modulo</code> no <code>report_usage</code> e o JSON de validação inclui <code>data.volume.modules</code>.</p>
                        <div class="glass-light rounded-lg overflow-x-auto">
                            <table class="w-full text-sm text-gray-300">
                                <thead><tr class="border-b border-gray-700">
                                    <th class="text-left py-2 px-3">Módulo</th>
                                    <th class="text-left py-2 px-3">Código</th>
                                    <th class="text-right py-2 px-3 w-36">Quota no período</th>
                                </tr></thead>
                                <tbody>
                                    <?php foreach ($modulos_licenca_volume as $mv): ?>
                                    <tr class="border-b border-gray-700">
                                        <td class="py-2 px-3"><?php echo htmlspecialchars($mv['nome']); ?></td>
                                        <td class="py-2 px-3 font-mono text-yellow-200/90"><?php echo htmlspecialchars($mv['codigo']); ?></td>
                                        <td class="py-2 px-3 text-right">
                                            <input class="input-field glass-light w-full max-w-[8rem] ml-auto px-2 py-1 rounded text-right" type="number" min="0" value="<?php echo (int) ($mv['volume_quota_prefill'] ?? 0); ?>" name="vol_mod_full[<?php echo (int) $mv['id']; ?>]" title="0 = não controlar volume neste módulo. Pré-preenchido a partir da coluna Volume em Licenças.">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>

            <!-- Tabela de Ativações -->
            <div class="glass p-6 rounded-lg my-6">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-satellite-dish mr-2 text-yellow-500"></i>Histórico de Ativações</h2>
                <?php if (empty($ativacoes)): ?>
                    <p class="py-4 text-center text-gray-400">Nenhuma ativação registrada para esta licença.</p>
                <?php else: ?>
                <div class="glass-light rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300">
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Hardware ID</th>
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Data Ativação</th>
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">IP Ativação</th>
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Status</th>
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Último Heartbeat</th>
                                <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php foreach ($ativacoes as $ativacao): ?>
                            <tr class="border-b border-gray-700 table-row">
                                <td class="py-3 px-4 font-mono text-xs"><?php echo htmlspecialchars($ativacao['hardware_id']); ?></td>
                                <td class="py-3 px-4 text-xs"><?php echo $ativacao['data_ativacao_fmt']; ?></td>
                                <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($ativacao['ip_ativacao'] ?: 'N/A'); ?></td>
                                <td class="py-3 px-4 text-xs">
                                    <span class="px-2 py-1 rounded-full text-xs <?php 
                                        switch ($ativacao['status_ativacao']) {
                                            case 'ativa': echo 'text-green-400 bg-green-500/10'; break;
                                            case 'inativa': echo 'text-yellow-400 bg-yellow-500/10'; break;
                                            case 'revogada': echo 'text-red-400 bg-red-500/10'; break;
                                            default: echo 'text-gray-400 bg-gray-500/10'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst(htmlspecialchars($ativacao['status_ativacao'])); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-xs"><?php echo $ativacao['ultimo_heartbeat_fmt'] ?: 'N/A'; ?></td>
                                <td class="py-3 px-4 text-xs">
                                    <?php if ($ativacao['status_ativacao'] === 'ativa'): ?>
                                        <a href="licenca_detalhes.php?id=<?php echo $licenca_id; ?>&acao=revogar_ativacao&ativacao_id=<?php echo $ativacao['id']; ?>" 
                                           class="text-red-400 hover:text-red-300 hover:underline" 
                                           onclick="return confirm('Tem certeza que deseja revogar esta ativação específica? Isso liberará uma vaga de ativação para esta licença.');" 
                                           title="Revogar Ativação">
                                            <i class="fas fa-ban"></i> Revogar
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-500 italic">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                </div>
                <!-- Paginação para Ativações -->
                <?php if ($total_paginas_ativacoes > 1): ?>
                <div class="flex justify-between items-center mt-4 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual_ativacoes; ?> de <?php echo $total_paginas_ativacoes; ?> (Total de <?php echo $total_ativacoes; ?> ativações)
                    </div>
                    <div class="flex items-center space-x-1">
                        <?php if ($pagina_atual_ativacoes > 1): ?>
                            <form method="post" action="licenca_detalhes.php?id=<?php echo (int) $licenca_id; ?><?php echo $is_modal_view ? '&view=modal' : ''; ?>" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual_ativacoes - 1); ?>">
                                <?php if ($is_modal_view): ?><input type="hidden" name="view_context" value="modal"><?php endif; ?>
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Página anterior"><i class="fas fa-chevron-left"></i></button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled><i class="fas fa-chevron-left"></i></button>
                        <?php endif; ?>
                        <?php if ($pagina_atual_ativacoes < $total_paginas_ativacoes): ?>
                            <form method="post" action="licenca_detalhes.php?id=<?php echo (int) $licenca_id; ?><?php echo $is_modal_view ? '&view=modal' : ''; ?>" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual_ativacoes + 1); ?>">
                                <?php if ($is_modal_view): ?><input type="hidden" name="view_context" value="modal"><?php endif; ?>
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Próxima página"><i class="fas fa-chevron-right"></i></button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled><i class="fas fa-chevron-right"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<?php
if (!$is_modal_view) {
    require_once __DIR__ . '/../includes/admin_footer.php';
} else {
    echo '</body></html>';
}
?>
