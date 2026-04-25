<?php
/**
 * Esqueci minha senha — solicita redefinição por e-mail (apenas usuários admin).
 */
session_start();
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';
require_once __DIR__ . '/../includes/csrf_helper.php';
require_once __DIR__ . '/../includes/email_helper.php';

$mensagem_erro = '';
$mensagem_ok = '';

if (isset($_SESSION['usuario_id']) && $_SESSION['usuario_tipo'] === 'admin') {
    header('Location: dashboard.php');
    exit;
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base === '/' || $base === '\\') $base = '';
$base_url = $protocol . $host . $base;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $mensagem_erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $mensagem_erro = 'Informe o e-mail cadastrado.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, nome_usuario, email, nome_completo FROM usuarios WHERE email = :email AND tipo_usuario = 'admin' AND ativo = 1");
                $stmt->execute(['email' => $email]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$usuario) {
                    $mensagem_erro = 'E-mail não encontrado ou não pertence a um administrador ativo.';
                } else {
                    $token = bin2hex(random_bytes(32));
                    $expira = date('Y-m-d H:i:s', time() + 3600); // 1 hora
                    $stmt = $pdo->prepare("UPDATE usuarios SET token_redefinicao_senha = :token, data_expiracao_token = :expira WHERE id = :id");
                    $stmt->execute(['token' => $token, 'expira' => $expira, 'id' => $usuario['id']]);
                    $link = $base_url . '/admin/redefinir_senha.php?token=' . urlencode($token);
                    $config = [
                        'smtp_host'        => get_config_value('smtp_host', '', $pdo),
                        'smtp_port'        => get_config_value('smtp_port', '587', $pdo),
                        'smtp_secure'      => get_config_value('smtp_secure', 'tls', $pdo),
                        'smtp_auth'        => get_config_value('smtp_auth', '1', $pdo),
                        'smtp_user'        => get_config_value('smtp_user', '', $pdo),
                        'smtp_pass'        => get_config_value('smtp_pass', '', $pdo),
                        'smtp_from_email'  => get_config_value('smtp_from_email', '', $pdo),
                        'smtp_from_name'   => get_config_value('smtp_from_name', 'License Manager', $pdo),
                        'nome_aplicacao'   => get_config_value('nome_aplicacao', 'License Manager', $pdo),
                    ];
                    $nome = $usuario['nome_completo'] ?: $usuario['nome_usuario'];
                    if (enviar_email_redefinir_senha($config, $usuario['email'], $nome, $link)) {
                        $mensagem_ok = 'Se o e-mail estiver cadastrado, você receberá um link para redefinir sua senha. Verifique sua caixa de entrada e spam.';
                    } else {
                        $mensagem_erro = 'Não foi possível enviar o e-mail. Verifique as configurações de SMTP ou tente mais tarde.';
                    }
                }
            } catch (PDOException $e) {
                error_log("Esqueci senha: " . $e->getMessage());
                $mensagem_erro = 'Erro ao processar. Tente novamente.';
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
    <title>Esqueci minha senha - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md">
        <div class="text-center mb-6">
            <i class="fas fa-key text-4xl text-blue-600 mb-3"></i>
            <h1 class="text-2xl font-bold text-gray-800">Esqueci minha senha</h1>
            <p class="text-gray-600 text-sm mt-1">Informe o e-mail do administrador para receber o link de redefinição.</p>
        </div>
        <?php if ($mensagem_erro): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert"><?php echo htmlspecialchars($mensagem_erro); ?></div>
        <?php endif; ?>
        <?php if ($mensagem_ok): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert"><?php echo htmlspecialchars($mensagem_ok); ?></div>
        <?php endif; ?>
        <?php if (!$mensagem_ok): ?>
        <form method="POST" action="esqueci_senha.php">
            <?php echo csrf_field(); ?>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="email">E-mail</label>
                <input class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline" id="email" name="email" type="email" placeholder="seu@email.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="flex items-center justify-between">
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full" type="submit">Enviar link</button>
            </div>
        </form>
        <?php endif; ?>
        <p class="text-center mt-4">
            <a href="login.php" class="text-sm text-blue-600 hover:text-blue-800">Voltar ao login</a>
        </p>
    </div>
</body>
</html>
