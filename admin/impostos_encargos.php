<?php
/**
 * Impostos e encargos aplicáveis ao licenciamento.
 * CRUD de itens percentuais ou fixos (ex.: ISS, PIS, COFINS, taxas).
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
    $pdo->query("SELECT 1 FROM impostos_encargos LIMIT 1");
} catch (PDOException $e) {
    $mensagem_feedback = 'Tabela de impostos/encargos não existe. Execute: db/run_migration_licenciamento_comercial.php';
    $tipo_feedback = 'error';
}

$tipos = ['percentual' => 'Percentual (%)', 'fixo' => 'Valor fixo'];
$aplicavel = ['geral' => 'Geral', 'produto' => 'Por produto', 'licenca' => 'Por licença', 'modulo' => 'Por módulo'];
$moedas = ['BRL' => 'BRL (R$)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)'];

if ($mensagem_feedback === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate()) {
        $mensagem_feedback = 'Token de segurança inválido. Recarregue a página.';
        $tipo_feedback = 'error';
    } else {
        $acao = $_POST['acao'];
        if ($acao === 'salvar') {
            $nome = trim($_POST['nome'] ?? '');
            $sigla = trim($_POST['sigla'] ?? '');
            $tipo = $_POST['tipo'] ?? 'percentual';
            $valor = str_replace(',', '.', $_POST['valor'] ?? '0');
            $valor = is_numeric($valor) ? (float) $valor : 0;
            $moeda = $tipo === 'fixo' ? trim($_POST['moeda'] ?? 'BRL') : null;
            $aplicavel_a = $_POST['aplicavel_a'] ?? 'geral';
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            $ordem = (int) ($_POST['ordem_exibicao'] ?? 0);
            $observacoes = trim($_POST['observacoes'] ?? '');
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;

            if ($nome === '') {
                $mensagem_feedback = 'Nome é obrigatório.';
                $tipo_feedback = 'error';
            } else {
                try {
                    if ($id) {
                        $stmt = $pdo->prepare("UPDATE impostos_encargos SET nome=?, sigla=?, tipo=?, valor=?, moeda=?, aplicavel_a=?, ativo=?, ordem_exibicao=?, observacoes=? WHERE id=?");
                        $stmt->execute([$nome, $sigla ?: null, $tipo, $valor, $moeda, $aplicavel_a, $ativo, $ordem, $observacoes ?: null, $id]);
                        $mensagem_feedback = 'Imposto/encargo atualizado.';
                        registrar_log_admin($pdo, 'Edição Imposto/Encargo', 'ImpostosEncargos', $id, []);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO impostos_encargos (nome, sigla, tipo, valor, moeda, aplicavel_a, ativo, ordem_exibicao, observacoes) VALUES (?,?,?,?,?,?,?,?,?)");
                        $stmt->execute([$nome, $sigla ?: null, $tipo, $valor, $moeda, $aplicavel_a, $ativo, $ordem, $observacoes ?: null]);
                        $mensagem_feedback = 'Imposto/encargo cadastrado.';
                        registrar_log_admin($pdo, 'Cadastro Imposto/Encargo', 'ImpostosEncargos', $pdo->lastInsertId(), []);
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
                $pdo->prepare("DELETE FROM impostos_encargos WHERE id = ?")->execute([$id]);
                $mensagem_feedback = 'Imposto/encargo excluído.';
                $tipo_feedback = 'success';
                registrar_log_admin($pdo, 'Exclusão Imposto/Encargo', 'ImpostosEncargos', $id, []);
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        }
    }
}

if (isset($_GET['editar']) && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM impostos_encargos WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $item_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($item_editar) $edit_mode = true;
}

$lista = [];
if ($mensagem_feedback === '' || $tipo_feedback === 'success') {
    try {
        $lista = $pdo->query("SELECT * FROM impostos_encargos ORDER BY ordem_exibicao ASC, nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $lista = [];
    }
}

function fmt_imposto_valor($row) {
    if ($row['tipo'] === 'percentual') return number_format((float)$row['valor'], 2, ',', '.') . '%';
    $m = $row['moeda'] ?? 'BRL';
    $v = (float) $row['valor'];
    if ($m === 'BRL') return 'R$ ' . number_format($v, 2, ',', '.');
    return $m . ' ' . number_format($v, 2, '.', ',');
}

$page_title = 'Impostos e encargos';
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
                        <h2 class="text-xl font-bold text-white"><i class="fas fa-percentage mr-2 text-yellow-500"></i> Impostos e encargos</h2>
                        <p class="text-gray-400 text-sm mt-1">Cadastro de impostos e encargos aplicáveis (percentual ou valor fixo). Utilizados no cálculo de valores e no relatório por cliente.</p>
                    </div>
                    <button type="button" id="btnNovo" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90"><i class="fas fa-plus mr-2"></i> Novo</button>
                </div>

                <div class="glass-light rounded-lg overflow-hidden">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700 text-gray-300 text-left text-xs font-medium uppercase">
                                <th class="py-3 px-4">Ordem</th>
                                <th class="py-3 px-4">Nome</th>
                                <th class="py-3 px-4">Sigla</th>
                                <th class="py-3 px-4">Tipo</th>
                                <th class="py-3 px-4">Valor</th>
                                <th class="py-3 px-4">Aplicável a</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-300">
                            <?php if (empty($lista)): ?>
                                <tr><td colspan="8" class="py-6 text-center text-gray-400">Nenhum imposto/encargo cadastrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($lista as $r): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                    <td class="py-3 px-4"><?php echo (int)$r['ordem_exibicao']; ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['nome']); ?></td>
                                    <td class="py-3 px-4"><?php echo htmlspecialchars($r['sigla'] ?? '—'); ?></td>
                                    <td class="py-3 px-4"><?php echo $tipos[$r['tipo']] ?? $r['tipo']; ?></td>
                                    <td class="py-3 px-4 font-semibold"><?php echo fmt_imposto_valor($r); ?></td>
                                    <td class="py-3 px-4"><?php echo $aplicavel[$r['aplicavel_a']] ?? $r['aplicavel_a']; ?></td>
                                    <td class="py-3 px-4 text-center"><?php echo $r['ativo'] ? '<span class="text-green-400">Ativo</span>' : '<span class="text-gray-500">Inativo</span>'; ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <a href="impostos_encargos.php?editar=1&id=<?php echo $r['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-2"><i class="fas fa-edit"></i></a>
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
            <h3 id="modalTitulo" class="text-xl font-bold text-white">Novo imposto/encargo</h3>
            <button type="button" id="modalFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form id="formItem" action="impostos_encargos.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="id" id="formId" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2">Nome <span class="text-red-400">*</span></label>
                    <input type="text" name="nome" id="formNome" required class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="Ex.: ISS">
                </div>
                <div>
                    <label class="block text-gray-400 mb-2">Sigla</label>
                    <input type="text" name="sigla" id="formSigla" class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="Ex.: ISS, PIS">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Tipo</label>
                        <select name="tipo" id="formTipo" class="input-field glass-light w-full px-4 py-2 rounded-lg">
                            <?php foreach ($tipos as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Valor</label>
                        <input type="text" name="valor" id="formValor" class="input-field glass-light w-full px-4 py-2 rounded-lg" placeholder="0,00 ou 10">
                    </div>
                </div>
                <div id="campoMoeda" class="hidden">
                    <label class="block text-gray-400 mb-2">Moeda (valor fixo)</label>
                    <select name="moeda" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($moedas as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-400 mb-2">Aplicável a</label>
                        <select name="aplicavel_a" class="input-field glass-light w-full px-4 py-2 rounded-lg"><?php foreach ($aplicavel as $k => $v): ?><option value="<?php echo $k; ?>"><?php echo $v; ?></option><?php endforeach; ?></select>
                    </div>
                    <div>
                        <label class="block text-gray-400 mb-2">Ordem exibição</label>
                        <input type="number" name="ordem_exibicao" id="formOrdem" min="0" class="input-field glass-light w-full px-4 py-2 rounded-lg" value="0">
                    </div>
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
        <p class="text-gray-300 mb-4">Excluir este imposto/encargo?</p>
        <form id="formExcluir" method="POST" class="flex justify-end space-x-2"><?php echo csrf_field(); ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" id="excluirId"><button type="button" id="cancelExcluir" class="glass-light py-2 px-4 rounded-lg text-gray-300">Cancelar</button><button type="submit" class="bg-red-600 py-2 px-4 rounded-lg text-white">Excluir</button></form>
    </div>
</div>

<script>
(function(){
    var modal = document.getElementById('modalForm');
    var overlay = document.getElementById('modalOverlay');
    var tipoEl = document.getElementById('formTipo');
    var campoMoeda = document.getElementById('campoMoeda');
    tipoEl.addEventListener('change', function(){ campoMoeda.classList.toggle('hidden', this.value !== 'fixo'); });
    function openModal(editar, data) {
        if (editar && data) {
            document.getElementById('modalTitulo').textContent = 'Editar imposto/encargo';
            document.getElementById('formId').value = data.id;
            document.getElementById('formNome').value = data.nome || '';
            document.getElementById('formSigla').value = data.sigla || '';
            document.getElementById('formTipo').value = data.tipo || 'percentual';
            document.getElementById('formValor').value = data.valor != null ? String(data.valor).replace('.', ',') : '';
            document.getElementById('formOrdem').value = data.ordem_exibicao != null ? data.ordem_exibicao : 0;
            document.getElementById('formObs').value = data.observacoes || '';
            document.getElementById('formAtivo').checked = !!data.ativo;
            campoMoeda.classList.toggle('hidden', data.tipo !== 'fixo');
            if (data.moeda) document.querySelector('[name="moeda"]').value = data.moeda;
        } else {
            document.getElementById('modalTitulo').textContent = 'Novo imposto/encargo';
            document.getElementById('formId').value = '';
            document.getElementById('formItem').reset();
            document.getElementById('formAtivo').checked = true;
            campoMoeda.classList.add('hidden');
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
