<?php
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$mensagem_erro = '';
$mensagem_ok = '';
if (!empty($_GET['redefinido']) || !empty($_SESSION['feedback_senha_redefinida'])) {
    $mensagem_ok = 'Senha redefinida com sucesso. Faça login com a nova senha.';
    unset($_SESSION['feedback_senha_redefinida']);
}

if (isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin') {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $mensagem_erro = 'Sessão expirada ou token inválido. Recarregue a página e tente novamente.';
    } else {
    $nome_usuario = trim($_POST['nome_usuario'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($nome_usuario) || empty($senha)) {
        $mensagem_erro = "Por favor, preencha o nome de usuário (ou e-mail) e a senha.";
    } else {
        try {
            // Aceita login por e-mail ou nome de usuário
            $stmt = $pdo->prepare("SELECT id, nome_usuario, senha_hash, tipo_usuario, ativo FROM usuarios WHERE (email = :login OR nome_usuario = :login2)");
            $stmt->execute(['login' => $nome_usuario, 'login2' => $nome_usuario]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            // Debug: Imprimir a consulta SQL
            //echo "Consulta SQL: " . $stmt->queryString . "<br>";
            //echo "Parâmetros: " . print_r(['nome_usuario' => $nome_usuario], true) . "<br>";

            //$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            // --- DEBUGGING ---
            // //var_dump($usuario); // Para ver se o usuário foi encontrado
            // // if ($usuario) { var_dump(password_verify($senha, $usuario['senha_hash'])); } // Para ver o resultado da verificação da senha
            // echo "<pre style='background-color: #f0f0f0; border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
            // echo "<strong>--- INÍCIO DEBUG LOGIN ---</strong>\n";
            // echo "Nome de usuário digitado: "; var_dump($nome_usuario);
            // echo "Senha digitada (para fins de debug, não use em produção): "; var_dump($senha);
            // echo "\nUsuário encontrado no banco para '$nome_usuario':\n";
            // var_dump($usuario);

            // if ($usuario) {
            //     echo "\nHash da senha no banco:\n" . htmlspecialchars($usuario['senha_hash']) . "\n";
            //     echo "Resultado de password_verify() com a senha digitada:\n";
            //     var_dump(password_verify($senha, $usuario['senha_hash']));

            // }
            // echo "Resultado de password_hash() com a senha digitada:\n";
            // var_dump(password_hash($senha, PASSWORD_DEFAULT));
            // echo "<strong>--- FIM DEBUG LOGIN ---</strong>\n";
            // echo "</pre>";
            // --- FIM DEBUGGING ---
            if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
                if (!$usuario['ativo']) {
                    $mensagem_erro = "Sua conta está desativada. Entre em contato com o suporte.";
                } elseif ($usuario['tipo_usuario'] !== 'admin') {
                    $mensagem_erro = "Você não tem permissão para acessar esta área.";
                } else {
                    // Login bem-sucedido
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['nome_usuario'] = $usuario['nome_usuario'];
                    $_SESSION['usuario_tipo'] = $usuario['tipo_usuario'];

                    // Atualizar data_ultimo_login
                    $stmt_update_login = $pdo->prepare("UPDATE usuarios SET data_ultimo_login = CURRENT_TIMESTAMP WHERE id = :id");
                    $stmt_update_login->execute(['id' => $usuario['id']]);

                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                $mensagem_erro = "Nome de usuário ou senha inválidos.";
            }
        } catch (PDOException $e) {
            $mensagem_erro = "Erro no sistema. Tente novamente mais tarde.";
            error_log("Erro de login admin: " . $e->getMessage());
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - X2X License Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/licensemanager/assets/css/style.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md">
        <div class="text-center mb-6">
            <i class="fas fa-shield-alt text-4xl text-blue-600 mb-3"></i>
            <h2 class="text-2xl font-bold text-gray-800">X2X License Manager</h2>
            <p class="text-gray-600">Acesso ao Painel Administrativo</p>
        </div>

        <?php if ($mensagem_erro): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($mensagem_erro); ?></span>
            </div>
        <?php endif; ?>
        <?php if ($mensagem_ok): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <?php echo htmlspecialchars($mensagem_ok); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="nome_usuario">Usuário ou E-mail</label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="nome_usuario" name="nome_usuario" type="text" placeholder="Nome de usuário ou e-mail" required value="<?php echo htmlspecialchars($_POST['nome_usuario'] ?? ''); ?>">
            </div>
            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="senha">Senha</label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="senha" name="senha" type="password" placeholder="Sua senha" required>
            </div>
            <div class="flex items-center justify-between">
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full" type="submit">
                    Entrar
                </button>
            </div>
            <div class="text-center mt-4">
                <a href="esqueci_senha.php" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    Esqueceu sua senha?
                </a>
            </div>
        </form>
        <p class="text-center text-gray-500 text-xs mt-6">
            &copy;<?php echo date("Y"); ?> X2X Soluções. Todos os direitos reservados.
        </p>
    </div>
</body>
</html>