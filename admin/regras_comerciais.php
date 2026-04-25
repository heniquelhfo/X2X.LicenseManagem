<?php
/**
 * Regras comerciais: manutenção evolutiva e suporte.
 * Percentual calculado com base em produto(s)/licença(s), conforme acordo comercial.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$mensagem_feedback = '';
$tipo_feedback = '';
$item_editar = null;
$edit_mode = false;

try {
    $pdo->query("SELECT 1 FROM regras_comerciais LIMIT 1");
} catch (PDOException $e) {
    $mensagem_feedback = 'Tabela de regras comerciais não existe. Execute: db/run_migration_licenciamento_comercial.php';
    $tipo_feedback = 'error';
}

$tipos = ['manutencao_evolutiva' => 'Manutenção evolutiva', 'suporte' => 'Suporte'];
$aplicavel = ['produto' => 'Por produto', 'licenca' => 'Por licença', 'geral' => 'Geral'];

if ($mensagem_feedback === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate()) {
        $mensagem_feedback = 'Token de segurança inválido. Recarregue a página.';
        $tipo_feedback = 'error';
    } else {
        $acao = $_POST['acao'];
        if ($acao === 'salvar') {
            $nome = trim($_POST['nome'] ?? '');
            $tipo = $_POST['tipo'] ?? 'manutencao_evolutiva';
            $percentual = str_replace(',', '.', $_POST['percentual'] ?? '0');
            $percentual = is_numeric($percentual) ? (float) $percentual : 0;
            $aplicavel_a = $_POST['aplicavel_a'] ?? 'licenca';
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            $observacoes = trim($_POST['observacoes'] ?? '');
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;

            if ($nome === '') {
                $mensagem_feedback = 'Nome é obrigatório.';
                $tipo_feedback = 'error';
            } else {
                try {
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE regras_comerciais SET nome=?, tipo=?, percentual=?, aplicavel_a=?, ativo=?, observacoes=? WHERE id=?");
                        $stmt->execute([$nome, $tipo, $percentual, $aplicavel_a, $ativo, $observacoes ?: null, $id]);
                        $mensagem_feedback = 'Regra comercial atualizada.';
                        registrar_log_admin($pdo, 'Edição Regra Comercial', 'RegrasComerciais', $id, []);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO regras_comerciais (nome, tipo, percentual, aplicavel_a, ativo, observacoes) VALUES (?,?,?,?,?,?)");
                        $stmt->execute([$nome, $tipo, $percentual, $aplicavel_a, $ativo, $observacoes ?: null]);
                        $mensagem_feedback = 'Regra comercial cadastrada.';
                        registrar_log_admin($pdo, 'Cadastro Regra Comercial', 'RegrasComerciais', $pdo->lastInsertId(), []);
                    }
                    $tipo_feedback = 'success';
                } catch (PDOException $e) {
                    $mensagem_feedback = 'Erro ao salvar: ' . $e->getMessage();
                    $tipo_feedback = 'error';
                }
            }
        } elseif ($acao === 'excluir' && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            try {
                $pdo->prepare("DELETE FROM regras_comerciais WHERE id = ?")->execute([$id]);
                $mensagem_feedback = 'Regra comercial excluída.';
                $tipo_feedback = 'success';
                registrar_log_admin($pdo, 'Exclusão Regra Comercial', 'RegrasComerciais', $id, []);
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        }
    }
}

if (isset($_GET['editar']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM regras_comerciais WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $item_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($item_editar) $edit_mode = true;
}

$lista = [];
if ($mensagem_feedback === '' || $tipo_feedback === 'success') {
    try {
        $lista = $pdo->query("SELECT * FROM regras_comerciais ORDER BY tipo, nome")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $lista = [];
    }
}

$page_title = 'Manutenção e suporte';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">
            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php echo $tipo_feedback === 'success' ? 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700' : 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; ?>"><?php echo htmlspecialchars($mensagem_feedback); ?></div>
            <?php endif; ?>

            <div class="glass p-6 rounded-lg">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-white"><i class="fas fa-handshake mr-2 text-yellow-500"></i> Manutenção evolutiva e suporte</h2>
                        <p class="text-gray-400 text-sm mt-1">Percentual sobre produto(s)/licença(s) conforme acordo comercial. Utilizado no relatório de valor por cliente.</p>
                    </div>
                    <button type="button" id="btnNovo" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90"><i class="fas fa-plus mr-2"></i> Nova regra</button>
                </div>

                <div class="glass-light rounded-lg overflow-hidden">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                <th class="py-3 px-4">Nome</th>
                                <th class="py-3 px-4">Tipo</th>
                                <th class="py-3 px-4">Percentual</th>
                                <th class="py-3 px-4">Aplicável a</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php if (empty($lista)): ?>
                                <tr><td colspan="6" class="py-6 text-center text-gray-400">Nenhuma regra cadastrada.</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista as $r): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['nome']); ?></td>
                                    <td class="py-3 px-4"><?php echo $tipos[$r['tipo']] ?? $r['tipo']; ?></td>
                                    <td class="py-3 px-4 font-semibold"><?php echo number_format((float)$r['percentual'], 2, ',', '.'); ?>%</td>
                                    <td class="py-3 px-4"><?php echo $aplicavel[$r['aplicavel_a']] ?? $r['aplicavel_a']; ?></td>
                                    <td class="py-3 px-4 text-center"><?php echo $r['ativo'] ? '<span class="text-green-400">Ativo</span>' : '<span class="text-gray-500">Inativo</span>'; ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="regras_comerciais.php?editar=1&id=<?php echo $r['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn-excluir text-red-400 hover:text-red-300" data-id="<?php echo $r['id']; ?>"><i class="fas fa-trash-alt"></i></button>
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

<!-- Modal -->
<div id="modalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalForm" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-lg rounded-lg shadow-xl">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 id="modalTitulo" class="text-xl font-bold text-white">Nova regra comercial</h3>
            <button type="button" id="modalFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form id="formItem" action="regras_comerciais.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="id" id="formId" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2">Nome <span class="text-red-400">*</span></label>
                    <input type="text" name="nome" id="formNome" required class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="Ex.: Manutenção evolutiva 12 meses">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Tipo</label>
                        <select name="tipo" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($tipos as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Percentual (%)</label>
                        <input type="text" name="percentual" id="formPercentual" class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="0,00">
                    </div>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Aplicável a</label>
                    <select name="aplicavel_a" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($aplicavel as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Observações</label>
                    <textarea name="observacoes" id="formObs" rows="2" class="input-field glass-light w-full px-4 py-2 rounded-lg"></textarea>
                </div>
                <div>
                    <label class="flex items-center text-gray-300"><input type="checkbox" name="ativo" value="1" id="formAtivo" checked class="form-checkbox h-5 w-5 text-accent-yellow rounded"> <span class="ml-2">Ativo</span></label>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                <button type="button" id="modalCancelar" class="glass-light hover:bg-gray-700 text-gray-300 py-2 px-4 rounded-lg">Cancelar</button>
                <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black py-2 px-4 rounded-lg">Salvar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalExcluir" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-primary-light glass rounded-lg p-6 max-w-sm w-full">
        <p class="text-gray-300 mb-4">Excluir esta regra comercial?</p>
        <form id="formExcluir" method="POST" class="flex justify-end space-x-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="excluirId"><button type="button" id="cancelExcluir" class="glass-light py-2 px-4 rounded-lg text-gray-300">Cancelar</button><button type="submit" class="bg-red-600 py-2 px-4 rounded-lg text-white">Excluir</button></form>
    </div>
</div>

<script>
(function(){
    var modal = document.getElementById('modalForm');
    var overlay = document.getElementById('modalOverlay');
    function openModal(editar, data) {
        if (editar && data) {
            document.getElementById('modalTitulo').textContent = 'Editar regra comercial';
            document.getElementById('formId').value = data.id;
            document.getElementById('formNome').value = data.nome || '';
            document.querySelector('[name="tipo"]').value = data.tipo || 'manutencao_evolutiva';
            document.getElementById('formPercentual').value = data.percentual != null ? String(data.percentual).replace('.', ',') : '';
            document.querySelector('[name="aplicavel_a"]').value = data.aplicavel_a || 'licenca';
            document.getElementById('formObs').value = data.observacoes || '';
            document.getElementById('formAtivo').checked = !!data.ativo;
        } else {
            document.getElementById('modalTitulo').textContent = 'Nova regra comercial';
            document.getElementById('formId').value = '';
            document.getElementById('formItem').reset();
            document.getElementById('formAtivo').checked = true;
        }
        modal.classList.remove('hidden'); overlay.classList.remove('hidden');
    }
    function closeModal() { modal.classList.add('hidden'); overlay.classList.add('hidden'); }
    document.getElementById('btnNovo').onclick = function() { openModal(false); };
    document.getElementById('modalFechar').onclick = closeModal;
    document.getElementById('modalCancelar').onclick = closeModal;
    overlay.onclick = closeModal;
    document.querySelectorAll('.btn-excluir').forEach(function(b){ b.onclick = function(){ document.getElementById('excluirId').value = this.getAttribute('data-id'); document.getElementById('modalExcluir').classList.remove('hidden'); }; });
    document.getElementById('cancelExcluir').onclick = function(){ document.getElementById('modalExcluir').classList.add('hidden'); };
    <?php if ($edit_mode && $item_editar): ?>openModal(true, <?php echo json_encode($item_editar); ?>);<?php endif; ?>
})();
</script>
