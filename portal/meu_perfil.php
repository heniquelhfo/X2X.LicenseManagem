<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/config_helper.php';


$page_title = 'Meu Perfil';
require_once __DIR__ . '/includes/portal_header.php'; // Protege a página e define $project_base_url
require_once __DIR__ . '/../includes/audit_log_helper.php';

$cliente_usuario_id = $_SESSION['cliente_usuario_id'];
$cliente_id_associado = $_SESSION['cliente_id_associado'];

$mensagem_feedback_dados = $_SESSION['feedback_message_dados'] ?? '';
$tipo_feedback_dados = $_SESSION['feedback_type_dados'] ?? '';
$mensagem_feedback_senha = $_SESSION['feedback_message_senha'] ?? '';
$tipo_feedback_senha = $_SESSION['feedback_type_senha'] ?? '';

unset($_SESSION['feedback_message_dados'], $_SESSION['feedback_type_dados']);
unset($_SESSION['feedback_message_senha'], $_SESSION['feedback_type_senha']);

// Buscar dados do usuário cliente logado
$stmt_user = $pdo->prepare("SELECT u.nome_usuario, u.email as email_usuario, c.nome_cliente, c.email_cliente, c.telefone_cliente, e.nome_fantasia as nome_empresa
                            FROM usuarios u
                            JOIN clientes c ON u.cliente_id_associado = c.id
                            LEFT JOIN empresas e ON c.empresa_id = e.id
                            WHERE u.id = :id");
$stmt_user->execute(['id' => $cliente_usuario_id]);
$usuario_portal = $stmt_user->fetch(PDO::FETCH_ASSOC);

if (!$usuario_portal) {
    session_destroy();
    header("Location: " . $project_base_url . "/portal/login.php?erro=perfil_nao_encontrado");
    exit;
}

// Atualizar Dados do Perfil do Cliente (Contato) - Processamento do Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atualizar_dados_cliente_modal') {
    $novo_nome_cliente = trim($_POST['nome_cliente_modal'] ?? '');
    $novo_email_cliente = trim($_POST['email_cliente_modal'] ?? '');
    $novo_telefone_cliente = trim($_POST['telefone_cliente_modal'] ?? '');

    if (empty($novo_nome_cliente)) {
        $_SESSION['feedback_message_dados'] = "O nome do contato é obrigatório.";
        $_SESSION['feedback_type_dados'] = 'error';
    } elseif (!empty($novo_email_cliente) && !filter_var($novo_email_cliente, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['feedback_message_dados'] = "E-mail do contato inválido.";
        $_SESSION['feedback_type_dados'] = 'error';
    } else {
        try {
            $stmt_update_cliente = $pdo->prepare("UPDATE clientes SET nome_cliente = :nome, email_cliente = :email, telefone_cliente = :telefone, data_atualizacao = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt_update_cliente->execute([
                'nome' => $novo_nome_cliente, 
                'email' => $novo_email_cliente, 
                'telefone' => $novo_telefone_cliente, 
                'id' => $cliente_id_associado
            ]);

            if ($stmt_update_cliente->rowCount() > 0) {
                $_SESSION['feedback_message_dados'] = "Seus dados de contato foram atualizados com sucesso!";
                $_SESSION['feedback_type_dados'] = 'success';
                registrar_log_portal($pdo, $cliente_id_associado, "Atualização Dados Perfil Sucesso", "Cliente", $cliente_id_associado, ['novos_dados' => ['nome' => $novo_nome_cliente, 'email' => $novo_email_cliente, 'telefone' => $novo_telefone_cliente]]);
                // Atualizar dados na sessão
                $_SESSION['cliente_nome_cliente'] = $novo_nome_cliente;
                $_SESSION['cliente_email_cliente'] = $novo_email_cliente;
            } else {
                registrar_log_portal($pdo, $cliente_id_associado, "Atualização Dados Perfil Sem Alteração", "Cliente", $cliente_id_associado);
                $_SESSION['feedback_message_dados'] = "Nenhuma alteração detectada nos seus dados de contato.";
                $_SESSION['feedback_type_dados'] = 'info';
            }
        } catch (PDOException $e) {
            $_SESSION['feedback_message_dados'] = "Erro ao atualizar seus dados de contato: " . $e->getMessage();
            $_SESSION['feedback_type_dados'] = 'error';
            registrar_log_portal($pdo, $cliente_id_associado, "Atualização Dados Perfil Falha BD", "Cliente", $cliente_id_associado, ['erro' => $e->getMessage()]);
        }
    }
    header("Location: " . $project_base_url . "/portal/meu_perfil.php");
    registrar_log_portal($pdo, $cliente_id_associado, "Atualização Dados Perfil Falha Validação", "Cliente", $cliente_id_associado, ['erros' => $_SESSION['feedback_message_dados']]);
    exit;
}

