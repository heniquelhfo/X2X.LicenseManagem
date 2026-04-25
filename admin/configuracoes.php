<?php
/**
 * Página de Configurações do Sistema
 *
 * Permite ao administrador ajustar diversas configurações globais do sistema.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php'; 
require_once __DIR__ . '/../includes/audit_log_helper.php'; 
require_once __DIR__ . '/../includes/config_helper.php'; // Para get_config_value


$mensagem_feedback = '';
$tipo_feedback = ''; // Para controlar a cor do feedback

// Valores padrão caso não existam no banco
$config_padrao = [
    'nome_aplicacao' => 'X2X License Manager',
    'email_suporte' => 'suporte@x2xsystem.com.br',
    'api_url_base' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/api/',
    'dias_notificacao_expiracao' => 30,
    'permitir_registro_clientes' => '0', // Usar string '0' ou '1' para booleano
    // Adicionar configurações SMTP padrão aqui
    'smtp_host' => '',
    'smtp_port' => '587',
    'smtp_secure' => 'tls', // 'tls', 'ssl', ou 'none'
    'smtp_auth' => '1',     // '1' para true, '0' para false
    'smtp_user' => '',
    'smtp_pass' => '',
    'smtp_from_email' => '',
    'smtp_from_name' => 'License Manager'
];

// Carregar configurações do banco de dados
$config_from_db = [];

// Carregar configurações do banco de dados
try {
    $stmt_load = $pdo->query("SELECT chave_config, valor_config FROM configuracoes");
    while ($row = $stmt_load->fetch(PDO::FETCH_ASSOC)) {
        $config_from_db[$row['chave_config']] = $row['valor_config'];
    }
} catch (PDOException $e) {
    $mensagem_feedback = 'Erro ao carregar configurações: ' . $e->getMessage();
    $tipo_feedback = 'error';
    // Em caso de erro ao carregar do DB, $config_from_db permanecerá vazio,
    // e $config usará apenas $config_padrao.
}

// Mescla os padrões com o que veio do banco.
// Chaves em $config_from_db (vindas do banco) sobrescreverão as de $config_padrao.
// Chaves que existem apenas em $config_padrao serão mantidas.
// Chaves que existem apenas em $config_from_db (se houver alguma não definida no padrão) serão adicionadas.
$config = array_merge($config_padrao, $config_from_db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novas_configs = [
        'nome_aplicacao' => trim($_POST['nome_aplicacao'] ?? $config['nome_aplicacao']),
        'email_suporte' => trim($_POST['email_suporte'] ?? $config['email_suporte']),
        'api_url_base' => rtrim(trim($_POST['api_url_base'] ?? $config['api_url_base']), '/') . '/', // Garante barra no final
        'dias_notificacao_expiracao' => (int)($_POST['dias_notificacao_expiracao'] ?? $config['dias_notificacao_expiracao']),
        'permitir_registro_clientes' => isset($_POST['permitir_registro_clientes']) ? '1' : '0',
        // Novas configs SMTP
        'smtp_host' => trim($_POST['smtp_host'] ?? $config['smtp_host']),
        'smtp_port' => trim($_POST['smtp_port'] ?? $config['smtp_port']),
        'smtp_secure' => trim($_POST['smtp_secure'] ?? $config['smtp_secure']),
        'smtp_auth' => isset($_POST['smtp_auth']) ? '1' : '0',
        'smtp_user' => trim($_POST['smtp_user'] ?? $config['smtp_user']),
        'smtp_pass' => !empty(trim($_POST['smtp_pass'] ?? '')) ? trim($_POST['smtp_pass']) : $config['smtp_pass'], // Só atualiza se não estiver vazio
        'smtp_from_email' => trim($_POST['smtp_from_email'] ?? $config['smtp_from_email']),
        'smtp_from_name' => trim($_POST['smtp_from_name'] ?? $config['smtp_from_name'])
    ];

    // Validação simples
    if (empty($novas_configs['nome_aplicacao'])) {
        $mensagem_feedback = 'O nome da aplicação não pode estar vazio.';
        $tipo_feedback = 'error';
    } elseif (!filter_var($novas_configs['email_suporte'], FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback = 'O e-mail de suporte fornecido não é válido.';
        $tipo_feedback = 'error';
    } elseif (!filter_var($novas_configs['api_url_base'], FILTER_VALIDATE_URL)) {
        $mensagem_feedback = 'A URL base da API fornecida não é válida.';
        $tipo_feedback = 'error';
    } elseif ($novas_configs['dias_notificacao_expiracao'] < 0) {
        $mensagem_feedback = 'O número de dias para notificação de expiração não pode ser negativo.';
        $tipo_feedback = 'error';
    } elseif (!empty($novas_configs['smtp_host']) && !filter_var($novas_configs['smtp_from_email'], FILTER_VALIDATE_EMAIL)) {
        $mensagem_feedback = 'Se o Host SMTP estiver preenchido, o E-mail Remetente (SMTP) deve ser um e-mail válido.';
        $tipo_feedback = 'error';
    } elseif (!empty($novas_configs['smtp_host']) && empty($novas_configs['smtp_from_name'])) {
        $mensagem_feedback = 'Se o Host SMTP estiver preenchido, o Nome Remetente (SMTP) é obrigatório.';
        $tipo_feedback = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            // CORREÇÃO APLICADA AQUI: Usar VALUES(nome_da_coluna) no ON DUPLICATE KEY UPDATE
            $sql_upsert = "INSERT INTO configuracoes (chave_config, valor_config) VALUES (:chave, :valor)
                           ON DUPLICATE KEY UPDATE valor_config = VALUES(valor_config)";
            $stmt_save = $pdo->prepare($sql_upsert);

            $alteracoes_efetivas = [];
            foreach ($novas_configs as $chave => $valor) {
                // Salva apenas se o valor mudou ou se a chave não existia antes (para novas configs)
                // Para a senha, só atualiza se um novo valor foi fornecido e é diferente do placeholder (se houver)
                if ($chave === 'smtp_pass') {
                    if (!empty($valor) && $valor !== '********' && $valor !== $config[$chave]) { // Não salva se for o placeholder ou igual ao valor antigo
                        $stmt_save->execute(['chave' => $chave, 'valor' => (string)$valor]); // Salva a senha real
                        $alteracoes_efetivas[$chave] = '********'; // Loga como alterada, mas não o valor
                    }
                } elseif (!isset($config[$chave]) || $config[$chave] !== (string)$valor) { // Compara como string para consistência                
                //if (!isset($config[$chave]) || $config[$chave] !== (string)$valor) { // Compara como string para consistência
                    $stmt_save->execute(['chave' => $chave, 'valor' => (string)$valor]);
                    $alteracoes_efetivas[$chave] = $valor;
                }
                $config[$chave] = (string)$valor; // Atualiza o array $config localmente
            }
            
            $pdo->commit();

            if (!empty($alteracoes_efetivas)) {
                registrar_log_admin(
                    $pdo,
                    "Atualização de Configurações do Sistema",
                    "Configuracao",
                    null, 
                    ['configuracoes_alteradas' => $alteracoes_efetivas]
                );        
                $mensagem_feedback = 'Configurações salvas com sucesso!';
                $tipo_feedback = 'success';
            } else {
                $mensagem_feedback = 'Nenhuma alteração detectada nas configurações.';
                $tipo_feedback = 'info';
            }

        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem_feedback = 'Erro ao salvar configurações: ' . $e->getMessage();
            $tipo_feedback = 'error';
        }
    }
}

$page_title = 'Configurações do Sistema';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<!-- Conteúdo Principal da Página de Configurações -->
<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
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

            <!-- <form action="configuracoes.php" method="POST">
                <div class="glass p-8 rounded-lg shadow-xl">
                    <h2 class="text-xl font-bold text-white mb-6 border-b border-gray-700 pb-3">Configurações Gerais</h2>
                     -->
            <!-- Tabs Navigation -->
            <div class="border-b border-gray-700 mb-6">
                <div class="flex space-x-8">
                    <button type="button" class="tab-button pb-2 font-medium text-yellow-500 border-b-2 border-yellow-500" data-tab="geral">
                        <i class="fas fa-cogs mr-2"></i>Geral
                    </button>
                    <button type="button" class="tab-button pb-2 font-medium text-gray-400 hover:text-yellow-500 transition" data-tab="smtp">
                        <i class="fas fa-envelope mr-2"></i>E-mail (SMTP)
                    </button>
                </div>
            </div>

            <form action="configuracoes.php" method="POST">
                <div id="tab-content-geral" class="tab-pane active-tab">
                    <div class="glass p-8 rounded-lg shadow-xl">
                        <h2 class="text-xl font-bold text-white mb-6 border-b border-gray-700 pb-3">Configurações Gerais</h2>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="nome_aplicacao">Nome da Aplicação</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="nome_aplicacao" name="nome_aplicacao" type="text" value="<?php echo htmlspecialchars($config['nome_aplicacao']); ?>">
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="email_suporte">E-mail de Suporte</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="email_suporte" name="email_suporte" type="email" value="<?php echo htmlspecialchars($config['email_suporte']); ?>">
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="api_url_base">URL Base da API</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="api_url_base" name="api_url_base" type="url" value="<?php echo htmlspecialchars($config['api_url_base']); ?>">
                        <p class="text-xs text-gray-500 mt-1">Ex: <?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? 'seusite.com') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/api/'; ?></p>
                    </div>
                    <div class="mb-6">
                        <label class="block text-gray-400 mb-2" for="dias_notificacao_expiracao">Notificar Expiração (dias antes)</label>
                        <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="dias_notificacao_expiracao" name="dias_notificacao_expiracao" type="number" min="0" value="<?php echo htmlspecialchars($config['dias_notificacao_expiracao']); ?>">
                    </div>
                    <div class="mb-8">
                        <label class="flex items-center">
                            <input type="checkbox" name="permitir_registro_clientes" value="1" class="rounded text-accent-yellow focus:ring-accent-yellow focus:ring-opacity-50 h-5 w-5" <?php echo ($config['permitir_registro_clientes'] == '1') ? 'checked' : ''; ?>>
                            <span class="ml-3 text-gray-400">Permitir auto-registro de clientes (portal)</span>
                        </label>
                    </div>
                    <div class="mt-8 flex items-center">
                        <button class="bg-gradient-to-r from-accent-yellow to-accent-orange text-primary-dark px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                            <i class="fas fa-save mr-2"></i> Salvar Configurações Gerais
                        </button>
                    </div>
                
                    </div> <!-- Fecha o div.glass da aba Geral -->
                </div> <!-- Fecha o div#tab-content-geral -->

                <div id="tab-content-smtp" class="tab-pane hidden">
                    <div class="glass p-8 rounded-lg shadow-xl">
                        <h2 class="text-xl font-bold text-white mb-6 border-b border-gray-700 pb-3">Configurações de E-mail (SMTP)</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_host">Host SMTP</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_host" name="smtp_host" type="text" placeholder="ex: smtp.example.com" value="<?php echo htmlspecialchars($config['smtp_host']); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_port">Porta SMTP</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_port" name="smtp_port" type="number" placeholder="ex: 587" value="<?php echo htmlspecialchars($config['smtp_port']); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_secure">Segurança SMTP</label>
                                <select class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_secure" name="smtp_secure">
                                    <option value="none" <?php echo ($config['smtp_secure'] == 'none') ? 'selected' : ''; ?> class="bg-gray-800">Nenhuma</option>
                                    <option value="tls" <?php echo ($config['smtp_secure'] == 'tls') ? 'selected' : ''; ?> class="bg-gray-800">TLS</option>
                                    <option value="ssl" <?php echo ($config['smtp_secure'] == 'ssl') ? 'selected' : ''; ?> class="bg-gray-800">SSL</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_user">Usuário SMTP</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_user" name="smtp_user" type="text" placeholder="Seu e-mail ou usuário SMTP" value="<?php echo htmlspecialchars($config['smtp_user']); ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_pass">Senha SMTP</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_pass" name="smtp_pass" type="password" placeholder="<?php echo !empty($config['smtp_pass']) ? '******** (preenchida)' : 'Senha do e-mail SMTP'; ?>">
                            </div>
                            <div>
                                <label class="block text-gray-400 mb-2" for="smtp_from_email">E-mail Remetente</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_from_email" name="smtp_from_email" type="email" placeholder="ex: notificacoes@seusite.com" value="<?php echo htmlspecialchars($config['smtp_from_email']); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-gray-400 mb-2" for="smtp_from_name">Nome Remetente</label>
                                <input class="input-field glass-light w-full px-4 py-2 rounded-lg focus:outline-none" id="smtp_from_name" name="smtp_from_name" type="text" placeholder="ex: Nome da Sua Aplicação" value="<?php echo htmlspecialchars($config['smtp_from_name']); ?>">
                            </div>
                             <div class="md:col-span-2">
                                <label class="flex items-center text-gray-300">
                                    <input type="checkbox" name="smtp_auth" value="1" class="rounded text-accent-yellow focus:ring-accent-yellow focus:ring-opacity-50 h-5 w-5" <?php echo ($config['smtp_auth'] == '1') ? 'checked' : ''; ?>>
                                    <span class="ml-3 text-gray-400">Autenticação SMTP Requerida</span>
                                </label>
                            </div>
                        </div>
                        <div class="mt-8 flex items-center">                        
                            <button class="bg-gradient-to-r from-accent-yellow to-accent-orange text-primary-dark px-6 py-2 rounded-lg font-medium hover:opacity-90 transition" type="submit">
                                <i class="fas fa-save mr-2"></i> Salvar Configurações SMTP
                            </button>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </main>
</div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.tab-button');
    const tabPanes = document.querySelectorAll('.tab-pane');

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            const targetTab = this.dataset.tab;

            // Desativa todas as abas e painéis
            tabs.forEach(t => {
                t.classList.remove('text-yellow-500', 'border-yellow-500', 'border-b-2');
                t.classList.add('text-gray-400', 'hover:text-yellow-500');
            });
            tabPanes.forEach(pane => {
                pane.classList.add('hidden');
            });

            // Ativa a aba clicada e seu painel
            this.classList.add('text-yellow-500', 'border-yellow-500', 'border-b-2');
            this.classList.remove('text-gray-400', 'hover:text-yellow-500');
            document.getElementById('tab-content-' + targetTab).classList.remove('hidden');
        });
    });
});
</script>