<?php
session_start();
require_once __DIR__ . '/includes/db_connection.php';
require_once __DIR__ . '/includes/audit_log_helper.php'; // Para registrar a tentativa

$mensagem_feedback = '';
$tipo_feedback = ''; // 'success' ou 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback = "Por favor, insira um endereço de e-mail válido.";
        $tipo_feedback = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nome_usuario, ativo FROM usuarios WHERE email = :email AND tipo_usuario = 'admin'");
            $stmt->execute(['email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                if (!$usuario['ativo']) {
                    $mensagem_feedback = "Esta conta de usuário está desativada. Entre em contato com o suporte.";
                    $tipo_feedback = 'error';
                    registrar_log_admin($pdo, "Tentativa de redefinição de senha para conta desativada", "Usuario", $usuario['id'], ['email' => $email]);
                } else {
                    // Gerar token e data de expiração
                    $token = bin2hex(random_bytes(32));
                    $data_expiracao = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token válido por 1 hora

                    $stmt_update = $pdo->prepare("UPDATE usuarios SET token_redefinicao_senha = :token, data_expiracao_token = :expiracao WHERE id = :id");
                    $stmt_update->execute(['token' => $token, 'expiracao' => $data_expiracao, 'id' => $usuario['id']]);

                    // ---- INÍCIO: Lógica de Envio de E-mail (Simulação/Placeholder) ----
                    // Em um ambiente real, você usaria uma biblioteca como PHPMailer
                    $link_redefinicao = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/redefinir_senha.php?token=" . $token;
                    
                    // Simulação de envio de e-mail (substitua pela sua lógica real)
                    $assunto_email = "Redefinição de Senha - X2X License Manager";
                    $corpo_email = "Olá " . htmlspecialchars($usuario['nome_usuario']) . ",\n\n";
                    $corpo_email .= "Você solicitou a redefinição de senha para sua conta no X2X License Manager.\n";
                    $corpo_email .= "Clique no link a seguir para criar uma nova senha (válido por 1 hora):\n";
                    $corpo_email .= $link_redefinicao . "\n\n";
                    $corpo_email .= "Se você não solicitou esta redefinição, por favor, ignore este e-mail.\n\n";
                    $corpo_email .= "Atenciosamente,\nEquipe X2X License Manager";
                    
                    // Para teste local, podemos exibir o link em vez de enviar o e-mail
                    // Em produção, use mail() ou PHPMailer
                    // mail($email, $assunto_email, $corpo_email, "From: nao-responda@seusite.com");
                    
                    // Apenas para desenvolvimento, exibir o link:
                    $mensagem_feedback = "Se um usuário administrador com este e-mail existir e estiver ativo, um link para redefinição de senha foi enviado (ou seria enviado).<br><strong>Link para teste (desenvolvimento):</strong> <a href='{$link_redefinicao}' class='text-blue-600 hover:underline'>{$link_redefinicao}</a>";
                    $tipo_feedback = 'success';
                    // ---- FIM: Lógica de Envio de E-mail ----
                    
                    registrar_log_admin($pdo, "Solicitação de redefinição de senha", "Usuario", $usuario['id'], ['email' => $email, 'token_gerado' => $token]);
                }
            } else {
                // Não informar se o e-mail existe ou não por questões de segurança (evitar enumeração de usuários)
                $mensagem_feedback = "Se um usuário administrador com este e-mail existir e estiver ativo, um link para redefinição de senha foi enviado (ou seria enviado).";
                $tipo_feedback = 'success'; // Mensagem genérica mesmo se não encontrar, para não confirmar existência do email
                registrar_log_admin($pdo, "Tentativa de redefinição de senha para e-mail não encontrado/não admin", null, null, ['email_tentado' => $email]);
            }
        } catch (PDOException $e) {
            $mensagem_feedback = "Ocorreu um erro no sistema. Tente novamente mais tarde.";
            $tipo_feedback = 'error';
            error_log("Erro em esqueci_senha.php: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esqueci Minha Senha - X2X License Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/licensemanager/assets/css/style.css">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-lg shadow-md">
        <div class="text-center mb-6">
            <i class="fas fa-key text-4xl text-blue-600 mb-3"></i>
            <h2 class="text-2xl font-bold text-gray-800">Recuperar Senha</h2>
            <p class="text-gray-600">Insira seu e-mail para receber instruções.</p>
        </div>

        <?php if ($mensagem_feedback): ?>
            <div class="<?php echo $tipo_feedback === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo $mensagem_feedback; // Permitir HTML para o link de teste ?></span>
            </div>
        <?php endif; ?>

        <form action="esqueci_senha.php" method="POST">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="email">Seu E-mail de Administrador</label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" id="email" name="email" type="email" placeholder="seuemail@dominio.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="flex items-center justify-between mb-4">
                <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full" type="submit">
                    Enviar Link de Redefinição
                </button>
            </div>
            <div class="text-center">
                <a href="login.php" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    Voltar para o Login
                </a>
            </div>
        </form>
        <p class="text-center text-gray-500 text-xs mt-6">
            &copy;<?php echo date("Y"); ?> X2X Soluções. Todos os direitos reservados.
        </p>
    </div>
</body>
</html>