// Alterar Senha do Usuário do Portal - Processamento do Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'alterar_senha_cliente_modal') {
    $senha_atual = $_POST['senha_atual_cliente_modal'] ?? '';
    $nova_senha = $_POST['nova_senha_cliente_modal'] ?? '';
    $confirmar_nova_senha = $_POST['confirmar_nova_senha_cliente_modal'] ?? '';

    if (empty($senha_atual) || empty($nova_senha) || empty($confirmar_nova_senha)) {
        $_SESSION['feedback_message_senha'] = "Todos os campos de senha são obrigatórios.";
        registrar_log_portal($pdo, $cliente_id_associado, "Alteração Senha Perfil Falha Validação", "Usuario", $cliente_usuario_id, ['erros' => 'Campos obrigatórios vazios']);
        $_SESSION['feedback_type_senha'] = 'error';
    } elseif (strlen($nova_senha) < 6) {
        $_SESSION['feedback_message_senha'] = "A nova senha deve ter pelo menos 6 caracteres.";
        registrar_log_portal($pdo, $cliente_id_associado, "Alteração Senha Perfil Falha Validação", "Usuario", $cliente_usuario_id, ['erros' => 'Senha muito curta']);
        $_SESSION['feedback_type_senha'] = 'error';
    } elseif ($nova_senha !== $confirmar_nova_senha) {
        $_SESSION['feedback_message_senha'] = "A nova senha e a confirmação não coincidem.";
        registrar_log_portal($pdo, $cliente_id_associado, "Alteração Senha Perfil Falha Validação", "Usuario", $cliente_usuario_id, ['erros' => 'Senhas não coincidem']);
        $_SESSION['feedback_type_senha'] = 'error';
    } else {
        $stmt_check_senha = $pdo->prepare("SELECT senha_hash FROM usuarios WHERE id = :id");
        $stmt_check_senha->execute(['id' => $cliente_usuario_id]);
        $hash_senha_atual_db = $stmt_check_senha->fetchColumn();

        if (password_verify($senha_atual, $hash_senha_atual_db)) {
            try {
                $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $stmt_update_senha = $pdo->prepare("UPDATE usuarios SET senha_hash = :nova_senha_hash, data_atualizacao = CURRENT_TIMESTAMP WHERE id = :id");
                $stmt_update_senha->execute(['nova_senha_hash' => $nova_senha_hash, 'id' => $cliente_usuario_id]);
                registrar_log_portal($pdo, $cliente_id_associado, "Alteração Senha Perfil Sucesso", "Usuario", $cliente_usuario_id);
                $_SESSION['feedback_message_senha'] = "Sua senha foi alterada com sucesso!";
                $_SESSION['feedback_type_senha'] = 'success';
            } catch (PDOException $e) {
                $_SESSION['feedback_message_senha'] = "Erro ao alterar sua senha: " . $e->getMessage();
                registrar_log_portal($pdo, $cliente_id_associado, "Alteração Senha Perfil Falha BD", "Usuario", $cliente_usuario_id, ['erro' => $e->getMessage()]);
                $_SESSION['feedback_type_senha'] = 'error';
            }
        } else {
            $_SESSION['feedback_message_senha'] = "A senha atual informada está incorreta.";
            $_SESSION['feedback_type_senha'] = 'error';
        }
    }
    header("Location: " . $project_base_url . "/portal/meu_perfil.php");
    // Note: Validation errors are logged inside the validation checks above
    exit;
}

?>

