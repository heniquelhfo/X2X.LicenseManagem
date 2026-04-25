<?php
/**
 * Gestão de Módulos (entitlement)
 *
 * CRUD de módulos do produto para uso em licenças (módulos habilitados por licença).
 * Os módulos cadastrados aqui aparecem como opções no formulário de licenças.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$mensagem_feedback = '';
$tipo_feedback = '';
$modulo_para_editar = null;
$edit_mode = false;

// Garantir que a tabela existe (compatibilidade com instalações que ainda não rodaram a migration completa)
try {
    $pdo->query("SELECT 1 FROM modulos LIMIT 1");
} catch (PDOException $e) {
    $mensagem_feedback = 'A tabela de módulos ainda não existe. Execute a migration: db/run_migration_modelos_licenca.php';
    $tipo_feedback = 'error';
}

// POST: adicionar, editar ou excluir
if ($mensagem_feedback === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate()) {
        $mensagem_feedback = 'Token de segurança inválido. Recarregue a página e tente novamente.';
        $tipo_feedback = 'error';
    } else {
        $acao = $_POST['acao'];

        if ($acao === 'adicionar' || $acao === 'editar') {
            $codigo = trim($_POST['codigo'] ?? '');
            $nome = trim($_POST['nome'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '');
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            $id = isset($_POST['id_modulo']) ? (int) $_POST['id_modulo'] : null;

            if ($codigo === '' || $nome === '') {
                $mensagem_feedback = 'Código e nome são obrigatórios.';
                $tipo_feedback = 'error';
            } else {
                $codigo = preg_replace('/[^a-z0-9_]/', '_', strtolower($codigo));
                try {
                    if ($acao === 'adicionar') {
                        $stmt = $pdo->prepare("INSERT INTO modulos (codigo, nome, descricao, ativo) VALUES (:codigo, :nome, :descricao, :ativo)");
                        $stmt->execute(['codigo' => $codigo, 'nome' => $nome, 'descricao' => $descricao, 'ativo' => $ativo]);
                        $mensagem_feedback = 'Módulo cadastrado com sucesso.';
                        $tipo_feedback = 'success';
                        registrar_log_admin($pdo, 'Cadastro de Módulo', 'Modulo', $pdo->lastInsertId(), ['codigo' => $codigo, 'nome' => $nome]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE modulos SET codigo = :codigo, nome = :nome, descricao = :descricao, ativo = :ativo WHERE id = :id");
                        $stmt->execute(['codigo' => $codigo, 'nome' => $nome, 'descricao' => $descricao, 'ativo' => $ativo, 'id' => $id]);
                        $mensagem_feedback = 'Módulo atualizado com sucesso.';
                        $tipo_feedback = 'success';
                        registrar_log_admin($pdo, 'Edição de Módulo', 'Modulo', $id, ['codigo' => $codigo, 'nome' => $nome]);
                    }
                } catch (PDOException $e) {
                    if ($e->errorInfo[1] == 1062) {
                        $mensagem_feedback = 'Já existe um módulo com este código.';
                    } else {
                        $mensagem_feedback = 'Erro ao salvar: ' . $e->getMessage();
                    }
                    $tipo_feedback = 'error';
                }
            }
        } elseif ($acao === 'excluir' && isset($_POST['id_modulo'])) {
            $id = (int) $_POST['id_modulo'];
            try {
                $stmt = $pdo->prepare("DELETE FROM modulos WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $mensagem_feedback = 'Módulo excluído. As licenças que o utilizavam deixam de tê-lo na lista de habilitados.';
                $tipo_feedback = 'success';
                registrar_log_admin($pdo, 'Exclusão de Módulo', 'Modulo', $id, []);
            } catch (PDOException $e) {
                $mensagem_feedback = 'Erro ao excluir: ' . $e->getMessage();
                $tipo_feedback = 'error';
            }
        }
    }
}

// Carregar módulo para edição (GET)
if (isset($_GET['editar']) && isset($_GET['id'])) {
    $id_editar = (int) $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM modulos WHERE id = ?");
    $stmt->execute([$id_editar]);
    $modulo_para_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($modulo_para_editar) {
        $edit_mode = true;
    }
}

// Listar todos os módulos (com contagem de licenças vinculadas se a tabela existir)
$modulos_lista = [];
try {
    $modulos_lista = $pdo->query("SELECT m.*, (SELECT COUNT(*) FROM licenca_modulos lm WHERE lm.modulo_id = m.id) as licencas_vinculadas FROM modulos m ORDER BY m.nome ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    try {
        $modulos_lista = $pdo->query("SELECT *, 0 as licencas_vinculadas FROM modulos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        $modulos_lista = [];
    }
}

$page_title = 'Módulos (entitlement)';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php echo $tipo_feedback === 'success' ? 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700' : 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback); ?>
                </div>
            <?php endif; ?>

            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-xl font-bold text-white"><i class="fas fa-puzzle-piece mr-2 text-yellow-500"></i> Módulos do produto</h2>
                        <p class="text-gray-400 text-sm mt-1">Cadastre os módulos/funcionalidades que podem ser habilitados por licença (entitlement). Eles aparecem como opções no formulário de licenças.</p>
                    </div>
                    <button type="button" id="btnNovoModulo" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-plus mr-2"></i> Novo módulo
                    </button>
                </div>

                <div class="glass-light rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase">Código</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase">Nome</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase">Descrição</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase">Status</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase">Licenças</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($modulos_lista)): ?>
                                    <tr><td colspan="6" class="py-8 text-center text-gray-400">Nenhum módulo cadastrado. Clique em "Novo módulo" para começar.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($modulos_lista as $m): ?>
                                    <tr class="border-b border-gray-700 hover:bg-gray-800/50">
                                        <td class="py-3 px-4 font-mono text-sm"><?php echo htmlspecialchars($m['codigo']); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($m['nome']); ?></td>
                                        <td class="py-3 px-4 text-sm text-gray-400"><?php echo htmlspecialchars($m['descricao'] ?? ''); ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if (!empty($m['ativo'])): ?><span class="text-green-400">Ativo</span><?php else: ?><span class="text-gray-500">Inativo</span><?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center"><?php echo (int)($m['licencas_vinculadas'] ?? 0); ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <a href="modulos.php?editar=1&id=<?php echo (int)$m['id']; ?>" class="text-blue-400 hover:text-blue-300 mr-3" title="Editar"><i class="fas fa-edit"></i></a>
                                            <button type="button" class="btn-excluir-modulo text-red-400 hover:text-red-300" data-id="<?php echo (int)$m['id']; ?>" data-nome="<?php echo htmlspecialchars($m['nome']); ?>" title="Excluir"><i class="fas fa-trash-alt"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal Novo/Editar Módulo -->
<div id="modalModuloOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalModulo" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-lg rounded-lg shadow-xl">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 id="modalModuloTitulo" class="text-xl font-bold text-white">Novo módulo</h3>
            <button type="button" id="modalModuloFechar" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form id="formModulo" action="modulos.php" method="POST" class="p-6">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" id="formModuloAcao" value="adicionar">
            <input type="hidden" name="id_modulo" id="formModuloId" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 mb-2" for="modulo_codigo">Código <span class="text-red-400">*</span></label>
                    <input type="text" id="modulo_codigo" name="codigo" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" placeholder="ex.: captura, workflow_designer" required pattern="[a-z0-9_]+" title="Somente letras minúsculas, números e underscore">
                    <p class="text-xs text-gray-500 mt-1">Usado na API (entitlements). Somente letras minúsculas, números e _.</p>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2" for="modulo_nome">Nome <span class="text-red-400">*</span></label>
                    <input type="text" id="modulo_nome" name="nome" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" placeholder="ex.: Captura, Workflow Designer" required>
                </div>
                <div>
                    <label class="block text-gray-400 mb-2" for="modulo_descricao">Descrição</label>
                    <textarea id="modulo_descricao" name="descricao" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" rows="2" placeholder="Descrição opcional do módulo."></textarea>
                </div>
                <div>
                    <label class="flex items-center text-gray-300">
                        <input type="checkbox" name="ativo" id="modulo_ativo" value="1" class="form-checkbox h-5 w-5 text-accent-yellow rounded" checked>
                        <span class="ml-2">Ativo (disponível para licenças)</span>
                    </label>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-700 flex justify-end space-x-3">
                <button type="button" id="modalModuloCancelar" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg">Cancelar</button>
                <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-medium py-2 px-4 rounded-lg hover:opacity-90"><i class="fas fa-save mr-2"></i>Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal confirmar exclusão -->
<div id="modalExcluirOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40"></div>
<div id="modalExcluir" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4">
    <div class="bg-primary-light glass w-full max-w-md rounded-lg shadow-xl p-6">
        <h3 class="text-lg font-bold text-white mb-2">Excluir módulo?</h3>
        <p class="text-gray-300 mb-4">O módulo "<span id="modalExcluirNome"></span>" será removido. As licenças que o utilizam deixarão de tê-lo na lista de habilitados.</p>
        <form id="formExcluirModulo" method="POST" action="modulos.php" class="flex justify-end space-x-3">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id_modulo" id="formExcluirId" value="">
            <button type="button" id="modalExcluirCancelar" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg">Cancelar</button>
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg">Excluir</button>
        </form>
    </div>
</div>

<script>
(function() {
    var modal = document.getElementById('modalModulo');
    var overlay = document.getElementById('modalModuloOverlay');
    var form = document.getElementById('formModulo');
    var titulo = document.getElementById('modalModuloTitulo');
    var acaoInput = document.getElementById('formModuloAcao');
    var idInput = document.getElementById('formModuloId');

    function abrirModal(editar, dados) {
        if (editar && dados) {
            titulo.textContent = 'Editar módulo';
            acaoInput.value = 'editar';
            idInput.value = dados.id;
            document.getElementById('modulo_codigo').value = dados.codigo || '';
            document.getElementById('modulo_nome').value = dados.nome || '';
            document.getElementById('modulo_descricao').value = dados.descricao || '';
            document.getElementById('modulo_ativo').checked = !!dados.ativo;
        } else {
            titulo.textContent = 'Novo módulo';
            acaoInput.value = 'adicionar';
            idInput.value = '';
            form.reset();
            document.getElementById('modulo_ativo').checked = true;
        }
        modal.classList.remove('hidden');
        overlay.classList.remove('hidden');
    }
    function fecharModal() {
        modal.classList.add('hidden');
        overlay.classList.add('hidden');
    }

    document.getElementById('btnNovoModulo').addEventListener('click', function() { abrirModal(false); });
    document.getElementById('modalModuloFechar').addEventListener('click', fecharModal);
    document.getElementById('modalModuloCancelar').addEventListener('click', fecharModal);
    overlay.addEventListener('click', fecharModal);

    <?php if ($edit_mode && $modulo_para_editar): ?>
    abrirModal(true, <?php echo json_encode($modulo_para_editar); ?>);
    <?php endif; ?>

    document.querySelectorAll('.btn-excluir-modulo').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            var nome = this.getAttribute('data-nome');
            document.getElementById('modalExcluirNome').textContent = nome;
            document.getElementById('formExcluirId').value = id;
            document.getElementById('modalExcluir').classList.remove('hidden');
            document.getElementById('modalExcluirOverlay').classList.remove('hidden');
        });
    });
    document.getElementById('modalExcluirCancelar').addEventListener('click', function() {
        document.getElementById('modalExcluir').classList.add('hidden');
        document.getElementById('modalExcluirOverlay').classList.add('hidden');
    });
    document.getElementById('modalExcluirOverlay').addEventListener('click', function() {
        document.getElementById('modalExcluir').classList.add('hidden');
        document.getElementById('modalExcluirOverlay').classList.add('hidden');
    });
})();
</script>
