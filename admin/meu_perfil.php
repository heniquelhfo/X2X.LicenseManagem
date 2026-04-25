<?php
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';

    // A verificação de login e tipo de usuário é feita no admin_header.php
    // $project_base_url é definido no admin_header.php

$usuario_id_logado = $_SESSION['usuario_id'];
$mensagem_feedback_dados = '';
$tipo_feedback_dados = '';
$mensagem_feedback_senha = '';
$tipo_feedback_senha = '';

// Buscar dados do usuário logado
$stmt_user = $pdo->prepare("SELECT nome_usuario, email, nome_completo FROM usuarios WHERE id = :id");
$stmt_user->execute(['id' => $usuario_id_logado]);
$usuario_logado = $stmt_user->fetch(PDO::FETCH_ASSOC);

if (!$usuario_logado) {
    // Algo muito errado se o usuário da sessão não for encontrado
    session_destroy();
    // Recalcular $project_base_url para o redirecionamento aqui também
    $protocol_local_err = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host_local_err = $_SERVER['HTTP_HOST'];
    $base_project_path_local_err = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
     if ($base_project_path_local_err === '/' || $base_project_path_local_err === '\\') {
        $base_project_path_local_err = '';
    }
    header("Location: " . $protocol_local_err . $host_local_err . $base_project_path_local_err . "/login.php?erro=sessao_invalida");
    exit;
}

// Atualizar Dados do Perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atualizar_dados') {
    $novo_email = trim($_POST['email'] ?? '');
    $novo_nome_completo = trim($_POST['nome_completo'] ?? '');

    if (empty($novo_email) || !filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback_dados = "E-mail inválido.";
        $tipo_feedback_dados = 'error';
    } else {
        try {
            $stmt_update_dados = $pdo->prepare("UPDATE usuarios SET email = :email, nome_completo = :nome_completo, data_atualizacao = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt_update_dados->execute(['email' => $novo_email, 'nome_completo' => $novo_nome_completo, 'id' => $usuario_id_logado]);

            if ($stmt_update_dados->rowCount() > 0) {
                registrar_log_admin($pdo, "Atualização de dados do próprio perfil", "Usuario", $usuario_id_logado, ['novos_dados' => ['email' => $novo_email, 'nome_completo' => $novo_nome_completo]]);
                $mensagem_feedback_dados = "Seus dados foram atualizados com sucesso!";
                $tipo_feedback_dados = 'success';
                
                $_SESSION['email_usuario'] = $novo_email; 
                $_SESSION['nome_completo_usuario'] = $novo_nome_completo; // Se você usar nome completo na sessão
                
                $usuario_logado['email'] = $novo_email; 
                $usuario_logado['nome_completo'] = $novo_nome_completo;
            } else {
                $mensagem_feedback_dados = "Nenhuma alteração detectada nos seus dados.";
                $tipo_feedback_dados = 'info';
            }
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) { 
                $mensagem_feedback_dados = "Erro: Este e-mail já está em uso por outro usuário.";
            } else {
                $mensagem_feedback_dados = "Erro ao atualizar seus dados: " . $e->getMessage();
            }
            $tipo_feedback_dados = 'error';
        }
    }
}

// Alterar Senha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'alterar_senha') {
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirmar_nova_senha = $_POST['confirmar_nova_senha'] ?? '';

    if (empty($senha_atual) || empty($nova_senha) || empty($confirmar_nova_senha)) {
        $mensagem_feedback_senha = "Todos os campos de senha são obrigatórios.";
        $tipo_feedback_senha = 'error';
    } elseif (strlen($nova_senha) < 6) {
        $mensagem_feedback_senha = "A nova senha deve ter pelo menos 6 caracteres.";
        $tipo_feedback_senha = 'error';
    } elseif ($nova_senha !== $confirmar_nova_senha) {
        $mensagem_feedback_senha = "A nova senha e a confirmação não coincidem.";
        $tipo_feedback_senha = 'error';
    } else {
        $stmt_check_senha = $pdo->prepare("SELECT senha_hash FROM usuarios WHERE id = :id");
        $stmt_check_senha->execute(['id' => $usuario_id_logado]);
        $hash_senha_atual_db = $stmt_check_senha->fetchColumn();

        if (password_verify($senha_atual, $hash_senha_atual_db)) {
            try {
                $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $stmt_update_senha = $pdo->prepare("UPDATE usuarios SET senha_hash = :nova_senha_hash, data_atualizacao = CURRENT_TIMESTAMP WHERE id = :id");
                $stmt_update_senha->execute(['nova_senha_hash' => $nova_senha_hash, 'id' => $usuario_id_logado]);

                registrar_log_admin($pdo, "Alteração da própria senha", "Usuario", $usuario_id_logado);
                $mensagem_feedback_senha = "Sua senha foi alterada com sucesso!";
                $tipo_feedback_senha = 'success';
            } catch (PDOException $e) {
                $mensagem_feedback_senha = "Erro ao alterar sua senha: " . $e->getMessage();
                $tipo_feedback_senha = 'error';
            }
        } else {
            $mensagem_feedback_senha = "A senha atual informada está incorreta.";
            $tipo_feedback_senha = 'error';
        }
    }
}

