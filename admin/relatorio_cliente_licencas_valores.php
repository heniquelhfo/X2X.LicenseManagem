<?php
/**
 * Relatório: produto(s), licença(s) e valor por cliente.
 * Grid com filtros e paginação (10 a 100 registros por página) para consultas eficientes.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$LIST_FILTERS_PAGE_ID = 'admin_relatorio_cliente_licencas';
$LIST_FILTERS_DEFAULTS = [
    'cliente_id' => '',
    'produto_id' => '',
    'status_licenca' => '',
    'validade_de' => '',
    'validade_ate' => '',
    'per_page' => 25,
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            // feedback opcional; página segue sem filtros alterados
            header('Location: relatorio_cliente_licencas_valores.php');
            exit;
        }
        if ($la === 'limpar_filtros') {
            list_filter_session_clear($LIST_FILTERS_PAGE_ID);
            header('Location: relatorio_cliente_licencas_valores.php');
            exit;
        }
        if ($la === 'aplicar_filtros') {
            $pp = isset($_POST['per_page']) ? (int) $_POST['per_page'] : 25;
            $opcoes = [10, 25, 50, 100];
            if (!in_array($pp, $opcoes, true)) {
                $pp = 25;
            }
            list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                'cliente_id' => trim($_POST['cliente_id'] ?? ''),
                'produto_id' => trim($_POST['produto_id'] ?? ''),
                'status_licenca' => trim($_POST['status_licenca'] ?? ''),
                'validade_de' => trim($_POST['validade_de'] ?? ''),
                'validade_ate' => trim($_POST['validade_ate'] ?? ''),
                'per_page' => $pp,
                'pagina' => 1,
            ], $LIST_FILTERS_DEFAULTS);
            header('Location: relatorio_cliente_licencas_valores.php');
            exit;
        }
        if ($la === 'paginacao') {
            $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
            if ($p < 1) {
                $p = 1;
            }
            $cur = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
            $cur['pagina'] = $p;
            list_filter_session_set($LIST_FILTERS_PAGE_ID, $cur, $LIST_FILTERS_DEFAULTS);
            header('Location: relatorio_cliente_licencas_valores.php');
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tem_legacy = isset($_GET['pagina'])
        || isset($_GET['cliente_id'])
        || isset($_GET['produto_id'])
        || isset($_GET['status_licenca'])
        || isset($_GET['validade_de'])
        || isset($_GET['validade_ate'])
        || isset($_GET['per_page']);
    if ($tem_legacy) {
        $pp = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 25;
        if (!in_array($pp, [10, 25, 50, 100], true)) {
            $pp = 25;
        }
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'cliente_id' => trim($_GET['cliente_id'] ?? ''),
            'produto_id' => trim($_GET['produto_id'] ?? ''),
            'status_licenca' => trim($_GET['status_licenca'] ?? ''),
            'validade_de' => trim($_GET['validade_de'] ?? ''),
            'validade_ate' => trim($_GET['validade_ate'] ?? ''),
            'per_page' => $pp,
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: relatorio_cliente_licencas_valores.php');
        exit;
    }
}

$_rel_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_cliente_id = $_rel_fs['cliente_id'] !== '' ? (int) $_rel_fs['cliente_id'] : null;
$filtro_produto_id = $_rel_fs['produto_id'] !== '' ? (int) $_rel_fs['produto_id'] : null;
$filtro_status = $_rel_fs['status_licenca'] !== '' ? trim($_rel_fs['status_licenca']) : null;
$filtro_validade_de = $_rel_fs['validade_de'] !== '' ? trim($_rel_fs['validade_de']) : null;
$filtro_validade_ate = $_rel_fs['validade_ate'] !== '' ? trim($_rel_fs['validade_ate']) : null;

$opcoes_per_page = [10 => 10, 25 => 25, 50 => 50, 100 => 100];
$per_page = (int) $_rel_fs['per_page'];
if (!isset($opcoes_per_page[$per_page])) {
    $per_page = 25;
}
$pagina_atual = max(1, (int) $_rel_fs['pagina']);

$page_title = 'Relatório por cliente';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';

$clientes_lista = $pdo->query("SELECT c.id, c.nome_cliente, e.nome_fantasia FROM clientes c LEFT JOIN empresas e ON c.empresa_id = e.id ORDER BY c.nome_cliente")->fetchAll(PDO::FETCH_ASSOC);
$produtos_lista = $pdo->query("SELECT id, nome, versao FROM produtos WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$licencas_cols = ['l.id', 'l.produto_id', 'l.cliente_id', 'l.codigo_licenca', 'l.data_inicio_validade', 'l.data_termino_validade', 'l.status_licenca', 'pr.nome as produto_nome', 'pr.versao as produto_versao', 'c.nome_cliente', 'e.nome_fantasia'];
$has_tipo_id = false;
try {
    $chk = $pdo->query("SHOW COLUMNS FROM licencas LIKE 'tipo_licenca_id'");
    if ($chk && $chk->rowCount() > 0) {
        $has_tipo_id = true;
        $licencas_cols[] = 'l.tipo_licenca_id';
    }
} catch (PDOException $e) { }
if (!$has_tipo_id) {
    $licencas_cols[] = 'l.tipo_licenca';
}

$sql_base = "FROM licencas l
  JOIN produtos pr ON l.produto_id = pr.id
  JOIN clientes c ON l.cliente_id = c.id
  LEFT JOIN empresas e ON c.empresa_id = e.id
  WHERE 1=1";
$params = [];
if ($filtro_cliente_id) {
    $sql_base .= " AND l.cliente_id = ?";
    $params[] = $filtro_cliente_id;
}
if ($filtro_produto_id) {
    $sql_base .= " AND l.produto_id = ?";
    $params[] = $filtro_produto_id;
}
if ($filtro_status !== null) {
    $sql_base .= " AND l.status_licenca = ?";
    $params[] = $filtro_status;
}
if ($filtro_validade_de) {
    $sql_base .= " AND l.data_termino_validade >= ?";
    $params[] = $filtro_validade_de;
}
if ($filtro_validade_ate) {
    $sql_base .= " AND l.data_termino_validade <= ?";
    $params[] = $filtro_validade_ate;
}

$order_sql = " ORDER BY c.nome_cliente, pr.nome, l.id";

$stmt_count = $pdo->prepare("SELECT COUNT(*) " . $sql_base);
$stmt_count->execute($params);
$total_registros = (int) $stmt_count->fetchColumn();
$total_paginas = $total_registros > 0 ? (int) ceil($total_registros / $per_page) : 1;
$pagina_atual = min($pagina_atual, max(1, $total_paginas));
$offset = ($pagina_atual - 1) * $per_page;

$sql_licencas = "SELECT " . implode(", ", $licencas_cols) . " " . $sql_base . $order_sql . " LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;
$stmt = $pdo->prepare($sql_licencas);
$stmt->execute($params);
$licencas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$impostos_ativos = [];
$regras_ativas = [];
try {
    $impostos_ativos = $pdo->query("SELECT * FROM impostos_encargos WHERE ativo = 1 AND tipo = 'percentual' ORDER BY ordem_exibicao, nome")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { }
try {
    $regras_ativas = $pdo->query("SELECT * FROM regras_comerciais WHERE ativo = 1 ORDER BY tipo, nome")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { }

function valor_ref_licenca($pdo, $produto_id, $tipo_licenca_id) {
    try {
        if ($tipo_licenca_id) {
            $st = $pdo->prepare("SELECT valor, moeda FROM precificacao WHERE produto_id = ? AND tipo_licenca_id = ? AND ativo = 1 ORDER BY id LIMIT 1");
            $st->execute([$produto_id, $tipo_licenca_id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) return [(float)$row['valor'], $row['moeda']];
        }
        $st = $pdo->prepare("SELECT valor, moeda FROM precificacao WHERE produto_id = ? AND ativo = 1 ORDER BY tipo_licenca_id IS NOT NULL DESC, id LIMIT 1");
        $st->execute([$produto_id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) return [(float)$row['valor'], $row['moeda']];
    } catch (PDOException $e) { }
    return [0, 'BRL'];
}

function valor_modulos_licenca($pdo, $licenca_id, $produto_id) {
    try {
        $st = $pdo->prepare("
            SELECT COALESCE(SUM(pmp.valor), 0) as total FROM licenca_modulos lm
            JOIN precificacao_modulo_produto pmp ON pmp.modulo_id = lm.modulo_id AND pmp.produto_id = ?
            WHERE lm.licenca_id = ? AND pmp.ativo = 1
        ");
        $st->execute([$produto_id, $licenca_id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? (float)$row['total'] : 0;
    } catch (PDOException $e) { }
    return 0;
}

function fmt_moeda($v, $moeda = 'BRL') {
    $v = (float) $v;
    if ($moeda === 'BRL') return 'R$ ' . number_format($v, 2, ',', '.');
    if ($moeda === 'USD') return '$ ' . number_format($v, 2, '.', ',');
    return $moeda . ' ' . number_format($v, 2, '.', ',');
}

$status_opcoes = ['Pendente Ativação', 'Ativa', 'Expirada', 'Cancelada', 'Renovada', 'Desativada', 'Bloqueada'];

$linhas_relatorio = [];
foreach ($licencas as $lic) {
    $tipo_id = $has_tipo_id ? ($lic['tipo_licenca_id'] ?? null) : null;
    list($valor_ref, $moeda) = valor_ref_licenca($pdo, $lic['produto_id'], $tipo_id);
    $valor_modulos = valor_modulos_licenca($pdo, $lic['id'], $lic['produto_id']);
    $base = $valor_ref + $valor_modulos;
    $total_impostos = 0;
    foreach ($impostos_ativos as $imp) {
        $total_impostos += $base * ((float)$imp['valor'] / 100);
    }
    $total_regras = 0;
    foreach ($regras_ativas as $reg) {
        $total_regras += $base * ((float)$reg['percentual'] / 100);
    }
    $total_licenca = $base + $total_impostos + $total_regras;
    $linhas_relatorio[] = [
        'nome_cliente' => $lic['nome_cliente'],
        'nome_fantasia' => $lic['nome_fantasia'] ?? '',
        'produto_nome' => $lic['produto_nome'],
        'produto_versao' => $lic['produto_versao'] ?? '',
        'codigo_licenca' => $lic['codigo_licenca'],
        'data_inicio' => $lic['data_inicio_validade'],
        'data_termino' => $lic['data_termino_validade'],
        'status_licenca' => $lic['status_licenca'],
        'valor_ref' => $valor_ref,
        'valor_modulos' => $valor_modulos,
        'impostos' => $total_impostos,
        'regras' => $total_regras,
        'total' => $total_licenca,
        'moeda' => $moeda,
    ];
}

?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">
            <div class="glass p-6 rounded-lg mb-6">
                <h2 class="text-xl font-bold text-white mb-2"><i class="fas fa-chart-bar mr-2 text-yellow-500"></i> Relatório: produto(s), licença(s) e valor por cliente</h2>
                <p class="text-gray-400 text-sm mb-4">Valores de referência (precificação por produto/tipo), preços de módulos por produto, impostos/encargos e manutenção/suporte aplicados. Use os filtros e a paginação para consultas eficientes.</p>
                <form method="POST" action="relatorio_cliente_licencas_valores.php" class="space-y-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="flex flex-wrap items-end gap-4">
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Cliente</label>
                            <select name="cliente_id" class="input-field glass-light px-4 py-2 rounded-lg min-w-[180px]">
                                <option value="">Todos os clientes</option>
                                <?php foreach ($clientes_lista as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $filtro_cliente_id === (int)$c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nome_cliente'] . ($c['nome_fantasia'] ? ' (' . $c['nome_fantasia'] . ')' : '')); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Produto</label>
                            <select name="produto_id" class="input-field glass-light px-4 py-2 rounded-lg min-w-[180px]">
                                <option value="">Todos os produtos</option>
                                <?php foreach ($produtos_lista as $pr): ?>
                                    <option value="<?php echo $pr['id']; ?>" <?php echo $filtro_produto_id === (int)$pr['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($pr['nome'] . ($pr['versao'] ? ' v' . $pr['versao'] : '')); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Status da licença</label>
                            <select name="status_licenca" class="input-field glass-light px-4 py-2 rounded-lg min-w-[160px]">
                                <option value="">Todos</option>
                                <?php foreach ($status_opcoes as $s): ?>
                                    <option value="<?php echo htmlspecialchars($s); ?>" <?php echo $filtro_status === $s ? 'selected' : ''; ?>><?php echo htmlspecialchars($s); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Validade até (de)</label>
                            <input type="date" name="validade_de" value="<?php echo htmlspecialchars($filtro_validade_de ?? ''); ?>" class="input-field glass-light px-4 py-2 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Validade até (até)</label>
                            <input type="date" name="validade_ate" value="<?php echo htmlspecialchars($filtro_validade_ate ?? ''); ?>" class="input-field glass-light px-4 py-2 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-gray-400 text-sm mb-1">Registros por página</label>
                            <select name="per_page" class="input-field glass-light px-4 py-2 rounded-lg">
                                <?php foreach ($opcoes_per_page as $v): ?>
                                    <option value="<?php echo $v; ?>" <?php echo $per_page === $v ? 'selected' : ''; ?>><?php echo $v; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium">Filtrar</button>
                        <button type="submit" name="listagem_acao" value="limpar_filtros" form="formLimparRelatorio" class="glass-light hover:bg-gray-700 text-gray-300 px-4 py-2 rounded-lg font-medium">Limpar</button>
                    </div>
                </form>
                <form method="POST" action="relatorio_cliente_licencas_valores.php" id="formLimparRelatorio" class="hidden">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="limpar_filtros">
                </form>
            </div>

            <?php if (empty($linhas_relatorio)): ?>
                <div class="glass p-6 rounded-lg text-center text-gray-400">Nenhuma licença encontrada para o filtro selecionado.</div>
            <?php else: ?>
                <div class="glass p-6 rounded-lg mb-4">
                    <p class="text-gray-400 text-sm mb-3">
                        Exibindo <strong class="text-white"><?php echo count($linhas_relatorio); ?></strong> de <strong class="text-white"><?php echo $total_registros; ?></strong> licença(s).
                        <?php if ($total_paginas > 1): ?> Página <strong class="text-white"><?php echo $pagina_atual; ?></strong> de <strong class="text-white"><?php echo $total_paginas; ?></strong>.<?php endif; ?>
                    </p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                    <th class="py-2 px-3">Cliente</th>
                                    <th class="py-2 px-3">Produto</th>
                                    <th class="py-2 px-3">Código licença</th>
                                    <th class="py-2 px-3">Validade</th>
                                    <th class="py-2 px-3 text-right">Valor ref.</th>
                                    <th class="py-2 px-3 text-right">Módulos</th>
                                    <th class="py-2 px-3 text-right">Impostos/Enc.</th>
                                    <th class="py-2 px-3 text-right">Manut./Suporte</th>
                                    <th class="py-2 px-3 text-right font-semibold">Total</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php foreach ($linhas_relatorio as $linha): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-2 px-3"><?php echo htmlspecialchars($linha['nome_cliente'] . ($linha['nome_fantasia'] ? ' (' . $linha['nome_fantasia'] . ')' : '')); ?></td>
                                    <td class="py-2 px-3"><?php echo htmlspecialchars($linha['produto_nome'] . ($linha['produto_versao'] ? ' v' . $linha['produto_versao'] : '')); ?></td>
                                    <td class="py-2 px-3 font-mono text-xs"><?php echo htmlspecialchars($linha['codigo_licenca']); ?></td>
                                    <td class="py-2 px-3"><?php echo $linha['data_inicio'] ? date('d/m/Y', strtotime($linha['data_inicio'])) : '—'; ?> a <?php echo $linha['data_termino'] ? date('d/m/Y', strtotime($linha['data_termino'])) : '—'; ?></td>
                                    <td class="py-2 px-3 text-right"><?php echo fmt_moeda($linha['valor_ref'], $linha['moeda']); ?></td>
                                    <td class="py-2 px-3 text-right"><?php echo $linha['valor_modulos'] > 0 ? fmt_moeda($linha['valor_modulos'], $linha['moeda']) : '—'; ?></td>
                                    <td class="py-2 px-3 text-right"><?php echo $linha['impostos'] > 0 ? fmt_moeda($linha['impostos'], $linha['moeda']) : '—'; ?></td>
                                    <td class="py-2 px-3 text-right"><?php echo $linha['regras'] > 0 ? fmt_moeda($linha['regras'], $linha['moeda']) : '—'; ?></td>
                                    <td class="py-2 px-3 text-right font-semibold"><?php echo fmt_moeda($linha['total'], $linha['moeda']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($total_paginas > 1): ?>
                    <nav class="flex flex-wrap items-center justify-between gap-2 mt-4 pt-4 border-t border-gray-700" aria-label="Paginação">
                        <p class="text-gray-400 text-sm">
                            Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (<?php echo $total_registros; ?> registro(s) no total).
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if ($pagina_atual > 1): ?>
                                <form method="post" action="relatorio_cliente_licencas_valores.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                    <input type="hidden" name="cliente_id" value="<?php echo htmlspecialchars((string) $_rel_fs['cliente_id']); ?>">
                                    <input type="hidden" name="produto_id" value="<?php echo htmlspecialchars((string) $_rel_fs['produto_id']); ?>">
                                    <input type="hidden" name="status_licenca" value="<?php echo htmlspecialchars((string) $_rel_fs['status_licenca']); ?>">
                                    <input type="hidden" name="validade_de" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_de']); ?>">
                                    <input type="hidden" name="validade_ate" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_ate']); ?>">
                                    <input type="hidden" name="per_page" value="<?php echo (int) $per_page; ?>">
                                    <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-3 rounded-lg text-sm"><i class="fas fa-chevron-left mr-1"></i> Anterior</button>
                                </form>
                            <?php endif; ?>
                            <?php
                            $inicio = max(1, $pagina_atual - 2);
                            $fim = min($total_paginas, $pagina_atual + 2);
                            for ($p = $inicio; $p <= $fim; $p++):
                            ?>
                                <?php if ($p === (int) $pagina_atual): ?>
                                    <span class="py-2 px-3 rounded-lg text-sm bg-yellow-500 text-black font-semibold"><?php echo $p; ?></span>
                                <?php else: ?>
                                <form method="post" action="relatorio_cliente_licencas_valores.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $p; ?>">
                                    <input type="hidden" name="cliente_id" value="<?php echo htmlspecialchars((string) $_rel_fs['cliente_id']); ?>">
                                    <input type="hidden" name="produto_id" value="<?php echo htmlspecialchars((string) $_rel_fs['produto_id']); ?>">
                                    <input type="hidden" name="status_licenca" value="<?php echo htmlspecialchars((string) $_rel_fs['status_licenca']); ?>">
                                    <input type="hidden" name="validade_de" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_de']); ?>">
                                    <input type="hidden" name="validade_ate" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_ate']); ?>">
                                    <input type="hidden" name="per_page" value="<?php echo (int) $per_page; ?>">
                                    <button type="submit" class="py-2 px-3 rounded-lg text-sm glass-light hover:bg-gray-700 text-gray-300"><?php echo $p; ?></button>
                                </form>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($pagina_atual < $total_paginas): ?>
                                <form method="post" action="relatorio_cliente_licencas_valores.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                    <input type="hidden" name="cliente_id" value="<?php echo htmlspecialchars((string) $_rel_fs['cliente_id']); ?>">
                                    <input type="hidden" name="produto_id" value="<?php echo htmlspecialchars((string) $_rel_fs['produto_id']); ?>">
                                    <input type="hidden" name="status_licenca" value="<?php echo htmlspecialchars((string) $_rel_fs['status_licenca']); ?>">
                                    <input type="hidden" name="validade_de" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_de']); ?>">
                                    <input type="hidden" name="validade_ate" value="<?php echo htmlspecialchars((string) $_rel_fs['validade_ate']); ?>">
                                    <input type="hidden" name="per_page" value="<?php echo (int) $per_page; ?>">
                                    <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-3 rounded-lg text-sm">Próximo <i class="fas fa-chevron-right ml-1"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
