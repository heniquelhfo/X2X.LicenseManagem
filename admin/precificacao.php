<?php
/**
 * Precificação: regras de preço por produto + tipo de licença + faixa; preços add-on por módulo.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$mensagem_feedback = '';
$tipo_feedback = '';
$regra_editar = null;
$modulo_preco_editar = null;
$modulo_produto_editar = null;
$edit_regra = false;
$edit_modulo_preco = false;
$edit_modulo_produto = false;

$moedas = ['BRL' => 'BRL (R$)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)'];
$periodicidades = ['anual' => 'Anual', 'mensal' => 'Mensal', 'unico' => 'Único', 'por_usuario' => 'Por usuário', 'por_instancia' => 'Por instância'];

try {
    $pdo->query("SELECT 1 FROM precificacao LIMIT 1");
    $pdo->query("SELECT 1 FROM modulo_precos LIMIT 1");
} catch (PDOException $e) {
    $mensagem_feedback = 'Tabelas de precificação não existem. Execute: db/run_migration_precificacao.php';
    $tipo_feedback = 'error';
}

$produtos = [];
$tipos_licenca = [];
$modulos = [];
if ($mensagem_feedback === '') {
    $produtos = $pdo->query("SELECT id, nome, versao FROM produtos WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    try {
        $tipos_licenca = $pdo->query("SELECT id, nome, slug FROM tipos_licenca WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { }
    try {
        $modulos = $pdo->query("SELECT id, codigo, nome FROM modulos WHERE ativo = 1 ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { }
}

if ($mensagem_feedback === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate()) {
        $mensagem_feedback = 'Token de segurança inválido. Recarregue a página.';
        $tipo_feedback = 'error';
    } else {
        $acao = $_POST['acao'];

        if ($acao === 'salvar_regra') {
            $produto_id = (int) ($_POST['produto_id'] ?? 0);
            $tipo_licenca_id = !empty($_POST['tipo_licenca_id']) ? (int) $_POST['tipo_licenca_id'] : null;
            $nome_faixa = trim($_POST['nome_faixa'] ?? '');
            $valor = str_replace(',', '.', $_POST['valor'] ?? '0');
            $valor = is_numeric($valor) ? (float) $valor : 0;
            $moeda = trim($_POST['moeda'] ?? 'BRL');
            $periodicidade = trim($_POST['periodicidade'] ?? 'anual');
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            $observacoes = trim($_POST['observacoes'] ?? '');
            $id = !empty($_POST['id_regra']) ? (int) $_POST['id_regra'] : null;

            if ($produto_id <= 0) {
                $mensagem_feedback = 'Selecione um produto.';
                $tipo_feedback = 'error';
            } else {
                try {
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE precificacao SET produto_id=?, tipo_licenca_id=?, nome_faixa=?, valor=?, moeda=?, periodicidade=?, ativo=?, observacoes=? WHERE id=?");
                        $stmt->execute([$produto_id, $tipo_licenca_id, $nome_faixa ?: null, $valor, $moeda, $periodicidade, $ativo, $observacoes ?: null, $id]);
                        $mensagem_feedback = 'Regra de preço atualizada.';
                        registrar_log_admin($pdo, 'Edição de Precificação', 'Precificacao', $id, []);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO precificacao (produto_id, tipo_licenca_id, nome_faixa, valor, moeda, periodicidade, ativo, observacoes) VALUES (?,?,?,?,?,?,?,?)");
                        $stmt->execute([$produto_id, $tipo_licenca_id, $nome_faixa ?: null, $valor, $moeda, $periodicidade, $ativo, $observacoes ?: null]);
                        $mensagem_feedback = 'Regra de preço cadastrada.';
                        registrar_log_admin($pdo, 'Cadastro de Precificação', 'Precificacao', $pdo->lastInsertId(), []);
                    }
                    $tipo_feedback = 'success';
                } catch (PDOException $e) {
                    $mensagem_feedback = 'Erro ao salvar: ' . $e->getMessage();
                    $tipo_feedback = 'error';
                }
            }
        } elseif ($acao === 'excluir_regra' && !empty($_POST['id_regra'])) {
            $id = (int) $_POST['id_regra'];
            try {
                $pdo->prepare("DELETE FROM precificacao WHERE id = ?")->execute([$id]);
                $mensagem_feedback = 'Regra de preço excluída.';
                $tipo_feedback = 'success';
                registrar_log_admin($pdo, 'Exclusão de Precificação', 'Precificacao', $id, []);
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        } elseif ($acao === 'salvar_modulo_preco') {
            $modulo_id = (int) ($_POST['modulo_id'] ?? 0);
            $valor = str_replace(',', '.', $_POST['valor_modulo'] ?? '0');
            $valor = is_numeric($valor) ? (float) $valor : 0;
            $moeda = trim($_POST['moeda_modulo'] ?? 'BRL');
            $periodicidade = trim($_POST['periodicidade_modulo'] ?? 'anual');
            $ativo = isset($_POST['ativo_modulo']) ? 1 : 0;
            $id = !empty($_POST['id_modulo_preco']) ? (int) $_POST['id_modulo_preco'] : null;

            if ($modulo_id <= 0) {
                $mensagem_feedback = 'Selecione um módulo.';
                $tipo_feedback = 'error';
            } else {
                try {
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE modulo_precos SET modulo_id=?, valor=?, moeda=?, periodicidade=?, ativo=? WHERE id=?");
                        $stmt->execute([$modulo_id, $valor, $moeda, $periodicidade, $ativo, $id]);
                        $mensagem_feedback = 'Preço do módulo atualizado.';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO modulo_precos (modulo_id, valor, moeda, periodicidade, ativo) VALUES (?,?,?,?,?)");
                        $stmt->execute([$modulo_id, $valor, $moeda, $periodicidade, $ativo]);
                        $mensagem_feedback = 'Preço do módulo cadastrado.';
                    }
                    $tipo_feedback = 'success';
                } catch (PDOException $e) {
                    if ($e->errorInfo[1] == 1062) $mensagem_feedback = 'Já existe preço para este módulo. Edite o existente.';
                    else $mensagem_feedback = 'Erro ao salvar: ' . $e->getMessage();
                    $tipo_feedback = 'error';
                }
            }
        } elseif ($acao === 'excluir_modulo_preco' && !empty($_POST['id_modulo_preco'])) {
            $id = (int) $_POST['id_modulo_preco'];
            try {
                $pdo->prepare("DELETE FROM modulo_precos WHERE id = ?")->execute([$id]);
                $mensagem_feedback = 'Preço do módulo excluído.';
                $tipo_feedback = 'success';
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        } elseif ($acao === 'salvar_modulo_produto') {
            $produto_id = (int) ($_POST['produto_id_mp'] ?? 0);
            $modulo_id = (int) ($_POST['modulo_id_mp'] ?? 0);
            $valor = str_replace(',', '.', $_POST['valor_mp'] ?? '0');
            $valor = is_numeric($valor) ? (float) $valor : 0;
            $moeda = trim($_POST['moeda_mp'] ?? 'BRL');
            $periodicidade = trim($_POST['periodicidade_mp'] ?? 'anual');
            $ativo = isset($_POST['ativo_mp']) ? 1 : 0;
            $id = !empty($_POST['id_modulo_produto']) ? (int) $_POST['id_modulo_produto'] : null;
            if ($produto_id <= 0 || $modulo_id <= 0) {
                $mensagem_feedback = 'Selecione produto e módulo.';
                $tipo_feedback = 'error';
            } else {
                try {
                    $pdo->query("SELECT 1 FROM precificacao_modulo_produto LIMIT 1");
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE precificacao_modulo_produto SET produto_id=?, modulo_id=?, valor=?, moeda=?, periodicidade=?, ativo=? WHERE id=?");
                        $stmt->execute([$produto_id, $modulo_id, $valor, $moeda, $periodicidade, $ativo, $id]);
                        $mensagem_feedback = 'Preço módulo por produto atualizado.';
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO precificacao_modulo_produto (produto_id, modulo_id, valor, moeda, periodicidade, ativo) VALUES (?,?,?,?,?,?)");
                        $stmt->execute([$produto_id, $modulo_id, $valor, $moeda, $periodicidade, $ativo]);
                        $mensagem_feedback = 'Preço módulo por produto cadastrado.';
                    }
                    $tipo_feedback = 'success';
                } catch (PDOException $e) {
                    if ($e->errorInfo[1] == 1062) $mensagem_feedback = 'Já existe preço para este módulo neste produto.';
                    else $mensagem_feedback = 'Erro ao salvar: ' . $e->getMessage();
                    $tipo_feedback = 'error';
                }
            }
        } elseif ($acao === 'excluir_modulo_produto' && !empty($_POST['id_modulo_produto'])) {
            $id = (int) $_POST['id_modulo_produto'];
            try {
                $pdo->prepare("DELETE FROM precificacao_modulo_produto WHERE id = ?")->execute([$id]);
                $mensagem_feedback = 'Preço módulo por produto excluído.';
                $tipo_feedback = 'success';
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        }
    }
}

if (isset($_GET['editar_regra']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM precificacao WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $regra_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($regra_editar) $edit_regra = true;
}
if (isset($_GET['editar_modulo_preco']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM modulo_precos WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $modulo_preco_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($modulo_preco_editar) $edit_modulo_preco = true;
}
if (isset($_GET['editar_modulo_produto']) && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM precificacao_modulo_produto WHERE id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $modulo_produto_editar = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($modulo_produto_editar) $edit_modulo_produto = true;
    } catch (PDOException $e) { }
}

$lista_precificacao = [];
$lista_modulo_precos = [];
$lista_modulo_produto = [];
if ($mensagem_feedback === '') {
    try {
        $lista_precificacao = $pdo->query("
            SELECT p.*, pr.nome as produto_nome, pr.versao as produto_versao, t.nome as tipo_nome
            FROM precificacao p
            JOIN produtos pr ON p.produto_id = pr.id
            LEFT JOIN tipos_licenca t ON p.tipo_licenca_id = t.id
            ORDER BY pr.nome, t.nome, p.nome_faixa
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $lista_precificacao = $pdo->query("SELECT p.*, pr.nome as produto_nome FROM precificacao p JOIN produtos pr ON p.produto_id = pr.id ORDER BY pr.nome")->fetchAll(PDO::FETCH_ASSOC);
    }
    try {
        $lista_modulo_precos = $pdo->query("SELECT mp.*, m.nome as modulo_nome, m.codigo as modulo_codigo FROM modulo_precos mp JOIN modulos m ON mp.modulo_id = m.id ORDER BY m.nome")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $lista_modulo_precos = [];
    }
    try {
        $lista_modulo_produto = $pdo->query("
            SELECT pmp.*, pr.nome as produto_nome, pr.versao as produto_versao, m.nome as modulo_nome
            FROM precificacao_modulo_produto pmp
            JOIN produtos pr ON pmp.produto_id = pr.id
            JOIN modulos m ON pmp.modulo_id = m.id
            ORDER BY pr.nome, m.nome
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $lista_modulo_produto = [];
    }
}

function fmt_valor($v, $moeda) {
    $v = (float) $v;
    if ($moeda === 'BRL') return 'R$ ' . number_format($v, 2, ',', '.');
    if ($moeda === 'USD') return '$ ' . number_format($v, 2, '.', ',');
    return $moeda . ' ' . number_format($v, 2, '.', ',');
}

$page_title = 'Precificação';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php echo $tipo_feedback === 'success' ? 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700' : 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; ?>"><?php echo htmlspecialchars($mensagem_feedback); ?></div>
            <?php endif; ?>

            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-white"><i class="fas fa-tag mr-2 text-yellow-500"></i> Precificação</h2>
                        <p class="text-gray-400 text-sm mt-1">Precificação por produto; preços de módulos por produto (licença Personalizada); referência comercial e faturamento.</p>
                    </div>
                    <button type="button" id="btnNovaRegra" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90"><i class="fas fa-plus mr-2"></i> Nova regra (produto + tipo)</button>
                </div>

                <h3 class="text-lg font-semibold text-gray-300 mb-3">Precificação por produto cadastrado</h3>
                <p class="text-gray-400 text-sm mb-3">Regras de preço por produto e tipo de licença (e faixa opcional).</p>
                <div class="glass-light rounded-lg overflow-hidden mb-8">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                <th class="py-3 px-4">Produto</th>
                                <th class="py-3 px-4">Tipo</th>
                                <th class="py-3 px-4">Faixa</th>
                                <th class="py-3 px-4">Valor</th>
                                <th class="py-3 px-4">Periodicidade</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php if (empty($lista_precificacao)): ?>
                                <tr><td colspan="7" class="py-6 text-center text-gray-400">Nenhuma regra cadastrada. Clique em "Nova regra (produto + tipo)".</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista_precificacao as $r): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['produto_nome'] . ($r['produto_versao'] ? ' v' . $r['produto_versao'] : '')); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['tipo_nome'] ?? '—'); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['nome_faixa'] ?? '—'); ?></td>
                                    <td class="py-3 px-4 font-semibold"><?php echo fmt_valor($r['valor'], $r['moeda']); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($periodicidades[$r['periodicidade']] ?? $r['periodicidade']); ?></td>
                                    <td class="py-3 px-4 text-center"><?php echo $r['ativo'] ? '<span class="text-green-400">Ativo</span>' : '<span class="text-gray-500">Inativo</span>'; ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="precificacao.php?editar_regra=1&id=<?php echo $r['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn-excluir-regra text-red-400 hover:text-red-300" data-id="<?php echo $r['id']; ?>"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3 class="text-lg font-semibold text-gray-300 mb-3">Preços add-on por módulo</h3>
                <div class="flex justify-between items-center mb-3">
                    <p class="text-gray-400 text-sm">Valor adicional quando o módulo é habilitado na licença.</p>
                    <button type="button" id="btnNovoModuloPreco" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> Novo preço módulo</button>
                </div>
                <div class="glass-light rounded-lg overflow-hidden">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                <th class="py-3 px-4">Módulo</th>
                                <th class="py-3 px-4">Valor add-on</th>
                                <th class="py-3 px-4">Periodicidade</th>
                                <th class="py-3 px-4 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php if (empty($lista_modulo_precos)): ?>
                                <tr><td colspan="4" class="py-6 text-center text-gray-400">Nenhum preço de módulo. Clique em "Novo preço módulo".</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista_modulo_precos as $mp): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($mp['modulo_nome']); ?></td>
                                    <td class="py-3 px-4 font-semibold"><?php echo fmt_valor($mp['valor'], $mp['moeda']); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($periodicidades[$mp['periodicidade']] ?? $mp['periodicidade']); ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="precificacao.php?editar_modulo_preco=1&id=<?php echo $mp['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn-excluir-modulo-preco text-red-400 hover:text-red-300" data-id="<?php echo $mp['id']; ?>"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <h3 class="text-lg font-semibold text-gray-300 mt-8 mb-3">Precificação de módulos por produto (licença Personalizada)</h3>
                <p class="text-gray-400 text-sm mb-3">Valor do módulo por produto cadastrado — utilizado no cálculo de licenças do tipo Personalizada.</p>
                <div class="flex justify-between items-center mb-3">
                    <span class="text-gray-400 text-sm">Execute <code class="bg-gray-700 px-1 rounded">db/run_migration_licenciamento_comercial.php</code> se a tabela não existir.</span>
                    <button type="button" id="btnNovoModuloProduto" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1.5 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> Novo preço módulo por produto</button>
                </div>
                <div class="glass-light rounded-lg overflow-hidden mb-4">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                <th class="py-3 px-4">Produto</th>
                                <th class="py-3 px-4">Módulo</th>
                                <th class="py-3 px-4">Valor</th>
                                <th class="py-3 px-4">Periodicidade</th>
                                <th class="py-3 px-4 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php if (empty($lista_modulo_produto)): ?>
                                <tr><td colspan="5" class="py-6 text-center text-gray-400">Nenhum preço de módulo por produto. Clique em "Novo preço módulo por produto".</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista_modulo_produto as $mp): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($mp['produto_nome'] . ($mp['produto_versao'] ? ' v' . $mp['produto_versao'] : '')); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($mp['modulo_nome']); ?></td>
                                    <td class="py-3 px-4 font-semibold"><?php echo fmt_valor($mp['valor'], $mp['moeda']); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($periodicidades[$mp['periodicidade']] ?? $mp['periodicidade']); ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="precificacao.php?editar_modulo_produto=1&id=<?php echo $mp['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn-excluir-modulo-produto text-red-400 hover:text-red-300" data-id="<?php echo $mp['id']; ?>"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal Regra -->
<div id="modalRegraOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalRegra" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-lg rounded-lg shadow-xl">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 id="modalRegraTitulo" class="text-xl font-bold text-white">Nova regra de preço</h3>
            <button type="button" id="modalRegraFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form id="formRegra" action="precificacao.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="salvar_regra">
            <input type="hidden" name="id_regra" id="formIdRegra" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2">Produto <span class="text-red-400">*</span></label>
                    <select name="produto_id" required class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <option value="">Selecione</option>
                        <?php foreach ($produtos as $pr): ?>
                            <option value="<?php echo $pr['id']; ?>"><?php echo htmlspecialchars($pr['nome'] . ($pr['versao'] ? ' v' . $pr['versao'] : '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Tipo de licença</label>
                    <select name="tipo_licenca_id" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <option value="">— Genérico —</option>
                        <?php foreach ($tipos_licenca as $t): ?>
                            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Faixa (ex.: 1-10 usuários)</label>
                    <input type="text" name="nome_faixa" class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="Opcional">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Valor <span class="text-red-400">*</span></label>
                        <input type="text" name="valor" id="formValor" required placeholder="0,00" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Moeda</label>
                        <select name="moeda" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                            <?php foreach ($moedas as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Periodicidade</label>
                    <select name="periodicidade" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <?php foreach ($periodicidades as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Observações</label>
                    <textarea name="observacoes" rows="2" class="input-field glass-light w-full px-4 py-2 rounded-lg"></textarea>
                </div>
                <div>
                    <label class="flex items-center text-gray-300"><input type="checkbox" name="ativo" value="1" checked class="form-checkbox h-5 w-5 text-accent-yellow rounded"> <span class="ml-2">Ativo</span></label>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                <button type="button" id="modalRegraCancelar" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-4 rounded-lg">Cancelar</button>
                <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black py-2 px-4 rounded-lg"><i class="fas fa-save mr-2"></i>Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modulo Preco -->
<div id="modalModuloPrecoOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalModuloPreco" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-md rounded-lg shadow-xl">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 class="text-xl font-bold text-white">Preço add-on do módulo</h3>
            <button type="button" id="modalModuloPrecoFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form action="precificacao.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="salvar_modulo_preco">
            <input type="hidden" name="id_modulo_preco" id="formIdModuloPreco" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2">Módulo <span class="text-red-400">*</span></label>
                    <select name="modulo_id" id="formModuloId" required class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <option value="">Selecione</option>
                        <?php foreach ($modulos as $m): ?><option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['nome']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Valor add-on</label>
                        <input type="text" name="valor_modulo" id="formValorModulo" placeholder="0,00" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Moeda</label>
                        <select name="moeda_modulo" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($moedas as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Periodicidade</label>
                    <select name="periodicidade_modulo" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($periodicidades as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                </div>
                <div><label class="flex items-center text-gray-300"><input type="checkbox" name="ativo_modulo" value="1" checked class="form-checkbox h-5 w-5 text-accent-yellow rounded"> <span class="ml-2">Ativo</span></label></div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                <button type="button" id="modalModuloPrecoCancelar" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-4 rounded-lg">Cancelar</button>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg">Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modais exclusão -->
<div id="modalExcluirRegra" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-primary-light glass rounded-lg p-6 max-w-sm w-full">
        <p class="text-gray-300 mb-4">Excluir esta regra de preço?</p>
        <form id="formExcluirRegra" method="POST" class="flex justify-end space-x-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="excluir_regra"><input type="hidden" name="id_regra" id="excluirIdRegra"><button type="button" id="cancelExcluirRegra" class="glass-light py-2 px-4 rounded-lg text-gray-300">Cancelar</button><button type="submit" class="bg-red-600 py-2 px-4 rounded-lg text-white">Excluir</button></form>
    </div>
</div>
<div id="modalExcluirModuloPreco" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-primary-light glass rounded-lg p-6 max-w-sm w-full">
        <p class="text-gray-300 mb-4">Excluir este preço de módulo?</p>
        <form id="formExcluirModuloPreco" method="POST" class="flex justify-end space-x-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="excluir_modulo_preco"><input type="hidden" name="id_modulo_preco" id="excluirIdModuloPreco"><button type="button" id="cancelExcluirModuloPreco" class="glass-light py-2 px-4 rounded-lg text-gray-300">Cancelar</button><button type="submit" class="bg-red-600 py-2 px-4 rounded-lg text-white">Excluir</button></form>
    </div>
</div>

<!-- Modal Módulo por Produto -->
<div id="modalModuloProdutoOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalModuloProduto" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-md rounded-lg shadow-xl">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 class="text-xl font-bold text-white">Preço do módulo por produto</h3>
            <button type="button" id="modalModuloProdutoFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form action="precificacao.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="salvar_modulo_produto">
            <input type="hidden" name="id_modulo_produto" id="formIdModuloProduto" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2">Produto <span class="text-red-400">*</span></label>
                    <select name="produto_id_mp" id="formProdutoIdMp" required class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <option value="">Selecione</option>
                        <?php foreach ($produtos as $pr): ?><option value="<?php echo $pr['id']; ?>"><?php echo htmlspecialchars($pr['nome'] . ($pr['versao'] ? ' v' . $pr['versao'] : '')); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Módulo <span class="text-red-400">*</span></label>
                    <select name="modulo_id_mp" id="formModuloIdMp" required class="input-field glass-light w-full px-4 py-2 rounded-lg">
                        <option value="">Selecione</option>
                        <?php foreach ($modulos as $m): ?><option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['nome']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Valor</label>
                        <input type="text" name="valor_mp" id="formValorMp" placeholder="0,00" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Moeda</label>
                        <select name="moeda_mp" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($moedas as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Periodicidade</label>
                    <select name="periodicidade_mp" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($periodicidades as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                </div>
                <div><label class="flex items-center text-gray-300"><input type="checkbox" name="ativo_mp" value="1" checked class="form-checkbox h-5 w-5 text-accent-yellow rounded"> <span class="ml-2">Ativo</span></label></div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                <button type="button" id="modalModuloProdutoCancelar" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-4 rounded-lg">Cancelar</button>
                <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white py-2 px-4 rounded-lg">Salvar</button>
            </div>
        </form>
    </div>
</div>
<div id="modalExcluirModuloProduto" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-primary-light glass rounded-lg p-6 max-w-sm w-full">
        <p class="text-gray-300 mb-4">Excluir este preço de módulo por produto?</p>
        <form id="formExcluirModuloProduto" method="POST" class="flex justify-end space-x-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="excluir_modulo_produto"><input type="hidden" name="id_modulo_produto" id="excluirIdModuloProduto"><button type="button" id="cancelExcluirModuloProduto" class="glass-light py-2 px-4 rounded-lg text-gray-300">Cancelar</button><button type="submit" class="bg-red-600 py-2 px-4 rounded-lg text-white">Excluir</button></form>
    </div>
</div>

<script>
(function(){
    var modalRegra = document.getElementById('modalRegra');
    var overlayRegra = document.getElementById('modalRegraOverlay');
    function openRegra(editar, data) {
        if (editar && data) {
            document.getElementById('modalRegraTitulo').textContent = 'Editar regra de preço';
            document.getElementById('formIdRegra').value = data.id;
            document.querySelector('[name="produto_id"]').value = data.produto_id || '';
            document.querySelector('[name="tipo_licenca_id"]').value = data.tipo_licenca_id || '';
            document.querySelector('[name="nome_faixa"]').value = data.nome_faixa || '';
            document.getElementById('formValor').value = data.valor != null ? String(data.valor).replace('.', ',') : '';
            document.querySelector('[name="moeda"]').value = data.moeda || 'BRL';
            document.querySelector('[name="periodicidade"]').value = data.periodicidade || 'anual';
            document.querySelector('[name="observacoes"]').value = data.observacoes || '';
            document.querySelector('[name="ativo"]').checked = !!data.ativo;
        } else {
            document.getElementById('modalRegraTitulo').textContent = 'Nova regra de preço';
            document.getElementById('formIdRegra').value = '';
            document.getElementById('formRegra').reset();
            document.querySelector('[name="ativo"]').checked = true;
        }
        modalRegra.classList.remove('hidden'); overlayRegra.classList.remove('hidden');
    }
    function closeRegra() { modalRegra.classList.add('hidden'); overlayRegra.classList.add('hidden'); }
    document.getElementById('btnNovaRegra').onclick = function() { openRegra(false); };
    document.getElementById('modalRegraFechar').onclick = closeRegra;
    document.getElementById('modalRegraCancelar').onclick = closeRegra;
    overlayRegra.onclick = closeRegra;

    var modalMP = document.getElementById('modalModuloPreco');
    var overlayMP = document.getElementById('modalModuloPrecoOverlay');
    function openModuloPreco(editar, data) {
        if (editar && data) {
            document.getElementById('formIdModuloPreco').value = data.id;
            document.getElementById('formModuloId').value = data.modulo_id || '';
            document.getElementById('formValorModulo').value = data.valor != null ? String(data.valor).replace('.', ',') : '';
            document.querySelector('[name="moeda_modulo"]').value = data.moeda || 'BRL';
            document.querySelector('[name="periodicidade_modulo"]').value = data.periodicidade || 'anual';
            document.querySelector('[name="ativo_modulo"]').checked = !!data.ativo;
        } else {
            document.getElementById('formIdModuloPreco').value = '';
            document.getElementById('formModuloId').value = '';
            document.getElementById('formValorModulo').value = '';
            document.querySelector('[name="moeda_modulo"]').value = 'BRL';
            document.querySelector('[name="periodicidade_modulo"]').value = 'anual';
            document.querySelector('[name="ativo_modulo"]').checked = true;
        }
        modalMP.classList.remove('hidden'); overlayMP.classList.remove('hidden');
    }
    function closeModuloPreco() { modalMP.classList.add('hidden'); overlayMP.classList.add('hidden'); }
    document.getElementById('btnNovoModuloPreco').onclick = function() { openModuloPreco(false); };
    document.getElementById('modalModuloPrecoFechar').onclick = closeModuloPreco;
    document.getElementById('modalModuloPrecoCancelar').onclick = closeModuloPreco;
    overlayMP.onclick = closeModuloPreco;

    document.querySelectorAll('.btn-excluir-regra').forEach(function(b){ b.onclick = function(){ document.getElementById('excluirIdRegra').value = this.getAttribute('data-id'); document.getElementById('modalExcluirRegra').classList.remove('hidden'); }; });
    document.getElementById('cancelExcluirRegra').onclick = function(){ document.getElementById('modalExcluirRegra').classList.add('hidden'); };
    document.querySelectorAll('.btn-excluir-modulo-preco').forEach(function(b){ b.onclick = function(){ document.getElementById('excluirIdModuloPreco').value = this.getAttribute('data-id'); document.getElementById('modalExcluirModuloPreco').classList.remove('hidden'); }; });
    document.getElementById('cancelExcluirModuloPreco').onclick = function(){ document.getElementById('modalExcluirModuloPreco').classList.add('hidden'); };

    var modalMProd = document.getElementById('modalModuloProduto');
    var overlayMProd = document.getElementById('modalModuloProdutoOverlay');
    function openModuloProduto(editar, data) {
        if (editar && data) {
            document.getElementById('formIdModuloProduto').value = data.id;
            document.getElementById('formProdutoIdMp').value = data.produto_id || '';
            document.getElementById('formModuloIdMp').value = data.modulo_id || '';
            document.getElementById('formValorMp').value = data.valor != null ? String(data.valor).replace('.', ',') : '';
            document.querySelector('[name="moeda_mp"]').value = data.moeda || 'BRL';
            document.querySelector('[name="periodicidade_mp"]').value = data.periodicidade || 'anual';
            document.querySelector('[name="ativo_mp"]').checked = !!data.ativo;
        } else {
            document.getElementById('formIdModuloProduto').value = '';
            document.getElementById('formProdutoIdMp').value = '';
            document.getElementById('formModuloIdMp').value = '';
            document.getElementById('formValorMp').value = '';
            document.querySelector('[name="moeda_mp"]').value = 'BRL';
            document.querySelector('[name="periodicidade_mp"]').value = 'anual';
            document.querySelector('[name="ativo_mp"]').checked = true;
        }
        modalMProd.classList.remove('hidden'); overlayMProd.classList.remove('hidden');
    }
    function closeModuloProduto() { modalMProd.classList.add('hidden'); overlayMProd.classList.add('hidden'); }
    document.getElementById('btnNovoModuloProduto').onclick = function() { openModuloProduto(false); };
    document.getElementById('modalModuloProdutoFechar').onclick = closeModuloProduto;
    document.getElementById('modalModuloProdutoCancelar').onclick = closeModuloProduto;
    overlayMProd.onclick = closeModuloProduto;
    document.querySelectorAll('.btn-excluir-modulo-produto').forEach(function(b){ b.onclick = function(){ document.getElementById('excluirIdModuloProduto').value = this.getAttribute('data-id'); document.getElementById('modalExcluirModuloProduto').classList.remove('hidden'); }; });
    document.getElementById('cancelExcluirModuloProduto').onclick = function(){ document.getElementById('modalExcluirModuloProduto').classList.add('hidden'); };

    <?php if ($edit_regra && $regra_editar): ?>openRegra(true, <?php echo json_encode($regra_editar); ?>);<?php endif; ?>
    <?php if ($edit_modulo_preco && $modulo_preco_editar): ?>openModuloPreco(true, <?php echo json_encode($modulo_preco_editar); ?>);<?php endif; ?>
    <?php if ($edit_modulo_produto && $modulo_produto_editar): ?>openModuloProduto(true, <?php echo json_encode($modulo_produto_editar); ?>);<?php endif; ?>
})();
</script>