<div class="container mx-auto p-6">
    <h1 class="text-3xl font-semibold text-gray-700 mb-8"><?php echo htmlspecialchars($page_title); ?></h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- Card de Dados do Contato (Cliente) -->
        <div class="portal-card">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Meus Dados de Contato</h2>
            <?php if ($mensagem_feedback_dados): ?>
                <div class="mb-4 p-4 rounded-md <?php 
                    if ($tipo_feedback_dados === 'success') echo 'bg-green-100 border-green-400 text-green-700';
                    elseif ($tipo_feedback_dados === 'info') echo 'bg-blue-100 border-blue-400 text-blue-700';
                    else echo 'bg-red-100 border-red-400 text-red-700';
                ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback_dados); ?>
                </div>
            <?php endif; ?>
            
            <div class="space-y-3 text-sm">
                <p><strong>Nome de Usuário (Login):</strong> <span class="text-gray-600"><?php echo htmlspecialchars($usuario_portal['nome_usuario']); ?></span></p>
                <p><strong>Nome do Contato:</strong> <span class="text-gray-600"><?php echo htmlspecialchars($usuario_portal['nome_cliente']); ?></span></p>
                <p><strong>E-mail do Contato:</strong> <span class="text-gray-600"><?php echo htmlspecialchars($usuario_portal['email_cliente'] ?: 'Não informado'); ?></span></p>
                <p><strong>Telefone do Contato:</strong> <span class="text-gray-600"><?php echo htmlspecialchars($usuario_portal['telefone_cliente'] ?: 'Não informado'); ?></span></p>
                <?php if (!empty($usuario_portal['nome_empresa'])): ?>
                <p><strong>Empresa Associada:</strong> <span class="text-gray-600"><?php echo htmlspecialchars($usuario_portal['nome_empresa']); ?></span></p>
                <?php endif; ?>
            </div>

            <div class="mt-6">
                <button type="button" onclick="abrirModalDados()" class="w-full sm:w-auto px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    <i class="fas fa-edit mr-2"></i>Alterar Dados de Contato
                </button>
            </div>
        </div>

        <!-- Card de Alteração de Senha -->
        <div class="portal-card">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Alterar Senha de Acesso</h2>
            <?php if ($mensagem_feedback_senha): ?>
                <div class="mb-4 p-4 rounded-md <?php 
                    if ($tipo_feedback_senha === 'success') echo 'bg-green-100 border-green-400 text-green-700';
                    else echo 'bg-red-100 border-red-400 text-red-700';
                ?>" role="alert">
                    <?php echo htmlspecialchars($mensagem_feedback_senha); ?>
                </div>
            <?php endif; ?>
            <p class="text-gray-600 mb-4 text-sm">Para sua segurança, recomendamos alterar sua senha periodicamente.</p>
            <button type="button" onclick="abrirModalSenha()" class="w-full sm:w-auto px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">
                <i class="fas fa-key mr-2"></i>Alterar Senha
            </button>
        </div>
    </div>
</div>

