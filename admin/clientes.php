<?php
/**
 * Página de Gerenciamento de Clientes
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php'; 

// As funções de admin_functions.php podem ser úteis aqui também
require_once __DIR__ . '/../includes/admin_functions.php'; // Para is_admin_logged_in, se necessário
require_once __DIR__ . '/../includes/functions.php'; // Para funções utilitárias gerais

// Verificar se o admin está logado (se não for feito no admin_header.php)
if (!is_admin_logged_in()) {
    $protocol_redirect = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host_redirect = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base_project_path_redirect = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    if ($base_project_path_redirect === '/' || $base_project_path_redirect === '\\') {
        $base_project_path_redirect = '';
    }
    header("Location: " . $protocol_redirect . $host_redirect . $base_project_path_redirect . "/login.php");
    exit;
}

require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$LIST_FILTERS_PAGE_ID = 'admin_clientes';
$LIST_FILTERS_DEFAULTS = [
    'filtro_nome_cliente' => '',
    'filtro_email_cliente' => '',
    'filtro_empresa_id' => '',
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
                header('Location: clientes.php');
                exit;
            }
            if ($la === 'aplicar_filtros') {
                list_filter_session_set($LIST_FILTERS_PAGE_ID, [
                    'filtro_nome_cliente' => trim($_POST['filtro_nome_cliente'] ?? ''),
                    'filtro_email_cliente' => trim($_POST['filtro_email_cliente'] ?? ''),
                    'filtro_empresa_id' => trim($_POST['filtro_empresa_id'] ?? ''),
                    'pagina' => 1,
                ], $LIST_FILTERS_DEFAULTS);
                header('Location: clientes.php');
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
                header('Location: clientes.php');
                exit;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bloquear_migracao_url = isset($_GET['acao']) && in_array($_GET['acao'], ['editar', 'excluir'], true) && isset($_GET['id']);
    $tem_legacy_query = isset($_GET['pagina'])
        || isset($_GET['filtro_nome_cliente'])
        || isset($_GET['filtro_email_cliente'])
        || isset($_GET['filtro_empresa_id']);
    if ($tem_legacy_query && !$bloquear_migracao_url) {
        $p = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
        list_filter_session_set($LIST_FILTERS_PAGE_ID, [
            'filtro_nome_cliente' => trim($_GET['filtro_nome_cliente'] ?? ''),
            'filtro_email_cliente' => trim($_GET['filtro_email_cliente'] ?? ''),
            'filtro_empresa_id' => trim($_GET['filtro_empresa_id'] ?? ''),
            'pagina' => $p,
        ], $LIST_FILTERS_DEFAULTS);
        header('Location: clientes.php');
        exit;
    }
}

$mensagem_feedback = $mensagem_feedback ?? '';
$tipo_feedback = $tipo_feedback ?? '';
$cliente_para_editar = null;
$edit_mode = false;

$_cli_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);
$filtro_nome_cliente = $_cli_fs['filtro_nome_cliente'];
$filtro_email_cliente = $_cli_fs['filtro_email_cliente'];
$filtro_empresa_id = $_cli_fs['filtro_empresa_id'];

// Adicionar ou Editar Cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $nome_cliente = trim($_POST['nome_cliente'] ?? '');
    $email_cliente = trim($_POST['email_cliente'] ?? '');
    $telefone_cliente = trim($_POST['telefone_cliente'] ?? '');
    $empresa_id_post = !empty($_POST['empresa_id']) ? (int)$_POST['empresa_id'] : null; // Renomeado para evitar conflito com $filtro_empresa_id
    $observacoes = trim($_POST['observacoes'] ?? '');
    $id_cliente = $_POST['id_cliente'] ?? null;

    // Campos para gerenciamento de acesso ao sistema
    $gerenciar_acesso = isset($_POST['gerenciar_acesso']) ? 1 : 0;
    $login_nome_usuario = trim($_POST['login_nome_usuario'] ?? '');
    $login_email = trim($_POST['login_email'] ?? '');
    $login_senha = $_POST['login_senha'] ?? '';

    if (empty($nome_cliente)) {
        $mensagem_feedback = 'O nome do cliente é obrigatório.';
        $tipo_feedback = 'error';
    } elseif (!empty($email_cliente) && !filter_var($email_cliente, FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback = 'Formato de e-mail do cliente inválido.';
        $tipo_feedback = 'error';
    } elseif ($gerenciar_acesso && (empty($login_nome_usuario) || empty($login_email))) {
        $mensagem_feedback = 'Para criar acesso ao sistema, Nome de Usuário (Login) e E-mail de Login são obrigatórios.';
        $tipo_feedback = 'error';
    } elseif ($gerenciar_acesso && !empty($login_email) && !filter_var($login_email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback = 'Formato de E-mail de Login inválido.';
        $tipo_feedback = 'error';
    } else {
        if ($_POST['acao'] === 'adicionar') {
            try {
                $pdo->beginTransaction();

                $sql_cliente = "INSERT INTO clientes (nome_cliente, email_cliente, telefone_cliente, empresa_id, observacoes) 
                                VALUES (:nome_cliente, :email_cliente, :telefone_cliente, :empresa_id, :observacoes)";
                $stmt_cliente = $pdo->prepare($sql_cliente);
                $stmt_cliente->execute([
                    'nome_cliente' => $nome_cliente, 'email_cliente' => $email_cliente,
                    'telefone_cliente' => $telefone_cliente, 'empresa_id' => $empresa_id_post,
                    'observacoes' => $observacoes
                ]);

                if ($stmt_cliente->rowCount() > 0) {
                    $id_novo_cliente = $pdo->lastInsertId();
                    registrar_log_admin(
                        $pdo, "Criação de Cliente", "Cliente", $id_novo_cliente,
                        ['nome' => $nome_cliente, 'email_contato' => $email_cliente]
                    );

                    if ($gerenciar_acesso) {
                        if (empty($login_senha)) {
                            throw new Exception("Senha de Login é obrigatória ao criar um novo acesso.");
                        }
                        if (strlen($login_senha) < 6) {
                            throw new Exception("A Senha de Login deve ter pelo menos 6 caracteres.");
                        }

                        $senha_hash = password_hash($login_senha, PASSWORD_DEFAULT);
                        $sql_usuario = "INSERT INTO usuarios (nome_usuario, email, nome_completo, senha_hash, tipo_usuario, cliente_id_associado, ativo, data_criacao, data_atualizacao)
                                        VALUES (:nome_usuario, :email, :nome_completo, :senha_hash, 'cliente', :cliente_id, 1, NOW(), NOW())";
                        $stmt_usuario = $pdo->prepare($sql_usuario);
                        $stmt_usuario->execute([
                            'nome_usuario' => $login_nome_usuario,
                            'email' => $login_email,
                            'nome_completo' => $nome_cliente,
                            'senha_hash' => $senha_hash,
                            'cliente_id' => $id_novo_cliente
                        ]);
                        $id_novo_usuario = $pdo->lastInsertId();
                        registrar_log_admin($pdo, "Criação de Usuário de Cliente (via Clientes)", "Usuario", $id_novo_usuario, ['nome_usuario' => $login_nome_usuario, 'cliente_id' => $id_novo_cliente]);
                    }
                    $pdo->commit();
                    $mensagem_feedback = 'Cliente adicionado com sucesso!';
                    $tipo_feedback = 'success';
                } else {
                    $pdo->rollBack();
                    $mensagem_feedback = 'Erro ao adicionar cliente.';
                    $tipo_feedback = 'error';
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
                     $mensagem_feedback = 'Erro: Nome de usuário ou e-mail de login já existe.';
                } else {
                    $mensagem_feedback = 'Erro: ' . $e->getMessage();
                }
                $tipo_feedback = 'error';
            }
        } elseif ($_POST['acao'] === 'editar' && $id_cliente) {
            try {
                $pdo->beginTransaction();

                $sql_cliente_update = "UPDATE clientes SET nome_cliente = :nome_cliente, email_cliente = :email_cliente, 
                                       telefone_cliente = :telefone_cliente, empresa_id = :empresa_id, observacoes = :observacoes,
                                       data_atualizacao = CURRENT_TIMESTAMP 
                                       WHERE id = :id";
                $stmt_cliente_update = $pdo->prepare($sql_cliente_update);
                $stmt_cliente_update->execute([
                    'nome_cliente' => $nome_cliente, 'email_cliente' => $email_cliente,
                    'telefone_cliente' => $telefone_cliente, 'empresa_id' => $empresa_id_post,
                    'observacoes' => $observacoes, 'id' => $id_cliente
                ]);

                if ($stmt_cliente_update->rowCount() > 0) {
                    registrar_log_admin(
                        $pdo, "Edição de Cliente", "Cliente", $id_cliente,
                        ['dados_novos' => ['nome' => $nome_cliente, 'email_contato' => $email_cliente]]
                    );
                }

                if ($gerenciar_acesso) {
                    if (!empty($login_senha) && strlen($login_senha) < 6) {
                        throw new Exception("A nova Senha de Login deve ter pelo menos 6 caracteres.");
                    }

                    $stmt_check_user = $pdo->prepare("SELECT id FROM usuarios WHERE cliente_id_associado = :cliente_id AND tipo_usuario = 'cliente'");
                    $stmt_check_user->execute(['cliente_id' => $id_cliente]);
                    $usuario_existente_id = $stmt_check_user->fetchColumn();

                    if ($usuario_existente_id) {
                        $params_update_user = [
                            'nome_usuario' => $login_nome_usuario, 'email' => $login_email,
                            'nome_completo' => $nome_cliente, 'id' => $usuario_existente_id
                        ];
                        $sql_update_user = "UPDATE usuarios SET nome_usuario = :nome_usuario, email = :email, nome_completo = :nome_completo";
                        if (!empty($login_senha)) {
                            $params_update_user['senha_hash'] = password_hash($login_senha, PASSWORD_DEFAULT);
                            $sql_update_user .= ", senha_hash = :senha_hash";
                        }
                        $sql_update_user .= ", data_atualizacao = NOW() WHERE id = :id";
                        $stmt_update_user = $pdo->prepare($sql_update_user);
                        $stmt_update_user->execute($params_update_user);
                        if ($stmt_update_user->rowCount() > 0 || !empty($login_senha)) {
                             registrar_log_admin($pdo, "Atualização de Usuário de Cliente (via Clientes)", "Usuario", $usuario_existente_id, ['nome_usuario' => $login_nome_usuario]);
                        }
                    } else {
                        if (empty($login_senha)) throw new Exception("Senha é obrigatória ao criar um novo acesso para um cliente existente.");
                        $senha_hash = password_hash($login_senha, PASSWORD_DEFAULT);
                        $sql_insert_user = "INSERT INTO usuarios (nome_usuario, email, nome_completo, senha_hash, tipo_usuario, cliente_id_associado, ativo, data_criacao, data_atualizacao)
                                            VALUES (:nome_usuario, :email, :nome_completo, :senha_hash, 'cliente', :cliente_id, 1, NOW(), NOW())";
                        $stmt_insert_user = $pdo->prepare($sql_insert_user);
                        $stmt_insert_user->execute([
                            'nome_usuario' => $login_nome_usuario, 'email' => $login_email,
                            'nome_completo' => $nome_cliente, 'senha_hash' => $senha_hash,
                            'cliente_id' => $id_cliente
                        ]);
                        $id_novo_usuario = $pdo->lastInsertId();
                        registrar_log_admin($pdo, "Criação de Usuário de Cliente (via Clientes)", "Usuario", $id_novo_usuario, ['nome_usuario' => $login_nome_usuario, 'cliente_id' => $id_cliente]);
                    }
                }
                
                $pdo->commit();
                if ($stmt_cliente_update->rowCount() > 0 || ($gerenciar_acesso && (isset($stmt_update_user) && $stmt_update_user->rowCount() > 0 || isset($stmt_insert_user)))) {
                    $mensagem_feedback = 'Cliente atualizado com sucesso!';
                    $tipo_feedback = 'success';
                } else {
                    $mensagem_feedback = 'Nenhuma alteração detectada.';
                    $tipo_feedback = 'info';
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                 if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
                     $mensagem_feedback = 'Erro: Nome de usuário ou e-mail de login já existe para outro usuário.';
                } else {
                    $mensagem_feedback = 'Erro: ' . $e->getMessage();
                }
                $tipo_feedback = 'error';
            }
        }
    }
}

// Excluir Cliente
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_cliente_excluir = $_GET['id'];
    try {
        $stmt_dados_cliente = $pdo->prepare("SELECT nome_cliente, email_cliente FROM clientes WHERE id = :id");
        $stmt_dados_cliente->execute(['id' => $id_cliente_excluir]);
        $dados_cliente_excluido = $stmt_dados_cliente->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = :id");
        $stmt->execute(['id' => $id_cliente_excluir]);

        if ($stmt->rowCount() > 0) {
            registrar_log_admin(
                $pdo, "Exclusão de Cliente", "Cliente", $id_cliente_excluir,
                ['nome_excluido' => $dados_cliente_excluido['nome_cliente'] ?? 'N/A', 'email_excluido' => $dados_cliente_excluido['email_cliente'] ?? 'N/A']
            );
            $mensagem_feedback = 'Cliente excluído com sucesso!';
            $tipo_feedback = 'success';
        } else {
            $mensagem_feedback = 'Cliente não encontrado para exclusão.';
            $tipo_feedback = 'warning';
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'FOREIGN KEY constraint fails') !== false) {
             $mensagem_feedback = 'Erro ao excluir cliente: Este cliente está vinculado a licenças e não pode ser excluído.';
        } else {
             $mensagem_feedback = 'Erro ao excluir cliente: ' . $e->getMessage();
        }
        $tipo_feedback = 'error';
    }
}

// Preparar para Edição (para abrir o modal preenchido)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['acao']) && $_GET['acao'] === 'editar' && isset($_GET['id'])) {
    $id_cliente_editar = $_GET['id'];
    $stmt = $pdo->prepare("SELECT cl.*, u.nome_usuario as login_nome_usuario, u.email as login_email_usuario, u.id as usuario_id_associado
                           FROM clientes cl
                           LEFT JOIN usuarios u ON cl.id = u.cliente_id_associado AND u.tipo_usuario = 'cliente'
                           WHERE cl.id = :id");
    $stmt->execute(['id' => $id_cliente_editar]);
    $cliente_para_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cliente_para_editar) {
        $edit_mode = true;
    } else {
        $mensagem_feedback = 'Cliente não encontrado para edição.';
        $tipo_feedback = 'error';
        $edit_mode = false; 
    }
}

// Buscar todas as empresas para o dropdown
$stmt_empresas_all = $pdo->query("SELECT id, nome_fantasia, razao_social FROM empresas ORDER BY nome_fantasia ASC, razao_social ASC");
$empresas_disponiveis = $stmt_empresas_all->fetchAll(PDO::FETCH_ASSOC); // Renomeado para evitar conflito com $empresas da listagem

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_cli_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Construir query de contagem e busca com filtros
$base_sql_clientes = "FROM clientes c
                      LEFT JOIN empresas e ON c.empresa_id = e.id
                      LEFT JOIN usuarios u ON c.id = u.cliente_id_associado AND u.tipo_usuario = 'cliente'";
$where_clauses_clientes = [];
$params_filter_clientes = [];

if (!empty($filtro_nome_cliente)) {
    $where_clauses_clientes[] = "c.nome_cliente LIKE :nome_cliente";
    $params_filter_clientes[':nome_cliente'] = "%" . $filtro_nome_cliente . "%";
}
if (!empty($filtro_email_cliente)) {
    $where_clauses_clientes[] = "c.email_cliente LIKE :email_cliente";
    $params_filter_clientes[':email_cliente'] = "%" . $filtro_email_cliente . "%";
}
if (!empty($filtro_empresa_id)) {
    $where_clauses_clientes[] = "c.empresa_id = :empresa_id";
    $params_filter_clientes[':empresa_id'] = $filtro_empresa_id;
}

$sql_where_clientes = "";
if (!empty($where_clauses_clientes)) {
    $sql_where_clientes = " WHERE " . implode(" AND ", $where_clauses_clientes);
}

// Contar total de clientes com filtros
$total_registros_stmt = $pdo->prepare("SELECT COUNT(c.id) " . $base_sql_clientes . $sql_where_clientes);
$total_registros_stmt->execute($params_filter_clientes);
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Buscar clientes para a página atual com filtros
$sql_clientes_list = "SELECT c.*, e.nome_fantasia as nome_empresa_fantasia, e.razao_social as nome_empresa_razao, 
                              DATE_FORMAT(c.data_cadastro, '%d/%m/%Y %H:%i') as data_cadastro_fmt,
                              u.id as usuario_associado_id 
                              " . $base_sql_clientes . $sql_where_clientes . "
                              ORDER BY c.nome_cliente ASC
                              LIMIT :limit OFFSET :offset";
$stmt_clientes_list = $pdo->prepare($sql_clientes_list);
$stmt_clientes_list->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt_clientes_list->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params_filter_clientes as $key => &$val) {
    $stmt_clientes_list->bindParam($key, $val);
}
unset($val);
$stmt_clientes_list->execute();
$clientes = $stmt_clientes_list->fetchAll(PDO::FETCH_ASSOC);


$page_title = 'Gerenciamento de Clientes';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Clientes -->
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
                    <?php echo htmlspecialchars($mensagem_feedback); ?>
                </div>
            <?php endif; ?>

            <!-- Client Management Section -->
            <div class="glass p-6 rounded-lg mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-white"><i class="fas fa-users mr-2 text-yellow-500"></i> Gerenciamento de Clientes</h2>
                    <button id="addClientButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-4 py-2 rounded-lg font-medium hover:opacity-90 transition">
                        <i class="fas fa-user-plus mr-2"></i> Novo Cliente
                    </button>
                </div>

                <!-- Search and Filter -->
                <form action="clientes.php" method="POST" id="formFiltrosClientes">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="listagem_acao" value="aplicar_filtros">
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 space-y-4 md:space-y-0">
                        <div class="relative w-full md:w-1/3">
                            <input type="text" name="filtro_nome_cliente" placeholder="Buscar por nome do cliente..." class="input-field glass-light w-full pl-10 pr-4 py-2 rounded-lg focus:outline-none text-gray-300" value="<?php echo htmlspecialchars($filtro_nome_cliente); ?>">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-500"></i>
                        </div>
                        <div class="flex flex-wrap md:flex-nowrap space-x-0 md:space-x-4 space-y-4 md:space-y-0 w-full md:w-auto">
                            <input type="text" name="filtro_email_cliente" placeholder="Buscar por e-mail..." class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto" value="<?php echo htmlspecialchars($filtro_email_cliente); ?>">
                            <select name="filtro_empresa_id" class="input-field glass-light px-4 py-2 rounded-lg focus:outline-none text-gray-300 w-full md:w-auto">
                                <option value="" class="bg-gray-800">Todas as Empresas</option>
                                <?php foreach ($empresas_disponiveis as $empresa_opt): ?>
                                    <option value="<?php echo $empresa_opt['id']; ?>" <?php echo ($filtro_empresa_id == $empresa_opt['id']) ? 'selected' : ''; ?> class="bg-gray-800">
                                        <?php echo htmlspecialchars($empresa_opt['nome_fantasia'] ?: $empresa_opt['razao_social']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </form>
                <div class="flex justify-end flex-wrap gap-2 mt-4" style="padding-bottom: 10px;">
                    <button class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black font-bold py-2 px-4 rounded-lg hover:opacity-90 transition" type="submit" form="formFiltrosClientes">
                        <i class="fas fa-filter mr-1"></i> Aplicar Filtros
                    </button>
                    <form method="post" action="clientes.php" class="inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="listagem_acao" value="limpar_filtros">
                        <button type="submit" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg transition">
                            Limpar
                        </button>
                    </form>
                </div>
            
                <!-- Tabela de Listagem de Clientes -->
                <div class="glass-light rounded-lg overflow-hidden mt-8">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700 text-gray-300">
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Nome</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">E-mail Contato</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Telefone</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Empresa</th>
                                    <th class="text-center py-3 px-4 text-xs font-medium uppercase tracking-wider">Acesso Portal</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Cadastrado em</th>
                                    <th class="text-left py-3 px-4 text-xs font-medium uppercase tracking-wider">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300">
                                <?php if (empty($clientes)): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td colspan="7" class="py-3 px-4 text-center text-gray-400">
                                            Nenhum cliente encontrado com os filtros aplicados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($clientes as $cliente): ?>
                                    <tr class="border-b border-gray-700 table-row">
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($cliente['nome_cliente']); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($cliente['email_cliente'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($cliente['telefone_cliente'] ?: '-'); ?></td>
                                        <td class="py-3 px-4 text-xs"><?php echo htmlspecialchars($cliente['nome_empresa_fantasia'] ?: ($cliente['nome_empresa_razao'] ?: '-')); ?></td>
                                        <td class="py-3 px-4 text-xs text-center">
                                            <?php if (!empty($cliente['usuario_associado_id'])): ?>
                                                <i class="fas fa-check-circle text-green-400 text-lg" title="Possui acesso ao portal"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-red-400 text-lg" title="Não possui acesso ao portal"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-gray-400"><?php echo $cliente['data_cadastro_fmt']; ?></td>
                                        <td class="py-3 px-4 text-xs">
                                            <a href="clientes.php?acao=editar&id=<?php echo $cliente['id']; ?>" class="text-yellow-400 hover:text-yellow-300 mr-3" title="Editar"><i class="fas fa-edit"></i></a>
                                            <a href="clientes.php?acao=excluir&id=<?php echo $cliente['id']; ?>" class="text-red-400 hover:text-red-300" onclick="return confirm('Tem certeza que deseja excluir este cliente? Esta ação não pode ser desfeita e pode afetar licenças vinculadas.');" title="Excluir"><i class="fas fa-trash"></i></a>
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
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> clientes)
                    </div>
                    <div class="flex items-center space-x-1 flex-wrap">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="clientes.php" class="inline">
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
                                <form method="post" action="clientes.php" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listagem_acao" value="paginacao">
                                    <input type="hidden" name="pagina" value="<?php echo (int) $i; ?>">
                                    <button type="submit" class="glass-light text-gray-300 hover:bg-gray-700 px-3 py-1 rounded-lg font-medium transition"><?php echo $i; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="clientes.php" class="inline">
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

            <!-- Modal para Adicionar/Editar Cliente -->
            <div id="clientModalOverlay" class="fixed inset-0 bg-black bg-opacity-75 hidden z-40 modal-overlay"></div>
            <div id="clientModal" class="fixed inset-0 flex items-center justify-center hidden z-50 p-4 modal-container">
                <div class="bg-primary-light glass w-full max-w-3xl rounded-lg shadow-xl max-h-[90vh] flex flex-col">
                    <div class="flex justify-between items-center p-6 border-b border-gray-700">
                        <h3 id="clientModalTitle" class="text-xl font-bold text-white"><?php echo $edit_mode ? 'Editar Cliente' : 'Adicionar Novo Cliente'; ?></h3>
                        <button id="closeClientModal" type="button" class="text-gray-400 hover:text-white text-2xl">&times;</button>
                    </div>
                    <form id="clientForm" action="clientes.php" method="POST" class="p-6 overflow-y-auto modal-body-scrollable flex-grow">
                        <input type="hidden" name="acao" id="formAcaoClient" value="<?php echo $edit_mode ? 'editar' : 'adicionar'; ?>">
                        <?php if ($edit_mode && $cliente_para_editar): ?>
                            <input type="hidden" name="id_cliente" id="formIdClient" value="<?php echo htmlspecialchars($cliente_para_editar['id']); ?>">
                        <?php else: ?>
                             <input type="hidden" name="id_cliente" id="formIdClient" value="">
                        <?php endif; ?>

                        <h4 class="text-lg font-semibold text-white mb-3">Dados do Cliente</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-400 mb-2" for="nome_cliente_modal">Nome do Cliente <span class="text-red-500">*</span></label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="nome_cliente_modal" name="nome_cliente" type="text" value="<?php echo htmlspecialchars($cliente_para_editar['nome_cliente'] ?? ''); ?>" required>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="email_cliente_modal">E-mail de Contato</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="email_cliente_modal" name="email_cliente" type="email" value="<?php echo htmlspecialchars($cliente_para_editar['email_cliente'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="telefone_cliente_modal">Telefone de Contato</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="telefone_cliente_modal" name="telefone_cliente" type="text" value="<?php echo htmlspecialchars($cliente_para_editar['telefone_cliente'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="empresa_id_modal">Empresa (Opcional)</label>
                                <select id="empresa_id_modal" name="empresa_id" class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300">
                                    <option value="" class="bg-gray-800">Nenhuma</option>
                                    <?php foreach ($empresas_disponiveis as $empresa): ?>
                                        <option value="<?php echo $empresa['id']; ?>" <?php echo (isset($cliente_para_editar['empresa_id']) && $cliente_para_editar['empresa_id'] == $empresa['id']) ? 'selected' : ''; ?> class="bg-gray-800">
                                            <?php echo htmlspecialchars($empresa['nome_fantasia'] ?: $empresa['razao_social']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-400 mb-2" for="observacoes_modal">Observações (Cliente)</label>
                                <textarea class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="observacoes_modal" name="observacoes" rows="3"><?php echo htmlspecialchars($cliente_para_editar['observacoes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Seção de Acesso ao Sistema -->
                        <div class="mt-6 pt-6 border-t border-gray-700">
                            <h4 class="text-lg font-semibold text-white mb-3">Acesso ao Portal do Cliente</h4>
                            <div class="mb-4">
                                <label class="flex items-center text-gray-300">
                                    <input type="checkbox" id="gerenciar_acesso_modal" name="gerenciar_acesso" value="1" class="form-checkbox h-5 w-5 text-yellow-500 rounded focus:ring-yellow-500 focus:ring-opacity-50" onchange="toggleAcessoFields()"
                                        <?php echo ($edit_mode && !empty($cliente_para_editar['usuario_id_associado'])) ? 'checked' : ''; ?>>
                                    <span class="ml-2">Gerenciar Acesso ao Sistema para este Cliente</span>
                                </label>
                            </div>

                            <div id="acesso_fields_container" class="<?php echo ($edit_mode && !empty($cliente_para_editar['usuario_id_associado'])) ? '' : 'hidden'; ?> grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-gray-400 mb-2" for="login_nome_usuario_modal">Nome de Usuário (Login) <span class="text-red-500">*</span></label>
                                    <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="login_nome_usuario_modal" name="login_nome_usuario" type="text" value="<?php echo htmlspecialchars($cliente_para_editar['login_nome_usuario'] ?? ''); ?>">
                                </div>
                                <div>
                                    <label class="block text-gray-400 mb-2" for="login_email_modal">E-mail de Login <span class="text-red-500">*</span></label>
                                    <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="login_email_modal" name="login_email" type="email" value="<?php echo htmlspecialchars($cliente_para_editar['login_email_usuario'] ?? ($cliente_para_editar['email_cliente'] ?? '')); ?>">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-gray-400 mb-2" for="login_senha_modal">Senha de Login <span id="senha_obrigatoria_text" class="text-red-500"><?php echo ($edit_mode && !empty($cliente_para_editar['usuario_id_associado'])) ? '(Opcional, preencha para alterar)' : '*'; ?></span></label>
                                    <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none text-gray-300" id="login_senha_modal" name="login_senha" type="password" placeholder="<?php echo ($edit_mode && !empty($cliente_para_editar['usuario_id_associado'])) ? 'Deixe em branco para não alterar' : 'Mínimo 6 caracteres'; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 pt-6 border-t border-gray-700 flex items-center justify-end space-x-3">
                            <button type="button" id="cancelClientModal" class="glass-light hover:bg-gray-700 text-gray-300 font-medium py-2 px-4 rounded-lg transition">
                                Cancelar
                            </button>
                            <button id="submitClientFormButton" class="bg-gradient-to-r from-yellow-500 to-orange-500 text-black px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas <?php echo $edit_mode ? 'fa-save' : 'fa-user-plus'; ?> mr-2"></i>
                                <?php echo $edit_mode ? 'Atualizar Cliente' : 'Adicionar Cliente'; ?>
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

<script>
// Função para controlar a visibilidade dos campos de acesso
function toggleAcessoFields() {
    const checkbox = document.getElementById('gerenciar_acesso_modal');
    const container = document.getElementById('acesso_fields_container');
    const nomeUsuarioInput = document.getElementById('login_nome_usuario_modal');
    const emailLoginInput = document.getElementById('login_email_modal');
    const senhaLoginInput = document.getElementById('login_senha_modal');
    const senhaObrigatoriaText = document.getElementById('senha_obrigatoria_text');
    
    const isEditModeComUsuario = <?php echo ($edit_mode && !empty($cliente_para_editar['usuario_id_associado'])) ? 'true' : 'false'; ?>;

    if (checkbox.checked) {
        container.classList.remove('hidden');
        nomeUsuarioInput.required = true;
        emailLoginInput.required = true;
        senhaLoginInput.required = !isEditModeComUsuario; 
        senhaObrigatoriaText.textContent = isEditModeComUsuario ? '(Opcional, preencha para alterar)' : '*';
        senhaLoginInput.placeholder = isEditModeComUsuario ? 'Deixe em branco para não alterar' : 'Mínimo 6 caracteres';
    } else {
        container.classList.add('hidden');
        nomeUsuarioInput.required = false;
        emailLoginInput.required = false;
        senhaLoginInput.required = false;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const addClientButton = document.getElementById('addClientButton');
    const clientModalOverlay = document.getElementById('clientModalOverlay');
    const clientModal = document.getElementById('clientModal');
    const closeClientModal = document.getElementById('closeClientModal');
    const cancelClientModal = document.getElementById('cancelClientModal');
    const clientForm = document.getElementById('clientForm');
    const clientModalTitle = document.getElementById('clientModalTitle');
    const formAcaoClient = document.getElementById('formAcaoClient');
    const formIdClient = document.getElementById('formIdClient');
    const submitClientFormButton = document.getElementById('submitClientFormButton');
    
    const gerenciarAcessoCheckbox = document.getElementById('gerenciar_acesso_modal');
    if(gerenciarAcessoCheckbox) {
        gerenciarAcessoCheckbox.addEventListener('change', toggleAcessoFields);
    }

    function openClientModal(mode = 'add', clientData = null) {
        clientForm.reset(); 
        if (mode === 'add') {
            clientModalTitle.textContent = 'Adicionar Novo Cliente';
            formAcaoClient.value = 'adicionar';
            formIdClient.value = '';
            submitClientFormButton.innerHTML = '<i class="fas fa-user-plus mr-2"></i> Adicionar Cliente';
            document.getElementById('gerenciar_acesso_modal').checked = false;
        } else if (mode === 'edit' && clientData) {
            clientModalTitle.textContent = 'Editar Cliente';
            formAcaoClient.value = 'editar';
            formIdClient.value = clientData.id;
            document.getElementById('nome_cliente_modal').value = clientData.nome_cliente || '';
            document.getElementById('email_cliente_modal').value = clientData.email_cliente || '';
            document.getElementById('telefone_cliente_modal').value = clientData.telefone_cliente || '';
            document.getElementById('empresa_id_modal').value = clientData.empresa_id || '';
            document.getElementById('observacoes_modal').value = clientData.observacoes || '';

            if (clientData.usuario_id_associado) {
                document.getElementById('gerenciar_acesso_modal').checked = true;
                document.getElementById('login_nome_usuario_modal').value = clientData.login_nome_usuario || '';
                document.getElementById('login_email_modal').value = clientData.login_email_usuario || clientData.email_cliente || '';
            } else {
                 document.getElementById('gerenciar_acesso_modal').checked = false;
            }
            submitClientFormButton.innerHTML = '<i class="fas fa-save mr-2"></i> Atualizar Cliente';
        }
        toggleAcessoFields(); 
        clientModalOverlay.classList.remove('hidden');
        clientModal.classList.remove('hidden');
        void clientModal.offsetWidth;
        clientModal.classList.add('modal-active');
    }

    function closeTheClientModal() {
        clientModal.classList.remove('modal-active');
        setTimeout(() => {
            clientModalOverlay.classList.add('hidden');
            clientModal.classList.add('hidden');
        }, 300); 
    }

    if (addClientButton) {
        addClientButton.addEventListener('click', () => openClientModal('add'));
    }
    if (closeClientModal) {
        closeClientModal.addEventListener('click', closeTheClientModal);
    }
    if (cancelClientModal) {
        cancelClientModal.addEventListener('click', closeTheClientModal);
    }
    if (clientModalOverlay) {
        clientModalOverlay.addEventListener('click', closeTheClientModal);
    }
    
    <?php if ($edit_mode && $cliente_para_editar): ?>
    openClientModal('edit', <?php echo json_encode($cliente_para_editar, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>);
    <?php endif; ?>

});
</script>
