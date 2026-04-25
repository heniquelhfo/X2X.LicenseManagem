<?php
session_start();
require_once __DIR__ . '/includes/db_connection.php';
require_once __DIR__ . '/includes/audit_log_helper.php';

$mensagem_feedback = '';
$tipo_feedback = ''; // 'success' ou 'error'
$token_valido = false;
$usuario_id_para_redefinir = null;

$token_url = trim($_GET['token'] ?? '');

if (empty($token_url)) {
    $mensagem_feedback = "Token de redefinição inválido ou ausente.";
    $tipo_feedback = 'error';
} else {
    try {
        $stmt = $pdo->prepare("SELECT id, nome_usuario, ativo, data_expiracao_token FROM usuarios WHERE token_redefinicao_senha = :token AND tipo_usuario = 'admin'");
        $stmt->execute(['token' => $token_url]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            if (!$usuario['ativo']) {
                $mensagem_feedback = "A conta associada a este token está desativada.";
                $tipo_feedback = 'error';
            } elseif (strtotime($usuario['data_expiracao_token']) < time()) {
                $mensagem_feedback = "Este token de redefinição de senha expirou. Por favor, solicite um novo.";
                $tipo_feedback = 'error';
            } else {
                $token_valido = true;
                $usuario_id_para_redefinir = $usuario['id'];
            }
        } else {
            $mensagem_feedback = "Token de redefinição inválido ou já utilizado.";
            $tipo_feedback = 'error';
        }
    } catch (PDOException $e) {
        $mensagem_feedback = "Ocorreu um erro ao validar o token. Tente novamente mais tarde.";
        $tipo_feedback = 'error';
        error_log("Erro em redefinir_senha.php (validação token): " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valido && $usuario_id_para_redefinir) {
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirmar_nova_senha = $_POST['confirmar_nova_senha'] ?? '';

    if (empty($nova_senha) || empty($confirmar_nova_senha)) {
        $mensagem_feedback = "Por favor, preencha ambos os campos de senha.";
        $tipo_feedback = 'error';
    } elseif (strlen($nova_senha) < 6) { // Exemplo de validação de comprimento mínimo
        $mensagem_feedback = "A nova senha deve ter pelo menos 6 caracteres.";
        $tipo_feedback = 'error';
    } elseif ($nova_senha !== $confirmar_nova_senha) {
        $mensagem_feedback = "As senhas não coincidem.";
        $tipo_feedback = 'error';
    } else {
        try {
            $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            
            $stmt_update = $pdo->prepare("UPDATE usuarios SET senha_hash = :senha_hash, token_redefinicao_senha = NULL, data_expiracao_token = NULL WHERE id = :id");
            $stmt_update->execute(['senha_hash' => $nova_senha_hash, 'id' => $usuario_id_para_redefinir]);

            if ($stmt_update->rowCount() > 0) {
                registrar_log_admin(
                    $pdo,
                    "Senha redefinida com sucesso via token",
                    "Usuario",
                    $usuario_id_para_redefinir,
                    ['token_utilizado' => $token_url]
                );
                $mensagem_feedback = "Sua senha foi redefinida com sucesso! Você já pode fazer login com sua nova senha.";
                $tipo_feedback = 'success';
                $token_valido = false; // Impede que o formulário seja exibido novamente
            } else {
                $mensagem_feedback = "Não foi possível redefinir a senha. Tente novamente.";
                $tipo_feedback = 'error';
            }
        } catch (PDOException $e) {
            $mensagem_feedback = "Ocorreu um erro ao atualizar sua senha. Tente novamente mais tarde.";
            $tipo_feedback = 'error';
            error_log("Erro em redefinir_senha.php (atualização senha): " . $e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - X2X License Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/licensemanager/assets/css/style.css">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md">
        <div class="text-center mb-6">
            <i class="fas fa-lock-open text-4xl text-blue-600 mb-3"></i>
            <h2 class="text-2xl font-bold text-gray-800">Redefinir Sua Senha</h2>
        </div>

        <?php if ($mensagem_feedback): ?>
            <div class="<?php echo $tipo_feedback === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($mensagem_feedback); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($token_valido): ?>
            <form action="redefinir_senha.php?token=<?php echo htmlspecialchars($token_url); ?>" method="POST">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="nova_senha">Nova Senha</label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="nova_senha" name="nova_senha" type="password" placeholder="********" required>
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="confirmar_nova_senha">Confirmar Nova Senha</label>
                    <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="confirmar_nova_senha" name="confirmar_nova_senha" type="password" placeholder="********" required>
                </div>
                <div class="flex items-center justify-between mb-4">
                    <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full" type="submit">
                        Redefinir Senha
                    </button>
                </div>
            </form>
        <?php elseif ($tipo_feedback === 'success'): // Se a senha foi redefinida com sucesso ?>
             <div class="text-center">
                <a href="login.php" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Ir para o Login
                </a>
            </div>
        <?php endif; ?>

        <?php if (!$token_valido && $tipo_feedback !== 'success'): // Se o token não é válido e não houve sucesso na redefinição ?>
            <div class="text-center mt-4">
                <a href="esqueci_senha.php" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    Solicitar novo link de redefinição
                </a>
            </div>
        <?php endif; ?>

        <p class="text-center text-gray-500 text-xs mt-6">
            &copy;<?php echo date("Y"); ?> X2X Soluções. Todos os direitos reservados.
        </p>
    </div>
</body>
</html>