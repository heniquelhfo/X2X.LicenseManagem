<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$mensagem_feedback = $_SESSION['feedback_message'] ?? '';
$tipo_feedback = $_SESSION['feedback_type'] ?? '';
unset($_SESSION['feedback_message'], $_SESSION['feedback_type']);

$admin_usuario_id = $_SESSION['usuario_id']; // ID do admin logado

// Status possíveis para as solicitações
$status_solicitacao_options = [
    'Pendente' => 'Pendente',
    'Em Análise' => 'Em Análise',
    'Aguardando Pagamento' => 'Aguardando Pagamento',
    'Concluída' => 'Concluída',
    'Rejeitada' => 'Rejeitada'
];

// Processar atualização de status da solicitação (via modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atualizar_status_solicitacao') {
    $solicitacao_id_update = filter_input(INPUT_POST, 'solicitacao_id_update', FILTER_VALIDATE_INT);
    $novo_status_solicitacao = trim($_POST['novo_status_solicitacao'] ?? '');
    $observacoes_admin_update = trim($_POST['observacoes_admin_update'] ?? '');

    if ($solicitacao_id_update && array_key_exists($novo_status_solicitacao, $status_solicitacao_options)) {
        try {
            $stmt_update = $pdo->prepare("UPDATE solicitacoesrenovacao 
                                          SET status_solicitacao = :status_main, 
                                              observacoes_admin = :obs_main, 
                                              data_resolucao = CASE WHEN :status_case_dr IN ('Concluída', 'Rejeitada', 'Pendente','Em Análise', 'Aguardando Pagamento') THEN CURRENT_TIMESTAMP ELSE data_resolucao END,
                                              resolvido_por_usuario_id = CASE WHEN :status_case_ru IN ('Concluída', 'Rejeitada', 'Pendente','Em Análise', 'Aguardando Pagamento') THEN :admin_id_case ELSE resolvido_por_usuario_id END
                                          WHERE id = :id_main");
            $stmt_update->execute([
                'status_main' => $novo_status_solicitacao,
                'obs_main' => $observacoes_admin_update,
                'status_case_dr' => $novo_status_solicitacao, // Vincula ao mesmo valor de $novo_status_solicitacao
                'status_case_ru' => $novo_status_solicitacao, // Vincula ao mesmo valor de $novo_status_solicitacao
                'admin_id_case' => $admin_usuario_id,
                'id_main' => $solicitacao_id_update
            ]);

            if ($stmt_update->rowCount() > 0) {
                $_SESSION['feedback_message'] = 'Status da solicitação atualizado com sucesso.';
                $_SESSION['feedback_type'] = 'success';
                registrar_log_admin($pdo, "Atualização Status Solicitação Renovação", "SolicitacaoRenovacao", $solicitacao_id_update, ['novo_status' => $novo_status_solicitacao, 'obs_admin' => $observacoes_admin_update]);
            } else {
                $_SESSION['feedback_message'] = 'Nenhuma alteração detectada ou solicitação não encontrada.';
                $_SESSION['feedback_type'] = 'info';
            }
        } catch (PDOException $e) {
            $_SESSION['feedback_message'] = 'Erro ao atualizar status da solicitação: ' . $e->getMessage();
            $_SESSION['feedback_type'] = 'error';
            error_log("Erro ao atualizar status de solicitação de renovação: " . $e->getMessage());
        }
    } else {
        $_SESSION['feedback_message'] = 'Dados inválidos para atualização da solicitação.';
        $_SESSION['feedback_type'] = 'error';
    }
    header('Location: solicitacoes_renovacao.php');
    exit;
}

