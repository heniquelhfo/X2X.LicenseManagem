<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/audit_log_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$nome_aplicacao = get_config_value('nome_aplicacao', 'License Manager', $pdo);
$mensagem_erro = '';

// Determinar o caminho base do projeto para redirecionamento
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$base_project_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base_project_path === '/' || $base_project_path === '\\') {
    $base_project_path = '';
}
$project_base_url = $protocol . $host . $base_project_path;

if (isset($_SESSION['cliente_usuario_id'])) {
    header("Location: " . $project_base_url . "/portal/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $mensagem_erro = 'Sessão expirada ou token inválido. Recarregue a página e tente novamente.';
    } else {
    $nome_usuario_cliente = trim($_POST['nome_usuario_cliente'] ?? '');
    $senha_cliente = $_POST['senha_cliente'] ?? '';

    if (empty($nome_usuario_cliente) || empty($senha_cliente)) {
        $mensagem_erro = 'Nome de usuário e senha são obrigatórios.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nome_usuario, senha_hash, tipo_usuario, ativo, cliente_id_associado 
                                   FROM usuarios 
                                   WHERE nome_usuario = :nome_usuario AND tipo_usuario = 'cliente'");
            $stmt->execute(['nome_usuario' => $nome_usuario_cliente]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);


            if ($usuario && password_verify($senha_cliente, $usuario['senha_hash'])) {
                if ($usuario['ativo']) {
                    if (!empty($usuario['cliente_id_associado'])) {
                        // Buscar informações do cliente associado
                        $stmt_cliente = $pdo->prepare("SELECT id, nome_cliente, email_cliente FROM clientes WHERE id = :cliente_id");
                        $stmt_cliente->execute(['cliente_id' => $usuario['cliente_id_associado']]);
                        $cliente_info = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

                        if ($cliente_info) {
                            $_SESSION['cliente_usuario_id'] = $usuario['id'];
                            $_SESSION['cliente_nome_usuario'] = $usuario['nome_usuario'];
                            $_SESSION['cliente_id_associado'] = $usuario['cliente_id_associado'];
                            $_SESSION['cliente_nome_cliente'] = $cliente_info['nome_cliente'];
                            $_SESSION['cliente_email_cliente'] = $cliente_info['email_cliente'];
                            $_SESSION['cliente_tipo_usuario'] = 'cliente'; // Para verificações futuras

                            // Atualizar data_ultimo_login (opcional, mas bom para rastreamento)
                            $pdo->prepare("UPDATE usuarios SET data_ultimo_login = NOW() WHERE id = :id")->execute(['id' => $usuario['id']]);

                            // Redirecionar para a URL desejada após o login ou para o dashboard
                            $redirect_url = $_SESSION['redirect_url_portal'] ?? ($project_base_url . "/portal/dashboard.php");
                            unset($_SESSION['redirect_url_portal']); // Limpar a URL de redirecionamento
                            header("Location: " . $redirect_url);
                            exit;
                        } else {
                            $mensagem_erro = 'Cliente associado não encontrado. Contate o suporte.';
                        }
                    } else {
                        $mensagem_erro = 'Este usuário não está associado a um cliente. Contate o suporte.';
                    }
                } else {
                    $mensagem_erro = 'Sua conta está inativa. Contate o suporte.';
                }
            } else {
                $mensagem_erro = 'Nome de usuário ou senha inválidos.';
            }
        } catch (PDOException $e) {
            $mensagem_erro = 'Erro ao processar o login. Tente novamente mais tarde.';
            error_log("Erro login portal: " . $e->getMessage());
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
    <title>Login Cliente - <?php echo htmlspecialchars($nome_aplicacao); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($project_base_url); ?>/assets/css/style.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-md">
        <div class="text-center mb-8">
            <i class="fas fa-user-shield text-5xl text-indigo-600"></i>
            <h2 class="mt-4 text-3xl font-extrabold text-gray-900">Portal do Cliente</h2>
            <p class="text-sm text-gray-600">Acesse suas licenças e informações.</p>
        </div>

        <?php if ($mensagem_erro): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p class="font-bold">Erro</p>
                <p><?php echo htmlspecialchars($mensagem_erro); ?></p>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-6">
            <?php echo csrf_field(); ?>
            <div>
                <label for="nome_usuario_cliente" class="block text-sm font-medium text-gray-700">Usuário</label>
                <div class="mt-1">
                    <input type="text" name="nome_usuario_cliente" id="nome_usuario_cliente" class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required value="<?php echo htmlspecialchars($_POST['nome_usuario_cliente'] ?? ''); ?>">
                </div>
            </div>

            <div>
                <label for="senha_cliente" class="block text-sm font-medium text-gray-700">Senha</label>
                <div class="mt-1">
                    <input type="password" name="senha_cliente" id="senha_cliente" class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" required>
                </div>
            </div>

            <div>
                <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Entrar
                </button>
            </div>
        </form>
        <p class="text-xs text-center text-gray-500 mt-8">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nome_aplicacao); ?></p>
    </div>


</body>
</html>