<!-- Modal Atualizar Dados Cliente -->
<div id="atualizarDadosModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-6 border w-full max-w-lg shadow-xl rounded-lg bg-white transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="atualizarDadosModalContent">
        <button onclick="fecharModalDados()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times fa-lg"></i>
        </button>
        <h3 class="text-xl leading-6 font-medium text-gray-900 mb-6">Atualizar Dados de Contato</h3>
        <form id="formAtualizarDados" action="meu_perfil.php" method="POST">
            <input type="hidden" name="acao" value="atualizar_dados_cliente_modal">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="nome_cliente_modal">Nome do Contato</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="nome_cliente_modal" name="nome_cliente_modal" type="text" value="<?php echo htmlspecialchars($usuario_portal['nome_cliente']); ?>" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="email_cliente_modal">E-mail do Contato</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="email_cliente_modal" name="email_cliente_modal" type="email" value="<?php echo htmlspecialchars($usuario_portal['email_cliente']); ?>">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="telefone_cliente_modal">Telefone do Contato</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="telefone_cliente_modal" name="telefone_cliente_modal" type="text" value="<?php echo htmlspecialchars($usuario_portal['telefone_cliente']); ?>">
            </div>
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" onclick="fecharModalDados()" class="px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none">
                    <i class="fas fa-save mr-2"></i>Salvar Alterações
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Alterar Senha -->
<div id="alterarSenhaModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 overflow-y-auto h-full w-full flex items-center justify-center hidden z-50 transition-opacity duration-300 ease-in-out" style="backdrop-filter: blur(4px);">
    <div class="relative p-6 border w-full max-w-lg shadow-xl rounded-lg bg-white transform transition-all duration-300 ease-in-out scale-95 opacity-0" id="alterarSenhaModalContent">
        <button onclick="fecharModalSenha()" class="absolute top-0 right-0 mt-4 mr-4 text-gray-400 hover:text-gray-600">
            <i class="fas fa-times fa-lg"></i>
        </button>
        <h3 class="text-xl leading-6 font-medium text-gray-900 mb-6">Alterar Senha</h3>
        <form id="formAlterarSenha" action="meu_perfil.php" method="POST">
            <input type="hidden" name="acao" value="alterar_senha_cliente_modal">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="senha_atual_cliente_modal">Senha Atual</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="senha_atual_cliente_modal" name="senha_atual_cliente_modal" type="password" required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="nova_senha_cliente_modal">Nova Senha</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="nova_senha_cliente_modal" name="nova_senha_cliente_modal" type="password" required>
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1" for="confirmar_nova_senha_cliente_modal">Confirmar Nova Senha</label>
                <input class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" id="confirmar_nova_senha_cliente_modal" name="confirmar_nova_senha_cliente_modal" type="password" required>
            </div>
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" onclick="fecharModalSenha()" class="px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-md shadow-sm hover:bg-gray-300 focus:outline-none">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded-md shadow-sm hover:bg-orange-700 focus:outline-none">
                    <i class="fas fa-key mr-2"></i>Alterar Senha
                </button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/portal_footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Modal Atualizar Dados
    const atualizarDadosModal = document.getElementById('atualizarDadosModal');
    const atualizarDadosModalContent = document.getElementById('atualizarDadosModalContent');

    window.abrirModalDados = function() {
        if (atualizarDadosModal && atualizarDadosModalContent) {
            atualizarDadosModal.classList.remove('hidden');
            void atualizarDadosModalContent.offsetWidth; 
            atualizarDadosModalContent.classList.remove('scale-95', 'opacity-0');
            atualizarDadosModalContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalDados = function() {
        if (atualizarDadosModal && atualizarDadosModalContent) {
            atualizarDadosModalContent.classList.remove('scale-100', 'opacity-100');
            atualizarDadosModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                atualizarDadosModal.classList.add('hidden');
            }, 300);
        }
    }

    if (atualizarDadosModal) {
        atualizarDadosModal.addEventListener('click', function(event) {
            if (event.target === atualizarDadosModal) {
                fecharModalDados();
            }
        });
    }

    // Modal Alterar Senha
    const alterarSenhaModal = document.getElementById('alterarSenhaModal');
    const alterarSenhaModalContent = document.getElementById('alterarSenhaModalContent');

    window.abrirModalSenha = function() {
        if (alterarSenhaModal && alterarSenhaModalContent) {
            alterarSenhaModal.classList.remove('hidden');
            void alterarSenhaModalContent.offsetWidth;
            alterarSenhaModalContent.classList.remove('scale-95', 'opacity-0');
            alterarSenhaModalContent.classList.add('scale-100', 'opacity-100');
        }
    }

    window.fecharModalSenha = function() {
        if (alterarSenhaModal && alterarSenhaModalContent) {
            alterarSenhaModalContent.classList.remove('scale-100', 'opacity-100');
            alterarSenhaModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                alterarSenhaModal.classList.add('hidden');
            }, 300);
        }
    }

    if (alterarSenhaModal) {
        alterarSenhaModal.addEventListener('click', function(event) {
            if (event.target === alterarSenhaModal) {
                fecharModalSenha();
            }
        });
    }

    // Fechar modais com a tecla ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (atualizarDadosModal && !atualizarDadosModal.classList.contains('hidden')) {
                fecharModalDados();
            }
            if (alterarSenhaModal && !alterarSenhaModal.classList.contains('hidden')) {
                fecharModalSenha();
            }
        }
    });
});
</script>