$LIST_FILTERS_PAGE_ID = 'admin_solicitacoes_renovacao';
$LIST_FILTERS_DEFAULTS = [
    'filtro_status_sol' => '',
    'filtro_cliente_nome' => '',
    'filtro_licenca_cod' => '',
    'pagina' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao'])) {
    $la = $_POST['listagem_acao'];
    if (in_array($la, ['aplicar_filtros', 'limpar_filtros', 'paginacao'], true)) {
        if (!csrf_validate()) {
            $mensagem_feedback = 'Token de segurança inválido. Recarregue a página e tente novamente.';
            $tipo_feedback = 'error';
        } else {
            if ($la === 'limpar_filtros') {
                list_filter_session_clear($LIST_FILTERS_PAGE_ID);
                header('Location: solicitacoes_renovacao.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_status_sol' => trim($_POST['filtro_status_sol'] ?? ''),
                    'filtro_cliente_nome' => trim($_POST['filtro_cliente_nome'] ?? ''),
                    'filtro_licenca_cod' => trim($_POST['filtro_licenca_cod'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: solicitacoes_renovacao.php');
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
                header('Location: solicitacoes_renovacao.php');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_status_sol'])
        || isset($_GET['filtro_cliente_nome'])
        || isset($_GET['filtro_licenca_cod']);
    if ($tem_legacy_query) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_status_sol' => trim($_GET['filtro_status_sol'] ?? ''),
            'filtro_cliente_nome' => trim($_GET['filtro_cliente_nome'] ?? ''),
            'filtro_licenca_cod' => trim($_GET['filtro_licenca_cod'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: solicitacoes_renovacao.php');
        exit;
    }
}

$_sol_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_status_sol = $_sol_fs['filtro_status_sol'];
$filtro_cliente_nome = $_sol_fs['filtro_cliente_nome'];
$filtro_licenca_cod = $_sol_fs['filtro_licenca_cod'];

// Paginação
$limite_por_pagina = 15;
$pagina_atual = max(1, (int) $_sol_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query
$base_sql_select = "SELECT sr.id as solicitacao_id, sr.data_solicitacao, sr.status_solicitacao, sr.observacoes_admin, sr.data_resolucao,
                           l.id as licenca_id, l.codigo_licenca, 
                           p.nome as nome_produto, p.versao as versao_produto,
                           c.id as cliente_id, c.nome_cliente,
                           u_admin.nome_usuario as nome_admin_resolveu";
$base_sql_from = " FROM solicitacoesrenovacao sr
                   JOIN licencas l ON sr.licenca_id = l.id
                   JOIN clientes c ON sr.cliente_id = c.id
                   JOIN produtos p ON l.produto_id = p.id
                   LEFT JOIN usuarios u_admin ON sr.resolvido_por_usuario_id = u_admin.id";
$where_clauses = [];
$params = [];

if (!empty($filtro_status_sol)) {
    $where_clauses[] = "sr.status_solicitacao = :status_sol";
    $params[':status_sol'] = $filtro_status_sol;
}
if (!empty($filtro_cliente_nome)) {
    $where_clauses[] = "c.nome_cliente LIKE :cliente_nome";
    $params[':cliente_nome'] = "%" . $filtro_cliente_nome . "%";
}
if (!empty($filtro_licenca_cod)) {
    $where_clauses[] = "l.codigo_licenca LIKE :licenca_cod";
    $params[':licenca_cod'] = "%" . $filtro_licenca_cod . "%";
}

$sql_where_clause = "";
if (!empty($where_clauses)) {
    $sql_where_clause = " WHERE " . implode(" AND ", $where_clauses);
}

// Contar total de registros
$total_registros_stmt = $pdo->prepare("SELECT COUNT(sr.id) " . $base_sql_from . $sql_where_clause);
$total_registros_stmt->execute($params);
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Buscar registros para a página atual
$sql_solicitacoes = $base_sql_select . $base_sql_from . $sql_where_clause . " ORDER BY sr.data_solicitacao DESC LIMIT :limit OFFSET :offset";
$stmt_solicitacoes = $pdo->prepare($sql_solicitacoes);
foreach ($params as $key => &$val) {
    $stmt_solicitacoes->bindParam($key, $val);
}
unset($val);
$stmt_solicitacoes->bindParam(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_solicitacoes->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt_solicitacoes->execute();
$solicitacoes = $stmt_solicitacoes->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Solicitações de Renovação';
require_once __DIR__ . '/../includes/admin_header.php'; 
require_once __DIR__ . '/../includes/admin_sidebar.php';

?>
<!-- Conteúdo Principal da Página -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">
            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php 
                    if ($tipo_feedback === 'success') echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                    elseif ($tipo_feedback === 'info') echo 'bg-blue-500 bg-opacity-20 text-blue-300 border border-blue-700';
                    else echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; 
                ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback); ?>
                </div>
            <?php endif; ?>

            <div class="glass p-6 rounded-lg mb-8">
                <h2 class="text-xl font-bold text-white mb-6"><i class="fas fa-history mr-2 text-yellow-500"></i> Gerenciar Solicitações</h2>

                <!-- Filtros -->
                <form action="solicitacoes_renovacao.php" method="POST" class="mb-6">
                    <?php echo csrf_field(); ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label for="filtro_licenca_cod" class="block text-sm font-medium text-gray-300 mb-1">Cód. Licença</label>
                            <input type="text" name="filtro_licenca_cod" id="filtro_licenca_cod" value="<?php echo htmlspecialchars($filtro_licenca_cod); ?>" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500">
                        </div>
                        <div>
                            <label for="filtro_cliente_nome" class="block text-sm font-medium text-gray-300 mb-1">Cliente</label>
                            <input type="text" name="filtro_cliente_nome" id="filtro_cliente_nome" value="<?php echo htmlspecialchars($filtro_cliente_nome); ?>" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500">
                        </div>
                        <div>
                            <label for="filtro_status_sol" class="block text-sm font-medium text-gray-300 mb-1">Status Solicitação</label>
                            <select name="filtro_status_sol" id="filtro_status_sol" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300">
                                <option value="" class="bg-gray-800">Todos</option>
                                <?php foreach ($status_solicitacao_options as $val => $label): ?>
                                    <option value="<?php echo $val; ?>" <?php echo ($filtro_status_sol === $val) ? 'selected' : ''; ?> class="bg-gray-800"><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex space-x-2">
                            <button type="submit" name="listagem_acao" value="aplicar_filtros" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition w-full">
                                <i class="fas fa-filter mr-1"></i> Filtrar
                            </button>
                            <button type="submit" name="listagem_acao" value="limpar_filtros" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition w-full">
                                Limpar
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Tabela de Solicitações -->
                <div class="glass-light rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">ID Sol.</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Data Solicitação</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Licença</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Produto</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cliente</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Status</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Resolvido Por</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($solicitacoes)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-gray-400">Nenhuma solicitação encontrada.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($solicitacoes as $sol): ?>
                                        <tr class="border-b border-gray-700 table-row">
                                            <td class="py-3 px-4 text-xs"><?php echo $sol['solicitacao_id']; ?></td>
                                            <td class="py-3 px-4 text-xs"><?php echo date('d/m/Y H:i', strtotime($sol['data_solicitacao'])); ?></td>
                                            <td class="py-3 px-4 text-xs font-mono">
                                                <a href="licencas.php?acao=editar&id=<?php echo $sol['licenca_id']; ?>" class="text-yellow-400 hover:text-yellow-300" title="Ver/Editar Licença">
                                                    <?php echo htmlspecialchars($sol['codigo_licenca']); ?>
                                                </a>
                                            </td>
                                            <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($sol['nome_produto'] . ($sol['versao_produto'] ? ' v'.$sol['versao_produto'] : '')); ?></td>
                                            <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($sol['nome_cliente']); ?></td>
                                            <td class="py-3 px-4 text-xs">
                                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                    <?php
														if (empty($sol['status_solicitacao']))
														{
															$sol['status_solicitacao'] ='Pendente';
														}
                                                        switch ($sol['status_solicitacao']) {
                                                            case 'Pendente': echo 'text-yellow-400 bg-yellow-500/20'; break;
                                                            case 'Em Análise': echo 'text-blue-400 bg-blue-500/20'; break;
                                                            case 'Aguardando Pagamento': echo 'text-orange-400 bg-orange-500/20'; break;
                                                            case 'Concluída': echo 'text-green-400 bg-green-500/20'; break;
                                                            case 'Rejeitada': echo 'text-red-400 bg-red-500/20'; break;
                                                            default: echo 'text-gray-400 bg-gray-500/20'; break;
                                                        }
                                                    ?>">
                                                    <?php echo htmlspecialchars($sol['status_solicitacao']); ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($sol['nome_admin_resolveu'] ?: '-'); ?></td>
                                            <td class="py-3 px-4 text-xs">
                                                <button type="button" 
                                                        onclick="abrirModalAtualizarStatus(<?php echo $sol['solicitacao_id']; ?>, '<?php echo htmlspecialchars(addslashes($sol['status_solicitacao'])); ?>', '<?php echo htmlspecialchars(addslashes($sol['observacoes_admin'] ?? '')); ?>', '<?php echo htmlspecialchars(addslashes($sol['codigo_licenca'])); ?>')"
                                                        class="text-blue-400 hover:text-blue-300" title="Atualizar Status/Observações">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                <div class="flex justify-between items-center mt-6 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> solicitações)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="solicitacoes_renovacao.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Página anterior"><i class="fas fa-chevron-left"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-left"></i></button>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <?php if ($i === (int) $pagina_atual): ?>
                                <span class="bg-yellow-500 text-black px-3 py-1 rounded-lg font-medium"><?php echo $i; ?></span>
                            <?php else: ?>
                                <form method="post" action="solicitacoes_renovacao.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="solicitacoes_renovacao.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                <button type="submit" class="glass-light px-3 py-1 rounded-lg hover:bg-gray-700 transition text-gray-300" title="Próxima página"><i class="fas fa-chevron-right"></i></button>
                            </form>
                        <?php else: ?>
                            <button class="glass-light px-3 py-1 rounded-lg cursor-not-allowed text-gray-500" disabled type="button"><i class="fas fa-chevron-right"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </main>
</div>

<!-- Modal Atualizar Status Solicitação -->
<div id="atualizarStatusModal" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
<div id="atualizarStatusModalContent" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
    <div class="bg-primary-light glass w-full max-w-lg rounded-lg shadow-xl max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center p-6 border-b border-gray-700">
            <h3 class="text-xl font-bold text-white">Atualizar Solicitação de Renovação</h3>
            <button onclick="fecharModalAtualizarStatus()" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
        </div>
        <form id="formAtualizarStatus" action="solicitacoes_renovacao.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow">
            <input type="hidden" name="acao" value="atualizar_status_solicitacao">
            <input type="hidden" name="solicitacao_id_update" id="solicitacaoIdInputModal">
            
            <p class="text-gray-300 mb-4">Licença: <strong id="codigoLicencaModal" class="font-mono"></strong></p>

            <div class="mb-4">
                <label for="novo_status_solicitacao_modal" class="block text-sm font-medium text-gray-300 mb-1">Novo Status</label>
                <select name="novo_status_solicitacao" id="novo_status_solicitacao_modal" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300">
                    <?php foreach ($status_solicitacao_options as $val => $label): ?>
                        <option value="<?php echo $val; ?>" class="bg-gray-800"><?php echo htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-6">
                <label for="observacoes_admin_update_modal" class="block text-sm font-medium text-gray-300 mb-1">Observações do Administrador</label>
                <textarea name="observacoes_admin_update" id="observacoes_admin_update_modal" rows="4" class="input-field glass-light w-full px-3 py-2 rounded-lg focus:outline-none text-gray-300 placeholder-gray-500"></textarea>
            </div>
            <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                <button type="button" onclick="fecharModalAtualizarStatus()" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">
                    Cancelar
                </button>
                <button type="submit" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-6 py-2 rounded-lg font-medium hover:opacity-90 transition">
                    <i class="fas fa-save mr-2"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const atualizarStatusModal = document.getElementById('atualizarStatusModal');
    const atualizarStatusModalContent = document.getElementById('atualizarStatusModalContent');
    const solicitacaoIdInputModal = document.getElementById('solicitacaoIdInputModal');
    const novoStatusSolicitacaoModal = document.getElementById('novo_status_solicitacao_modal');
    const observacoesAdminUpdateModal = document.getElementById('observacoes_admin_update_modal');
    const codigoLicencaModal = document.getElementById('codigoLicencaModal');

    window.abrirModalAtualizarStatus = function(solicitacaoId, statusAtual, obsAtual, codigoLicenca) {
        if (atualizarStatusModal && atualizarStatusModalContent && solicitacaoIdInputModal && novoStatusSolicitacaoModal && observacoesAdminUpdateModal && codigoLicencaModal) {
            solicitacaoIdInputModal.value = solicitacaoId;
            novoStatusSolicitacaoModal.value = statusAtual;
            observacoesAdminUpdateModal.value = obsAtual;
            codigoLicencaModal.textContent = codigoLicenca;
            
            atualizarStatusModal.classList.remove('hidden');
            atualizarStatusModalContent.classList.remove('hidden');
            // Forçar reflow para a transição funcionar na primeira vez
            void atualizarStatusModalContent.offsetWidth; 
            atualizarStatusModalContent.classList.remove('scale-95', 'opacity-0');
            atualizarStatusModalContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalAtualizarStatus = function() {
        if (atualizarStatusModal && atualizarStatusModalContent) {
            atualizarStatusModalContent.classList.remove('scale-100', 'opacity-100');
            atualizarStatusModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                atualizarStatusModal.classList.add('hidden');
                atualizarStatusModalContent.classList.add('hidden');
            }, 300); // Tempo da transição
        }
    }

    if (atualizarStatusModal) {
        atualizarStatusModal.addEventListener('click', function(event) {
            if (event.target === atualizarStatusModal) { 
                fecharModalAtualizarStatus();
            }
        });
    }
    
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && atualizarStatusModal && !atualizarStatusModal.classList.contains('hidden')) {
            fecharModalAtualizarStatus();
        }
    });
});
</script>
