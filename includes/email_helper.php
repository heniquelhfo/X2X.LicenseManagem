<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Requer o autoload do Composer se você estiver usando-o
require_once __DIR__ . '/../vendor/autoload.php'; 

if (!function_exists('enviar_email_notificacao_expiracao')) {
    /**
     * Envia um e-mail de notificação de expiração de licença.
     *
     * @param array $configSmtp Array com as configurações de SMTP.
     * @param string $email_destinatario E-mail do cliente.
     * @param string $nome_destinatario Nome do cliente.
     * @param array $dados_licenca Array com os dados da licença (codigo_licenca, nome_produto, data_termino_validade, dias_restantes).
     * @param string $template_path Caminho para o template HTML do e-mail.
     * @return bool True se o e-mail foi enviado com sucesso, false caso contrário.
     * @throws Exception
     */
    function enviar_email_notificacao_expiracao(array $configSmtp, string $email_destinatario, string $nome_destinatario, array $dados_licenca, string $template_path): bool
    {
        if (empty($configSmtp['smtp_host']) || empty($configSmtp['smtp_from_email']) || empty($configSmtp['smtp_from_name'])) {
            error_log("Configurações de SMTP incompletas. Não é possível enviar e-mail.");
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            // Configurações do Servidor
            // $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Habilita saída de debug detalhada - Use apenas para testes
            $mail->isSMTP();
            $mail->Host       = $configSmtp['smtp_host'];
            $mail->SMTPAuth   = (bool)($configSmtp['smtp_auth'] ?? true); // Padrão para true se não definido
            if ($mail->SMTPAuth) {
                $mail->Username   = $configSmtp['smtp_user'];
                $mail->Password   = $configSmtp['smtp_pass'];
            }
            if (isset($configSmtp['smtp_secure']) && $configSmtp['smtp_secure'] !== 'none') {
                $mail->SMTPSecure = ($configSmtp['smtp_secure'] == 'tls') ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            }
            $mail->Port       = (int)($configSmtp['smtp_port'] ?? 587);
            $mail->CharSet    = 'UTF-8';

            // Remetente e Destinatários
            $mail->setFrom($configSmtp['smtp_from_email'], $configSmtp['smtp_from_name']);
            $mail->addAddress($email_destinatario, $nome_destinatario);
            // $mail->addReplyTo('info@example.com', 'Information');
            // $mail->addCC('cc@example.com');
            // $mail->addBCC('bcc@example.com');

            // Conteúdo do E-mail
            $mail->isHTML(true);
            $mail->Subject = 'Sua licença para ' . htmlspecialchars($dados_licenca['nome_produto']) . ' está expirando!';
            
            // Carregar e processar o template HTML
            if (file_exists($template_path)) {
                $corpo_email = file_get_contents($template_path);
                $corpo_email = str_replace('{{NOME_CLIENTE}}', htmlspecialchars($nome_destinatario), $corpo_email);
                $corpo_email = str_replace('{{NOME_PRODUTO}}', htmlspecialchars($dados_licenca['nome_produto']), $corpo_email);
                $corpo_email = str_replace('{{CODIGO_LICENCA}}', htmlspecialchars($dados_licenca['codigo_licenca']), $corpo_email);
                $corpo_email = str_replace('{{DATA_EXPIRACAO}}', date('d/m/Y', strtotime($dados_licenca['data_termino_validade'])), $corpo_email);
                $corpo_email = str_replace('{{DIAS_RESTANTES}}', $dados_licenca['dias_restantes'], $corpo_email);
                $corpo_email = str_replace('{{NOME_APLICACAO}}', htmlspecialchars($configSmtp['nome_aplicacao'] ?? 'Nosso Sistema'), $corpo_email);
                $corpo_email = str_replace('{{EMAIL_SUPORTE}}', htmlspecialchars($configSmtp['email_suporte'] ?? '#'), $corpo_email);
                // Adicione mais placeholders conforme necessário
            } else {
                // Fallback para e-mail em texto simples se o template não for encontrado
                $corpo_email = "Olá " . htmlspecialchars($nome_destinatario) . ",\n\n";
                $corpo_email .= "Sua licença para o produto '" . htmlspecialchars($dados_licenca['nome_produto']) . "' (Código: " . htmlspecialchars($dados_licenca['codigo_licenca']) . ") está prestes a expirar.\n";
                $corpo_email .= "Data de Expiração: " . date('d/m/Y', strtotime($dados_licenca['data_termino_validade'])) . " (em " . $dados_licenca['dias_restantes'] . " dias).\n\n";
                $corpo_email .= "Para renovar, entre em contato conosco.\n\n";
                $corpo_email .= "Atenciosamente,\nEquipe " . htmlspecialchars($configSmtp['nome_aplicacao'] ?? 'License Manager');
                $mail->isHTML(false); // Define como texto simples
            }
            
            $mail->Body    = $corpo_email;
            $mail->AltBody = strip_tags($corpo_email); // Versão em texto simples para clientes de e-mail que não suportam HTML

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer: Mensagem não pôde ser enviada. Mailer Error: {$mail->ErrorInfo}. Exception: {$e->getMessage()}");
            return false;
        }
    }
}

if (!function_exists('enviar_email_redefinir_senha')) {
    /**
     * Envia e-mail com link para redefinição de senha (admin).
     *
     * @param array $configSmtp Configurações SMTP (smtp_host, smtp_from_email, smtp_from_name, etc.)
     * @param string $email_destino
     * @param string $nome_destino
     * @param string $link_redefinir URL completa para redefinir_senha.php?token=xxx
     * @return bool
     */
    function enviar_email_redefinir_senha(array $configSmtp, string $email_destino, string $nome_destino, string $link_redefinir): bool {
        if (empty($configSmtp['smtp_host']) || empty($configSmtp['smtp_from_email'])) {
            error_log("SMTP incompleto para e-mail de redefinição.");
            return false;
        }
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $configSmtp['smtp_host'];
            $mail->SMTPAuth   = !empty($configSmtp['smtp_auth']);
            if ($mail->SMTPAuth) {
                $mail->Username = $configSmtp['smtp_user'] ?? '';
                $mail->Password = $configSmtp['smtp_pass'] ?? '';
            }
            if (!empty($configSmtp['smtp_secure']) && $configSmtp['smtp_secure'] !== 'none') {
                $mail->SMTPSecure = ($configSmtp['smtp_secure'] === 'tls') ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            }
            $mail->Port    = (int)($configSmtp['smtp_port'] ?? 587);
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($configSmtp['smtp_from_email'], $configSmtp['smtp_from_name'] ?? 'License Manager');
            $mail->addAddress($email_destino, $nome_destino);
            $mail->isHTML(true);
            $mail->Subject = 'Redefinição de senha - ' . ($configSmtp['nome_aplicacao'] ?? 'License Manager');
            $nome_app = htmlspecialchars($configSmtp['nome_aplicacao'] ?? 'License Manager');
            $mail->Body    = "<p>Olá, " . htmlspecialchars($nome_destino) . "</p><p>Você solicitou a redefinição de senha do painel administrativo do <strong>{$nome_app}</strong>.</p><p>Clique no link abaixo para definir uma nova senha (válido por 1 hora):</p><p><a href=\"" . htmlspecialchars($link_redefinir) . "\">Redefinir senha</a></p><p>Se você não solicitou isso, ignore este e-mail.</p>";
            $mail->AltBody = "Olá, {$nome_destino}. Redefinição de senha: {$link_redefinir} (válido por 1 hora). Se não solicitou, ignore.";
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer redefinir senha: " . $e->getMessage());
            return false;
        }
    }
}
?>
