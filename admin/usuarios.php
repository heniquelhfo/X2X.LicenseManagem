<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/functions.php'; // Agora este arquivo deve existir
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';

require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/list_filter_session.php';

$LIST_FILTERS_PAGE_ID = 'admin_usuarios';
$LIST_FILTERS_DEFAULTS = ['pagina' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listagem_acao']) && $_POST['listagem_acao'] === 'paginacao') {
    if (!csrf_validate()) {
        $_SESSION['feedback_message'] = 'Token de segurança inválido. Recarregue a página e tente novamente.';
        $_SESSION['feedback_type'] = 'error';
        header('Location: usuarios.php');
        exit;
    }
    $p = isset($_POST['pagina']) ? (int) $_POST['pagina'] : 1;
    if ($p < 1) {
        $p = 1;
    }
    list_filter_session_set($LIST_FILTERS_PAGE_ID, ['pagina' => $p], $LIST_FILTERS_DEFAULTS);
    header('Location: usuarios.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['pagina'])) {
    $p = max(1, (int) $_GET['pagina']);
    list_filter_session_set($LIST_FILTERS_PAGE_ID, ['pagina' => $p], $LIST_FILTERS_DEFAULTS);
    header('Location: usuarios.php');
    exit;
}

$_usu_fs = list_filter_session_get($LIST_FILTERS_PAGE_ID, $LIST_FILTERS_DEFAULTS);

if (!is_admin_logged_in()) {
    // $project_base_url é definido em admin_header.php, que é incluído depois.
    // Para este redirecionamento, vamos calcular o base_url localmente.
    $protocol_redirect = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host_redirect = $_SERVER['HTTP_HOST'] ?? 'localhost'; // Adicionado fallback para CLI ou ambientes sem HTTP_HOST
    $base_project_path_redirect = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    if ($base_project_path_redirect === '/' || $base_project_path_redirect === '\\') {
        $base_project_path_redirect = '';
    }
    header("Location: " . $protocol_redirect . $host_redirect . $base_project_path_redirect . "/login.php");
    exit;
}

$mensagem_feedback = $_SESSION['feedback_message'] ?? null;
$tipo_feedback = $_SESSION['feedback_type'] ?? null;
unset($_SESSION['feedback_message'], $_SESSION['feedback_type']);

$acao = $_POST['acao'] ?? $_GET['acao'] ?? '';
$usuario_id = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Buscar todos os clientes para o dropdown
$clientes_para_dropdown = [];
try {
    $stmt_clientes = $pdo->query("SELECT id, nome_cliente FROM clientes ORDER BY nome_cliente ASC");
    $clientes_para_dropdown = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Não definir $mensagem_feedback aqui diretamente, pois pode ser sobrescrito
    // Apenas logar ou tratar de forma que não impeça o carregamento da página,
    // mas é bom ter um feedback se a lista de clientes for crucial.
    error_log("Erro ao carregar lista de clientes para dropdown: " . $e->getMessage());
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_usuario = trim($_POST['nome_usuario'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nome_completo = trim($_POST['nome_completo'] ?? '');
    $senha = $_POST['senha'] ?? ''; // Senha só é obrigatória na criação ou se fornecida na edição
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    $tipo_usuario = $_POST['tipo_usuario'] ?? 'admin'; // Padrão para admin se não enviado
    $cliente_id_associado_input = $_POST['cliente_id_associado'] ?? null; // Recebe como string
    
    // Converte para int ou null
    $cliente_id_associado = (!empty($cliente_id_associado_input) && is_numeric($cliente_id_associado_input)) ? (int)$cliente_id_associado_input : null;


    if ($acao === 'adicionar_usuario') {
        if (empty($nome_usuario) || empty($email) || empty($senha) || empty($tipo_usuario)) {
            $_SESSION['feedback_message'] = 'Todos os campos obrigatórios (Nome de Usuário, E-mail, Senha, Tipo) devem ser preenchidos.';
            $_SESSION['feedback_type'] = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['feedback_message'] = 'Formato de e-mail inválido.';
            $_SESSION['feedback_type'] = 'error';
        } elseif (strlen($senha) < 6) {
            $_SESSION['feedback_message'] = 'A senha deve ter pelo menos 6 caracteres.';
            $_SESSION['feedback_type'] = 'error';
        } elseif ($tipo_usuario === 'cliente' && $cliente_id_associado === null) { // Verifica se é null após a conversão
            $_SESSION['feedback_message'] = 'Para usuários do tipo "Cliente", um cliente deve ser associado.';
            $_SESSION['feedback_type'] = 'error';
        } else {
            try {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $sql = "INSERT INTO usuarios (nome_usuario, email, nome_completo, senha_hash, tipo_usuario, cliente_id_associado, ativo, data_criacao, data_atualizacao) 
                        VALUES (:nome_usuario, :email, :nome_completo, :senha_hash, :tipo_usuario, :cliente_id_associado, :ativo, NOW(), NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'nome_usuario' => $nome_usuario,
                    'email' => $email,
                    'nome_completo' => $nome_completo,
                    'senha_hash' => $senha_hash,
                    'tipo_usuario' => $tipo_usuario,
                    'cliente_id_associado' => ($tipo_usuario === 'cliente' ? $cliente_id_associado : null),
                    'ativo' => $ativo
                ]);
                $novo_usuario_id = $pdo->lastInsertId();
                registrar_log_admin($pdo, "Criação de Usuário: " . $nome_usuario, "Usuario", $novo_usuario_id, $_POST);
                $_SESSION['feedback_message'] = 'Usuário adicionado com sucesso!';
                $_SESSION['feedback_type'] = 'success';
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) { // Código de erro para entrada duplicada
                    $_SESSION['feedback_message'] = 'Erro: Nome de usuário ou e-mail já existe.';
                } else {
                    $_SESSION['feedback_message'] = 'Erro ao adicionar usuário: ' . $e->getMessage();
                }
                $_SESSION['feedback_type'] = 'error';
            }
        }
    } elseif ($acao === 'editar_usuario' && $usuario_id) {
        if (empty($nome_usuario) || empty($email) || empty($tipo_usuario)) {
            $_SESSION['feedback_message'] = 'Nome de Usuário, E-mail e Tipo são obrigatórios.';
            $_SESSION['feedback_type'] = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['feedback_message'] = 'Formato de e-mail inválido.';
            $_SESSION['feedback_type'] = 'error';
        } elseif ($tipo_usuario === 'cliente' && $cliente_id_associado === null) { // Verifica se é null após a conversão
            $_SESSION['feedback_message'] = 'Para usuários do tipo "Cliente", um cliente deve ser associado.';
            $_SESSION['feedback_type'] = 'error';
        } else {
            try {
                $dados_antigos_stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
                $dados_antigos_stmt->execute(['id' => $usuario_id]);
                $dados_antigos = $dados_antigos_stmt->fetch(PDO::FETCH_ASSOC);


                if (!empty($senha)) {
                    if (strlen($senha) < 6) {
                         $_SESSION['feedback_message'] = 'A nova senha deve ter pelo menos 6 caracteres.';
                         $_SESSION['feedback_type'] = 'error';
                         header("Location: usuarios.php"); exit;
                    }
                    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET nome_usuario = :nome_usuario, email = :email, nome_completo = :nome_completo, senha_hash = :senha_hash, tipo_usuario = :tipo_usuario, cliente_id_associado = :cliente_id_associado, ativo = :ativo, data_atualizacao = NOW() WHERE id = :id";
                    $params = [
                        'nome_usuario' => $nome_usuario,
                        'email' => $email,
                        'nome_completo' => $nome_completo,
                        'senha_hash' => $senha_hash,
                        'tipo_usuario' => $tipo_usuario,
                        'cliente_id_associado' => ($tipo_usuario === 'cliente' ? $cliente_id_associado : null),
                        'ativo' => $ativo,
                        'id' => $usuario_id
                    ];
                } else {
                    $sql = "UPDATE usuarios SET nome_usuario = :nome_usuario, email = :email, nome_completo = :nome_completo, tipo_usuario = :tipo_usuario, cliente_id_associado = :cliente_id_associado, ativo = :ativo, data_atualizacao = NOW() WHERE id = :id";
                    $params = [
                        'nome_usuario' => $nome_usuario,
                        'email' => $email,
                        'nome_completo' => $nome_completo,
                        'tipo_usuario' => $tipo_usuario,
                        'cliente_id_associado' => ($tipo_usuario === 'cliente' ? $cliente_id_associado : null),
                        'ativo' => $ativo,
                        'id' => $usuario_id
                    ];
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                $dados_novos_stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
                $dados_novos_stmt->execute(['id' => $usuario_id]);
                $dados_novos = $dados_novos_stmt->fetch(PDO::FETCH_ASSOC);
                registrar_log_admin($pdo, "Edição de Usuário: " . $nome_usuario, "Usuario", $usuario_id, ['dados_antigos' => $dados_antigos, 'dados_novos' => $dados_novos]);

                $_SESSION['feedback_message'] = 'Usuário atualizado com sucesso!';
                $_SESSION['feedback_type'] = 'success';
            } catch (PDOException $e) {
                 if ($e->errorInfo[1] == 1062) {
                    $_SESSION['feedback_message'] = 'Erro: Nome de usuário ou e-mail já existe para outro usuário.';
                } else {
                    $_SESSION['feedback_message'] = 'Erro ao atualizar usuário: ' . $e->getMessage();
                }
                $_SESSION['feedback_type'] = 'error';
            }
        }
    } elseif ($acao === 'excluir_usuario' && $usuario_id) {
        // Não permitir excluir o próprio usuário logado
        if ($usuario_id == $_SESSION['usuario_id']) {
            $_SESSION['feedback_message'] = 'Você não pode excluir seu próprio usuário.';
            $_SESSION['feedback_type'] = 'error';
        } else {
            try {
                $dados_excluidos_stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
                $dados_excluidos_stmt->execute(['id' => $usuario_id]);
                $dados_excluidos = $dados_excluidos_stmt->fetch(PDO::FETCH_ASSOC);

                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
                $stmt->execute(['id' => $usuario_id]);
                registrar_log_admin($pdo, "Exclusão de Usuário: " . ($dados_excluidos['nome_usuario'] ?? 'ID ' . $usuario_id), "Usuario", $usuario_id, ['dados_excluidos' => $dados_excluidos]);
                $_SESSION['feedback_message'] = 'Usuário excluído com sucesso!';
                $_SESSION['feedback_type'] = 'success';
            } catch (PDOException $e) {
                $_SESSION['feedback_message'] = 'Erro ao excluir usuário: ' . $e->getMessage();
                $_SESSION['feedback_type'] = 'error';
            }
        }
    }
    header("Location: usuarios.php");
    exit;
}

// Configurações de Paginação
$limite_por_pagina = 10;
$pagina_atual = max(1, (int) $_usu_fs['pagina']);
$offset = ($pagina_atual - 1) * $limite_por_pagina;

// Contar total de usuários
$total_registros_stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
$total_registros = $total_registros_stmt->fetchColumn();
$total_paginas = ceil($total_registros / $limite_por_pagina);

// Buscar usuários para a página atual
$sql_usuarios = "SELECT u.*, c.nome_cliente 
                     FROM usuarios u 
                     LEFT JOIN clientes c ON u.cliente_id_associado = c.id
                     ORDER BY u.nome_completo ASC, u.nome_usuario ASC
                     LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql_usuarios);
$stmt->bindValue(':limit', $limite_por_pagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Gerenciar Usuários';
require_once __DIR__ . '/../includes/admin_header.php'; // $project_base_url é definido aqui
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">


    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">

        <div class="flex items-center">
            <button onclick="abrirModalUsuario()" class="bg-accent-green hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition duration-150 ease-in-out">
                <i class="fas fa-plus-circle mr-2"></i>Adicionar Usuário
            </button>
        </div>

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

            <div class="glass p-2 sm:p-4 md:p-6 rounded-lg shadow-xl">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-primary-light">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Nome Completo</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Usuário</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">E-mail</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Tipo</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Cliente Associado</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-primary-dark divide-y divide-gray-700">
                            <?php foreach ($usuarios as $usuario): ?>
                            <tr class="hover:bg-primary-lighter transition-colors duration-150">
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-200"><?php echo htmlspecialchars($usuario['nome_completo'] ?: '-'); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-300"><?php echo htmlspecialchars($usuario['nome_usuario']); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-300"><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-300"><?php echo ucfirst(htmlspecialchars($usuario['tipo_usuario'])); ?></td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-300">
                                    <?php echo $usuario['tipo_usuario'] === 'cliente' && $usuario['nome_cliente'] ? htmlspecialchars($usuario['nome_cliente']) : 'N/A'; ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $usuario['ativo'] ? 'bg-green-600 text-green-100' : 'bg-red-600 text-red-100'; ?>">
                                        <?php echo $usuario['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm font-medium">
                                    <button onclick="editarUsuario(<?php echo htmlspecialchars(json_encode($usuario), ENT_QUOTES, 'UTF-8'); ?>)" class="text-accent-blue hover:text-blue-400 mr-3" title="Editar Usuário">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): // Não permitir excluir o próprio usuário ?>
                                    <button onclick="confirmarExclusao(<?php echo $usuario['id']; ?>, '<?php echo htmlspecialchars(addslashes($usuario['nome_usuario'])); ?>')" class="text-accent-red hover:text-red-400" title="Excluir Usuário">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="7" class="px-4 py-4 text-center text-sm text-gray-400">Nenhum usuário encontrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Paginação -->
                <?php if ($total_paginas > 1): ?>
                <div class="px-5 py-5 bg-primary-light border-t border-gray-700 flex flex-col xs:flex-row items-center xs:justify-between">
                    <span class="text-xs xs:text-sm text-gray-300">
                        Página <?php echo $pagina_atual; ?> de <?php echo $total_paginas; ?> (Total de <?php echo $total_registros; ?> usuários)
                    </span>
                    <div class="inline-flex mt-2 xs:mt-0">
                        <?php if ($pagina_atual > 1): ?>
                            <form method="post" action="usuarios.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual - 1); ?>">
                                <button type="submit" class="text-sm glass-light hover:bg-gray-700 text-gray-300 font-semibold py-2 px-4 rounded-l-lg transition">Anterior</button>
                            </form>
                        <?php else: ?>
                            <span class="text-sm glass-light text-gray-500 font-semibold py-2 px-4 rounded-l-lg cursor-not-allowed">Anterior</span>
                        <?php endif; ?>
                        <?php if ($pagina_atual < $total_paginas): ?>
                            <form method="post" action="usuarios.php" class="inline">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="listagem_acao" value="paginacao">
                                <input type="hidden" name="pagina" value="<?php echo (int) ($pagina_atual + 1); ?>">
                                <button type="submit" class="text-sm glass-light hover:bg-gray-700 text-gray-300 font-semibold py-2 px-4 rounded-r-lg transition">Próxima</button>
                            </form>
                        <?php else: ?>
                            <span class="text-sm glass-light text-gray-500 font-semibold py-2 px-4 rounded-r-lg cursor-not-allowed">Próxima</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal Adicionar/Editar Usuário -->
<div id="usuarioModal" class="fixed inset-0 bg-black bg-opacity-70 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-5 border w-full max-w-2xl shadow-lg rounded-xl bg-primary-light transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="usuarioModalContent">
        <button onclick="fecharModalUsuario()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-200">
            <i class="fas fa-times fa-lg"></i>
        </button>
        <h3 class="text-2xl font-semibold text-white mb-6" id="modalUsuarioTitle">Adicionar Novo Usuário</h3>
        <form id="formUsuario" action="usuarios.php" method="POST">
            <input type="hidden" name="acao" id="acaoUsuario" value="adicionar_usuario">
            <input type="hidden" name="usuario_id" id="usuario_id_modal">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                <div>
                    <label for="nome_usuario_modal" class="block text-sm font-medium text-gray-300 mb-1">Nome de Usuário <span class="text-red-500">*</span></label>
                    <input type="text" name="nome_usuario" id="nome_usuario_modal" class="input-field glass-input w-full" required>
                </div>
                <div>
                    <label for="email_modal" class="block text-sm font-medium text-gray-300 mb-1">E-mail <span class="text-red-500">*</span></label>
                    <input type="email" name="email" id="email_modal" class="input-field glass-input w-full" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="nome_completo_modal" class="block text-sm font-medium text-gray-300 mb-1">Nome Completo</label>
                <input type="text" name="nome_completo" id="nome_completo_modal" class="input-field glass-input w-full">
            </div>

            <div class="mb-4">
                <label for="senha_modal" class="block text-sm font-medium text-gray-300 mb-1">Senha <span id="senha_obrigatoria_span" class="text-red-500">*</span></label>
                <input type="password" name="senha" id="senha_modal" class="input-field glass-input w-full" placeholder="Deixe em branco para não alterar (na edição)">
                <p class="text-xs text-gray-400 mt-1">Mínimo 6 caracteres. Obrigatório ao adicionar.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                <div>
                    <label for="tipo_usuario_modal" class="block text-sm font-medium text-gray-300 mb-1">Tipo de Usuário <span class="text-red-500">*</span></label>
                    <select name="tipo_usuario" id="tipo_usuario_modal" class="input-field glass-input w-full" required onchange="toggleClienteAssociado()">
                        <option value="admin">Administrador</option>
                        <option value="cliente">Cliente</option>
                    </select>
                </div>
                <div id="cliente_associado_div" class="hidden">
                    <label for="cliente_id_associado_modal" class="block text-sm font-medium text-gray-300 mb-1">Cliente Associado <span id="cliente_obrigatorio_span" class="text-red-500 hidden">*</span></label>
                    <select name="cliente_id_associado" id="cliente_id_associado_modal" class="input-field glass-input w-full">
                        <option value="">Selecione um cliente...</option>
                        <?php foreach ($clientes_para_dropdown as $cliente_opt): ?>
                            <option value="<?php echo $cliente_opt['id']; ?>"><?php echo htmlspecialchars($cliente_opt['nome_cliente']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-6">
                <label class="flex items-center text-gray-300">
                    <input type="checkbox" name="ativo" id="ativo_modal" value="1" class="form-checkbox h-5 w-5 text-accent-yellow rounded focus:ring-accent-yellow focus:ring-opacity-50">
                    <span class="ml-2">Usuário Ativo</span>
                </label>
            </div>

            <div class="flex justify-end space-x-3">
                <button type="button" onclick="fecharModalUsuario()" class="btn-secondary">Cancelar</button>
                <button type="submit" id="btnSalvarUsuario" class="btn-primary">
                    <i class="fas fa-save mr-2"></i>Salvar Usuário
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div id="confirmacaoExclusaoModal" class="fixed inset-0 bg-black bg-opacity-70 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-5 border w-full max-w-md shadow-lg rounded-xl bg-primary-light transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="confirmacaoExclusaoModalContent">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-700">
                <i class="fas fa-exclamation-triangle fa-2x text-white"></i>
            </div>
            <h3 class="text-xl font-medium text-white mt-5 mb-2">Confirmar Exclusão</h3>
            <p class="text-sm text-gray-300 mb-6">
                Tem certeza que deseja excluir o usuário <strong id="nomeUsuarioExcluir" class="font-semibold"></strong>? Esta ação não pode ser desfeita.
            </p>
            <form id="formExcluirUsuario" action="usuarios.php" method="POST">
                <input type="hidden" name="acao" value="excluir_usuario">
                <input type="hidden" name="usuario_id" id="usuarioIdExcluir">
                <div class="flex justify-center space-x-4">
                    <button type="button" onclick="fecharModalExclusao()" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-danger">
                        <i class="fas fa-trash-alt mr-2"></i>Excluir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
<script>
    const usuarioModal = document.getElementById('usuarioModal');
    const usuarioModalContent = document.getElementById('usuarioModalContent');
    const modalUsuarioTitle = document.getElementById('modalUsuarioTitle');
    const formUsuario = document.getElementById('formUsuario');
    const acaoUsuario = document.getElementById('acaoUsuario');
    const usuarioIdModal = document.getElementById('usuario_id_modal');
    const nomeUsuarioModal = document.getElementById('nome_usuario_modal');
    const emailModal = document.getElementById('email_modal');
    const nomeCompletoModal = document.getElementById('nome_completo_modal');
    const senhaModal = document.getElementById('senha_modal');
    const senhaObrigatoriaSpan = document.getElementById('senha_obrigatoria_span');
    const ativoModal = document.getElementById('ativo_modal');
    const tipoUsuarioModal = document.getElementById('tipo_usuario_modal');
    const clienteAssociadoDiv = document.getElementById('cliente_associado_div');
    const clienteIdAssociadoModal = document.getElementById('cliente_id_associado_modal');
    const clienteObrigatorioSpan = document.getElementById('cliente_obrigatorio_span');

    const confirmacaoExclusaoModal = document.getElementById('confirmacaoExclusaoModal');
    const confirmacaoExclusaoModalContent = document.getElementById('confirmacaoExclusaoModalContent');
    const nomeUsuarioExcluir = document.getElementById('nomeUsuarioExcluir');
    const usuarioIdExcluir = document.getElementById('usuarioIdExcluir');

    function toggleClienteAssociado() {
        if (tipoUsuarioModal.value === 'cliente') {
            clienteAssociadoDiv.classList.remove('hidden');
            clienteIdAssociadoModal.required = true;
            clienteObrigatorioSpan.classList.remove('hidden');
        } else {
            clienteAssociadoDiv.classList.add('hidden');
            clienteIdAssociadoModal.required = false;
            clienteIdAssociadoModal.value = ''; // Limpa o valor se mudar para admin
            clienteObrigatorioSpan.classList.add('hidden');
        }
    }

    function abrirModalUsuario() {
        formUsuario.reset();
        acaoUsuario.value = 'adicionar_usuario';
        usuarioIdModal.value = '';
        modalUsuarioTitle.textContent = 'Adicionar Novo Usuário';
        senhaModal.placeholder = 'Mínimo 6 caracteres';
        senhaModal.required = true;
        senhaObrigatoriaSpan.classList.remove('hidden');
        ativoModal.checked = true; // Padrão para novo usuário
        tipoUsuarioModal.value = 'admin'; // Padrão para novo usuário
        toggleClienteAssociado(); // Ajusta visibilidade inicial
        usuarioModal.classList.remove('hidden');
        // Forçar reflow para a transição funcionar
        void usuarioModalContent.offsetWidth;
        usuarioModalContent.classList.remove('scale-95', 'opacity-0');
        usuarioModalContent.classList.add('scale-100', 'opacity-100');
    }

    function fecharModalUsuario() {
        usuarioModalContent.classList.remove('scale-100', 'opacity-100');
        usuarioModalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            usuarioModal.classList.add('hidden');
        }, 300); // Tempo da transição
    }

    function editarUsuario(usuario) {
        formUsuario.reset();
        acaoUsuario.value = 'editar_usuario';
        usuarioIdModal.value = usuario.id;
        modalUsuarioTitle.textContent = 'Editar Usuário: ' + usuario.nome_usuario;
        nomeUsuarioModal.value = usuario.nome_usuario;
        emailModal.value = usuario.email;
        nomeCompletoModal.value = usuario.nome_completo || '';
        senhaModal.placeholder = 'Deixe em branco para não alterar';
        senhaModal.required = false;
        senhaObrigatoriaSpan.classList.add('hidden');
        ativoModal.checked = parseInt(usuario.ativo) === 1;
        tipoUsuarioModal.value = usuario.tipo_usuario;
        clienteIdAssociadoModal.value = usuario.cliente_id_associado || '';
        toggleClienteAssociado(); // Ajusta visibilidade e required
        
        usuarioModal.classList.remove('hidden');
        void usuarioModalContent.offsetWidth;
        usuarioModalContent.classList.remove('scale-95', 'opacity-0');
        usuarioModalContent.classList.add('scale-100', 'opacity-100');
    }

    function confirmarExclusao(id, nome) {
        nomeUsuarioExcluir.textContent = nome;
        usuarioIdExcluir.value = id;
        confirmacaoExclusaoModal.classList.remove('hidden');
        void confirmacaoExclusaoModalContent.offsetWidth;
        confirmacaoExclusaoModalContent.classList.remove('scale-95', 'opacity-0');
        confirmacaoExclusaoModalContent.classList.add('scale-100', 'opacity-100');
    }

    function fecharModalExclusao() {
        confirmacaoExclusaoModalContent.classList.remove('scale-100', 'opacity-100');
        confirmacaoExclusaoModalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            confirmacaoExclusaoModal.classList.add('hidden');
        }, 300);
    }

    // Fechar modal ao clicar fora
    usuarioModal.addEventListener('click', function(event) {
        if (event.target === usuarioModal) {
            fecharModalUsuario();
        }
    });
    confirmacaoExclusaoModal.addEventListener('click', function(event) {
        if (event.target === confirmacaoExclusaoModal) {
            fecharModalExclusao();
        }
    });

    // Fechar modal com a tecla ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (usuarioModal && !usuarioModal.classList.contains('hidden')) { // Adicionado check para null
                fecharModalUsuario();
            }
            if (confirmacaoExclusaoModal && !confirmacaoExclusaoModal.classList.contains('hidden')) { // Adicionado check para null
                fecharModalExclusao();
            }
        }
    });

    // Chamar toggleClienteAssociado na carga inicial caso o modal seja pré-preenchido por erro de backend
    // (embora com redirecionamento, isso seja menos provável)
    if (tipoUsuarioModal && tipoUsuarioModal.value) { // Adicionado check para null
        toggleClienteAssociado();
    }
</script>