$page_title = 'Meu Perfil';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Meu Perfil -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Formulário de Dados do Perfil -->
            <div class="glass p-8 rounded-lg shadow-xl">
                <h2 class="text-xl font-bold text-white mb-6 border-b border-gray-700 pb-3">Meus Dados</h2>
                <?php if ($mensagem_feedback_dados): ?>
                    <div class="mb-4 p-4 rounded-md <?php 
                        if ($tipo_feedback_dados === 'success') echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                        elseif ($tipo_feedback_dados === 'info') echo 'bg-blue-500 bg-opacity-20 text-blue-300 border border-blue-700';
                        else echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700';
                    ?>" role="alert">
                        <?php echo htmlspecialchars($mensagem_feedback_dados); ?>
                    </div>
                <?php endif; ?>
                <form action="meu_perfil.php" method="POST">
                    <input type="hidden" name="acao" value="atualizar_dados">
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="nome_usuario_display">Nome de Usuário</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none bg-gray-700 cursor-not-allowed" id="nome_usuario_display" type="text" value="<?php echo htmlspecialchars($usuario_logado['nome_usuario']); ?>" readonly>
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="email">E-mail</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="email" name="email" type="email" value="<?php echo htmlspecialchars($usuario_logado['email']); ?>" required>
                    </div>
                    <div class="mb-8">
                        <label class="block text-gray-400 mb-2" for="nome_completo">Nome Completo</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="nome_completo" name="nome_completo" type="text" value="<?php echo htmlspecialchars($usuario_logado['nome_completo']); ?>">
                    </div>
                    <button class="bg-gradient-to-r from-accent-yellow to-accent-orange text-primary-dark px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                        <i class="fas fa-save mr-2"></i> Salvar Dados
                    </button>
                </form>
            </div>

            <!-- Formulário de Alteração de Senha -->
            <div class="glass p-8 rounded-lg shadow-xl">
                <h2 class="text-xl font-bold text-white mb-6 border-b border-gray-700 pb-3">Alterar Senha</h2>
                <?php if ($mensagem_feedback_senha): ?>
                     <div class="mb-4 p-4 rounded-md <?php 
                        if ($tipo_feedback_senha === 'success') echo 'bg-green-500 bg-opacity-20 text-green-300 border border-green-700';
                        else echo 'bg-red-500 bg-opacity-20 text-red-300 border border-red-700';
                    ?>" role="alert">
                        <?php echo htmlspecialchars($mensagem_feedback_senha); ?>
                    </div>
                <?php endif; ?>
                <form action="meu_perfil.php" method="POST">
                    <input type="hidden" name="acao" value="alterar_senha">
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="senha_atual">Senha Atual</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="senha_atual" name="senha_atual" type="password" required>
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="nova_senha">Nova Senha</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="nova_senha" name="nova_senha" type="password" required>
                    </div>
                    <div class="mb-8">
                        <label class="block text-gray-400 mb-2" for="confirmar_nova_senha">Confirmar Nova Senha</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="confirmar_nova_senha" name="confirmar_nova_senha" type="password" required>
                    </div>
                    <button class="bg-gradient-to-r from-accent-orange to-accent-red text-white px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                        <i class="fas fa-key mr-2"></i> Alterar Senha
                    </button>
                </form>
            </div>

        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
