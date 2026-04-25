<?php
/**
 * Redefinir senha — formulário e processamento usando token enviado por e-mail.
 */
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/csrf_helper.php';

$mensagem_erro = '';
$mensagem_ok = '';
$token_valido = false;
$token = trim($_GET['token'] ?? '');

if ($token === '') {
    $mensagem_erro = 'Link inválido ou expirado. Solicite uma nova redefinição de senha.';
} else {
    try {
        $stmt = $pdo->prepare("SELECT id, nome_usuario FROM usuarios WHERE token_redefinicao_senha = :token AND tipo_usuario = 'admin' AND data_expiracao_token > NOW()");
        $stmt->execute(['token' => $token]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            $mensagem_erro = 'Link inválido ou expirado. Solicite uma nova redefinição de senha.';
        } else {
            $token_valido = true;
            $usuario_id = (int) $usuario['id'];
        }
    } catch (PDOException $e) {
        error_log("Redefinir senha: " . $e->getMessage());
        $mensagem_erro = 'Erro ao validar o link. Tente novamente.';
    }
}

if ($token_valido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $mensagem_erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $senha_nova = $_POST['senha_nova'] ?? '';
        $senha_confirmar = $_POST['senha_confirmar'] ?? '';
        if (strlen($senha_nova) < 6) {
            $mensagem_erro = 'A senha deve ter no mínimo 6 caracteres.';
        } elseif ($senha_nova !== $senha_confirmar) {
            $mensagem_erro = 'As senhas não coincidem.';
        } else {
            try {
                $hash = password_hash($senha_nova, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET senha_hash = :hash, token_redefinicao_senha = NULL, data_expiracao_token = NULL WHERE id = :id");
                $stmt->execute(['hash' => $hash, 'id' => $usuario_id]);
                $_SESSION['feedback_senha_redefinida'] = true;
                header('Location: login.php?redefinido=1');
                exit;
            } catch (PDOException $e) {
                error_log("Redefinir senha update: " . $e->getMessage());
                $mensagem_erro = 'Erro ao salvar a nova senha. Tente novamente.';
            }
        }
    }
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base === '/' || $base === '\\') $base = '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova senha - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md">
        <div class="text-center mb-6">
            <i class="fas fa-lock text-4xl text-blue-600 mb-3"></i>
            <h1 class="text-2xl font-bold text-gray-800">Definir nova senha</h1>
        </div>
        <?php if ($mensagem_erro): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert"><?php echo htmlspecialchars($mensagem_erro); ?></div>
        <?php endif; ?>
        <?php if ($token_valido): ?>
        <form method="POST" action="redefinir_senha.php?token=<?php echo htmlspecialchars(urlencode($token)); ?>">
            <?php echo csrf_field(); ?>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="senha_nova">Nova senha</label>
                <input class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline" id="senha_nova" name="senha_nova" type="password" minlength="6" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="senha_confirmar">Confirmar nova senha</label>
                <input class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline" id="senha_confirmar" name="senha_confirmar" type="password" minlength="6" required>
            </div>
            <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded w-full focus:outline-none focus:shadow-outline" type="submit">Salvar nova senha</button>
        </form>
        <?php endif; ?>
        <p class="text-center mt-4">
            <a href="login.php" class="text-sm text-blue-600 hover:text-blue-800">Voltar ao login</a>
        </p>
    </div>
</body>
</html>
