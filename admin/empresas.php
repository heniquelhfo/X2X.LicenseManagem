<?php
/**
 * Página de Gerenciamento de Empresas
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$LIST_FILTERS_PAGE_ID = 'admin_empresas';
$LIST_FILTERS_DEFAULTS = [
    'filtro_razao_social' => '',
    'filtro_cnpj' => '',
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
                header('Location: empresas.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_razao_social' => trim($_POST['filtro_razao_social'] ?? ''),
                    'filtro_cnpj' => trim($_POST['filtro_cnpj'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: empresas.php');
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
                header('Location: empresas.php');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bloquear_migracao_url = isset($_GET['acao']) && in_array($_GET['acao'], ['editar', 'excluir'], true) && isset($_GET['id']);
    $tem_legacy_query = isset($_GET['pagina']) || isset($_GET['filtro_razao_social']) || isset($_GET['filtro_cnpj']);
    if ($tem_legacy_query && !$bloquear_migracao_url) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_razao_social' => trim($_GET['filtro_razao_social'] ?? ''),
            'filtro_cnpj' => trim($_GET['filtro_cnpj'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: empresas.php');
        exit;
    }
}

$mensagem_feedback = $mensagem_feedback ?? '';
$tipo_feedback = $tipo_feedback ?? '';
$empresa_para_editar = null;
$edit_mode = false;

$_emp_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_razao_social = $_emp_fs['filtro_razao_social'];
$filtro_cnpj = $_emp_fs['filtro_cnpj'];

// Adicionar ou Editar Empresa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $razao_social = trim($_POST['razao_social'] ?? '');
    $nome_fantasia = trim($_POST['nome_fantasia'] ?? '');
    $cnpj = trim($_POST['cnpj'] ?? '');
    $inscricao_estadual = trim($_POST['inscricao_estadual'] ?? '');
    $inscricao_municipal = trim($_POST['inscricao_municipal'] ?? '');
    $telefone_principal = trim($_POST['telefone_principal'] ?? '');
    $email_principal = trim($_POST['email_principal'] ?? '');
    $endereco_logradouro = trim($_POST['endereco_logradouro'] ?? '');
    $endereco_numero = trim($_POST['endereco_numero'] ?? '');
    $endereco_complemento = trim($_POST['endereco_complemento'] ?? '');
    $endereco_bairro = trim($_POST['endereco_bairro'] ?? '');
    $endereco_cidade = trim($_POST['endereco_cidade'] ?? '');
    $endereco_estado = trim($_POST['endereco_estado'] ?? '');
    $endereco_cep = trim($_POST['endereco_cep'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $id_empresa = $_POST['id_empresa'] ?? null;

    if (empty($razao_social) || empty($cnpj)) {
        $mensagem_feedback = 'Razão Social e CNPJ são obrigatórios.';
        $tipo_feedback = 'error';
    } else {
        $cnpj_original = $cnpj; 
        if (!preg_match('/^\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}$/', $cnpj_original) && !preg_match('/^\d{14}$/', $cnpj_original)) {
            $mensagem_feedback = 'Formato de CNPJ inválido. Use XX.XXX.XXX/XXXX-XX ou XXXXXXXXXXXXXX.';
            $tipo_feedback = 'error';
        } else {
            $cnpj_limpo = preg_replace('/[^0-9]/', '', $cnpj);

            if ($_POST['acao'] === 'adicionar') {
                try {
                    $sql = "INSERT INTO empresas (razao_social, nome_fantasia, cnpj, inscricao_estadual, inscricao_municipal, 
                                                telefone_principal, email_principal, endereco_logradouro, endereco_numero, 
                                                endereco_complemento, endereco_bairro, endereco_cidade, endereco_estado, 
                                                endereco_cep, observacoes) 
                            VALUES (:razao_social, :nome_fantasia, :cnpj, :ie, :im, :tel, :email, :log, :num, :comp, :bairro, :cid, :uf, :cep, :obs)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'razao_social' => $razao_social, 'nome_fantasia' => $nome_fantasia, 'cnpj' => $cnpj_limpo,
                        'ie' => $inscricao_estadual, 'im' => $inscricao_municipal, 'tel' => $telefone_principal,
                        'email' => $email_principal, 'log' => $endereco_logradouro, 'num' => $endereco_numero,
                        'comp' => $endereco_complemento, 'bairro' => $endereco_bairro, 'cid' => $endereco_cidade,
                        'uf' => $endereco_estado, 'cep' => $endereco_cep, 'obs' => $observacoes
                    ]);
                    $id_nova_empresa = $pdo->lastInsertId();
                    registrar_log_admin($pdo, "Criação de Empresa", "Empresa", $id_nova_empresa, ['razao_social' => $razao_social, 'cnpj' => $cnpj_limpo]);
                    $mensagem_feedback = 'Empresa adicionada com sucesso!';
                    $tipo_feedback = 'success';
                } catch (PDOException $e) {
                    if ($e->errorInfo[1] == 1062) { 
                         $mensagem_feedback = 'Erro: Já existe uma empresa com este CNPJ.';
                    } else {
                         $mensagem_feedback = 'Erro ao adicionar empresa: ' . $e->getMessage();
                    }
                    $tipo_feedback = 'error';
                }
            } elseif ($_POST['acao'] === 'editar' && $id_empresa) {
                try {
                    $sql = "UPDATE empresas SET razao_social = :razao_social, nome_fantasia = :nome_fantasia, cnpj = :cnpj, 
                            inscricao_estadual = :ie, inscricao_municipal = :im, telefone_principal = :tel, 
                            email_principal = :email, endereco_logradouro = :log, endereco_numero = :num, 
                            endereco_complemento = :comp, endereco_bairro = :bairro, endereco_cidade = :cid, 
                            endereco_estado = :uf, endereco_cep = :cep, observacoes = :obs, data_atualizacao = CURRENT_TIMESTAMP 
                            WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        'razao_social' => $razao_social, 'nome_fantasia' => $nome_fantasia, 'cnpj' => $cnpj_limpo,
                        'ie' => $inscricao_estadual, 'im' => $inscricao_municipal, 'tel' => $telefone_principal,
                        'email' => $email_principal, 'log' => $endereco_logradouro, 'num' => $endereco_numero,
                        'comp' => $endereco_complemento, 'bairro' => $endereco_bairro, 'cid' => $endereco_cidade,
                        'uf' => $endereco_estado, 'cep' => $endereco_cep, 'obs' => $observacoes, 'id' => $id_empresa
                    ]);
                    if ($stmt->rowCount() > 0) {
                        registrar_log_admin($pdo, "Edição de Empresa", "Empresa", $id_empresa, ['dados_novos' => ['razao_social' => $razao_social, 'cnpj' => $cnpj_limpo]]);
                        $mensagem_feedback = 'Empresa atualizada com sucesso!';
                        $tipo_feedback = 'success';
                    } else {
                        $mensagem_feedback = 'Nenhuma alteração detectada na empresa.';
                        $tipo_feedback = 'info';
                    }
                } catch (PDOException $e) {
                     if ($e->errorInfo[1] == 1062) {
                         $mensagem_feedback = 'Erro: Já existe uma empresa com este CNPJ.';
                    } else {
                        $mensagem_feedback = 'Erro ao atualizar empresa: ' . $e->getMessage();
                    }
                    $tipo_feedback = 'error';
                }
            }
        }
    }
}

// Excluir Empresa
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_empresa_excluir = $_GET['id'];
    try {
        $stmt_dados_empresa = $pdo->prepare("SELECT razao_social, cnpj FROM empresas WHERE id = :id");
        $stmt_dados_empresa->execute(['id' => $id_empresa_excluir]);
        $dados_empresa_excluida = $stmt_dados_empresa->fetch(PDO::FETCH_ASSOC);

        $stmt_check_clientes = $pdo->prepare("SELECT COUNT(*) FROM clientes WHERE empresa_id = :id_empresa");
        $stmt_check_clientes->execute(['id_empresa' => $id_empresa_excluir]);
        $count_clientes = $stmt_check_clientes->fetchColumn();

        if ($count_clientes > 0) {
            $mensagem_feedback = 'Esta empresa não pode ser excluída pois está associada a ' . $count_clientes . ' cliente(s)/contato(s). Remova as associações primeiro.';
            $tipo_feedback = 'warning';
        } else {
            $stmt = $pdo->prepare("DELETE FROM empresas WHERE id = :id");
            $stmt->execute(['id' => $id_empresa_excluir]);
            if ($stmt->rowCount() > 0) {
                registrar_log_admin($pdo, "Exclusão de Empresa", "Empresa", $id_empresa_excluir, ['razao_social_excluida' => $dados_empresa_excluida['razao_social'] ?? 'N/A', 'cnpj_excluido' => $dados_empresa_excluida['cnpj'] ?? 'N/A']);
                $mensagem_feedback = 'Empresa excluída com sucesso!';
                $tipo_feedback = 'success';
            } else {
                $mensagem_feedback = 'Empresa não encontrada para exclusão.';
                $tipo_feedback = 'warning';
            }
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'FOREIGN KEY constraint fails') !== false) {
             $mensagem_feedback = 'Erro ao excluir empresa: Esta empresa está vinculada a outras entidades e não pode ser excluída.';
        } else {
             $mensagem_feedback = 'Erro ao excluir empresa: ' . $e->getMessage();
        }
        $tipo_feedback = 'error';
    }
}

// Preparar para Edição
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'editar' && isset($_GET['id'])) {
    $id_empresa_editar = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM empresas WHERE id = :id");
    $stmt->execute(['id' => $id_empresa_editar]);
    $empresa_para_editar = $stmt->fetch();
    if ($empresa_para_editar) {
        $edit_mode = true;
        if (strlen($empresa_para_editar['cnpj']) == 14) {
            $empresa_para_editar['cnpj_formatado'] = vsprintf('%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s', str_split($empresa_para_editar['cnpj']));
        } else {
            $empresa_para_editar['cnpj_formatado'] = $empresa_para_editar['cnpj'];
        }
    } else {
        $mensagem_feedback = 'Empresa não encontrada para edição.';
        $tipo_feedback = 'error';
        $edit_mode = false;
    }
}

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_emp_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query de contagem e busca com filtros
$base_sql_empresas = "FROM empresas";
$where_clauses_empresas = [];
$params_filter_empresas = [];

if (!empty($filtro_razao_social)) {
    $where_clauses_empresas[] = "(razao_social LIKE :razao_social OR nome_fantasia LIKE :nome_fantasia)";
    $params_filter_empresas[':razao_social'] = "%" . $filtro_razao_social . "%";
    $params_filter_empresas[':nome_fantasia'] = "%" . $filtro_razao_social . "%"; // Busca no nome fantasia também
}
if (!empty($filtro_cnpj)) {
    $cnpj_limpo_filtro = preg_replace('/[^0-9]/', '', $filtro_cnpj);
    $where_clauses_empresas[] = "cnpj LIKE :cnpj";
    $params_filter_empresas[':cnpj'] = "%" . $cnpj_limpo_filtro . "%";
}

$sql_where_empresas = "";
if (!empty($where_clauses_empresas)) {
    $sql_where_empresas = " WHERE " . implode(" AND ", $where_clauses_empresas);
}

// Contar total de empresas com filtros
$total_registros_stmt = $pdo->prepare("SELECT COUNT(*) " . $base_sql_empresas . $sql_where_empresas);
$total_registros_stmt->execute($params_filter_empresas);
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Buscar empresas para a página atual com filtros
$sql_empresas_list = "SELECT id, razao_social, nome_fantasia, cnpj, telefone_principal, email_principal, DATE_FORMAT(data_cadastro, '%d/%m/%Y %H:%i') as data_cadastro_fmt 
                      " . $base_sql_empresas . $sql_where_empresas . "
                      ORDER BY razao_social ASC 
                      LIMIT :limit OFFSET :offset";
$stmt_empresas_list = $pdo->prepare($sql_empresas_list);
$stmt_empresas_list->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_empresas_list->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params_filter_empresas as $key => &$val) {
    $stmt_empresas_list->bindParam($key, $val);
}
unset($val);
$stmt_empresas_list->execute();
$empresas_list = $stmt_empresas_list->fetchAll();


$page_title = 'Gerenciamento de Empresas';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Empresas -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto">

            <?php if ($mensagem_feedback): ?>
                <div class="mb-4 p-4 rounded-md <?php 
                    if ($tipo_feedback === 'success') echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                    elseif ($tipo_feedback === 'info') echo 'bg-blue-500 bg-opacity-20 text-blue-300 border border-blue-700';
                    elseif ($tipo_feedback === 'warning') echo 'bg-yellow-500 bg-opacity-20 text-yellow-300 border border-yellow-700';
                    else echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700'; 
                ?>" role="alert">
                    <?php echo $mensagem_feedback; // Não usar htmlspecialchars aqui se a mensagem já vem formatada com HTML ?>
                </div>
            <?php endif; ?>

            <!-- Company Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-building mr-2 text-yellow-500"></i> Gerenciamento de Empresas</h2>
                    <button id="addCompanyButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-plus mr-2"></i> Nova Empresa
                    </button>
                </div>

                <!-- Search and Filter -->
                <form action="empresas.php" method="POST" id="formFiltrosEmpresas">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 space-y-4 md:space-y-0">
                        <div class="relative w-full md:w-1/2">
                            <input type="text" name="filtro_razao_social" placeholder="Buscar por Razão Social ou Nome Fantasia..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300" value="<?php echo htmlspecialchars($filtro_razao_social); ?>">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                        </div>
                        <div class="relative w-full md:w-1/3 mt-4 md:mt-0 md:ml-4">
                             <input type="text" name="filtro_cnpj" placeholder="Buscar por CNPJ..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300" value="<?php echo htmlspecialchars($filtro_cnpj); ?>">
                             <i class="fas fa-id-card absolute left-3 top-3 text-gray-500"></i>
                        </div>
                    </div>
                </form>
                <div class="flex justify-end flex-wrap gap-2 mt-4" style="padding-bottom: 10px;">
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosEmpresas">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="empresas.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>
            
                <!-- Tabela de Listagem de Empresas -->
                <div class="glass-light rounded-lg overflow-hidden mt-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Razão Social</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Nome Fantasia</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">CNPJ</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Telefone</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">E-mail</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cadastrada em</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($empresas_list)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="7" class="py-3 px-4 text-center text-gray-400">
                                            Nenhuma empresa encontrada com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($empresas_list as $empresa_item): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($empresa_item['razao_social']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($empresa_item['nome_fantasia'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <?php 
                                            if (strlen($empresa_item['cnpj']) == 14) {
                                                echo vsprintf('%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s', str_split($empresa_item['cnpj']));
                                            } else {
                                                echo htmlspecialchars($empresa_item['cnpj']);
                                            }
                                            ?>
                                        </td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($empresa_item['telefone_principal'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($empresa_item['email_principal'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs text-gray-400"><?php echo $empresa_item['data_cadastro_fmt']; ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <a href="empresas.php?acao=editar&id=<?php echo $empresa_item['id']; ?>" class="text-yellow-400 hover:text-yellow-300 mr-3" title="Editar"><i class="fas fa-edit"></i></a>
                                            <a href="empresas.php?acao=excluir&id=<?php echo $empresa_item['id']; ?>" class="text-red-400 hover:text-red-300" onclick="return confirm('Tem certeza que deseja excluir esta empresa? Todos os contatos associados perderão o vínculo com ela. Esta ação não pode ser desfeita.');" title="Excluir"><i class="fas fa-trash"></i></a>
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
                <div class="flex justify-between items-center mt-4 p-4 border-t border-gray-700">
                    <div class="text-sm text-gray-400">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> empresas)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="empresas.php" class="inline">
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
                                <form method="post" action="empresas.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="empresas.php" class="inline">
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
            </div> <!-- Fim do glass principal da seção -->

            <!-- Modal para Adicionar/Editar Empresa -->
            <div id="companyModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="companyModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-4xl rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-6 border-b border-gray-700">
                        <h3 id="companyModalTitle" class="text-xl font-bold text-white"><?php echo $edit_mode ? 'Editar Empresa' : 'Adicionar Nova Empresa'; ?></h3>
                        <button id="closeCompanyModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form id="companyForm" action="empresas.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow">
                        <input type="hidden" name="acao" id="formAcaoCompany" value="<?php echo $edit_mode ? 'editar' : 'adicionar'; ?>">
                        <?php if ($edit_mode && $empresa_para_editar): ?>
                            <input type="hidden" name="id_empresa" id="formIdCompany" value="<?php echo htmlspecialchars($empresa_para_editar['id']); ?>">
                        <?php else: ?>
                             <input type="hidden" name="id_empresa" id="formIdCompany" value="">
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <div class="lg:col-span-2">
                                <label class="block text-gray-400 mb-2" for="razao_social_modal">Razão Social <span class="text-accent-red">*</span></label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="razao_social_modal" name="razao_social" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['razao_social'] ?? ''); ?>" required>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="nome_fantasia_modal">Nome Fantasia</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="nome_fantasia_modal" name="nome_fantasia" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['nome_fantasia'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="cnpj_modal">CNPJ <span class="text-accent-red">*</span></label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="cnpj_modal" name="cnpj" type="text" placeholder="00.000.000/0000-00" value="<?php echo htmlspecialchars($empresa_para_editar['cnpj_formatado'] ?? ($empresa_para_editar['cnpj'] ?? '')); ?>" required>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="inscricao_estadual_modal">Inscrição Estadual</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="inscricao_estadual_modal" name="inscricao_estadual" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['inscricao_estadual'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="inscricao_municipal_modal">Inscrição Municipal</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="inscricao_municipal_modal" name="inscricao_municipal" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['inscricao_municipal'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="telefone_principal_modal">Telefone Principal</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="telefone_principal_modal" name="telefone_principal" type="text" placeholder="(00) 0000-0000" value="<?php echo htmlspecialchars($empresa_para_editar['telefone_principal'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="email_principal_modal">E-mail Principal</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="email_principal_modal" name="email_principal" type="email" placeholder="contato@empresa.com" value="<?php echo htmlspecialchars($empresa_para_editar['email_principal'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <h3 class="text-lg font-semibold mt-6 mb-3 border-b border-gray-700 pb-2 text-white">Endereço</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <div class="lg:col-span-2">
                                <label class="block text-gray-400 mb-2" for="endereco_logradouro_modal">Logradouro</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_logradouro_modal" name="endereco_logradouro" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_logradouro'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_numero_modal">Número</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_numero_modal" name="endereco_numero" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_numero'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_complemento_modal">Complemento</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_complemento_modal" name="endereco_complemento" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_complemento'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_bairro_modal">Bairro</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_bairro_modal" name="endereco_bairro" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_bairro'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_cidade_modal">Cidade</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_cidade_modal" name="endereco_cidade" type="text" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_cidade'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_estado_modal">Estado (UF)</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_estado_modal" name="endereco_estado" type="text" maxlength="2" placeholder="Ex: SP" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_estado'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="endereco_cep_modal">CEP</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="endereco_cep_modal" name="endereco_cep" type="text" placeholder="00000-000" value="<?php echo htmlspecialchars($empresa_para_editar['endereco_cep'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mt-6">
                            <label class="block text-gray-400 mb-2" for="observacoes_emp_modal">Observações</label>
                            <textarea class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="observacoes_emp_modal" name="observacoes" placeholder="Observações adicionais sobre a empresa"><?php echo htmlspecialchars($empresa_para_editar['observacoes'] ?? ''); ?></textarea>
                        </div>

                        <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                            <button type="button" id="cancelCompanyModal" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">
                                Cancelar
                            </button>
                            <button id="submitCompanyFormButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-building'; ?> mr-2"></i>
                                <?php echo $edit_mode ? 'Atualizar Empresa' : 'Adicionar Empresa'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>

<?php if ($edit_mode && $empresa_para_editar): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // A função openCompanyModal será definida em admin_footer.php ou no script da página
    if (typeof openCompanyModal === 'function') {
        openCompanyModal('edit', <?php echo json_encode($empresa_para_editar, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>);
    }
});
</script>
<?php endif; ?>
