<?php
/**
 * Arquivo de Conexão com o Banco de Dados
 *
 * Utiliza variáveis de ambiente quando disponíveis (.env ou getenv).
 * Em produção, configure DB_* via .env ou variáveis de ambiente do servidor.
 */

require_once __DIR__ . '/env_loader.php';

// Fallbacks apenas quando a variável não estiver definida (ex.: sem arquivo .env).
// Para produção, use .env e defina DB_PASS; sem .env, o fallback abaixo mantém compatibilidade.
$db_host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$db_name = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'x2x_licensemanager';
$db_user = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
  $db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'j1c0e0s3m8v4';
$charset = getenv('DB_CHARSET') !== false ? getenv('DB_CHARSET') : 'utf8mb4';
$db_port = getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306';

$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

//$db_host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'x2x_licmanager.mysql.dbaas.com.br';
//$db_name = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'x2x_licmanager';
//$db_user = getenv('DB_USER') !== false ? getenv('DB_USER') : 'x2x_licmanager';
//$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'mMZHq2T1o#dAwp';
//$charset = getenv('DB_CHARSET') !== false ? getenv('DB_CHARSET') : 'utf8mb4';
//$db_port = getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306';

//$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=$charset"; // Adicionada a porta à DSN
//$options = [
//    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lança exceções em caso de erros
//    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retorna arrays associativos por padrão
//    PDO::ATTR_EMULATE_PREPARES   => false,                  // Desabilita a emulação de prepared statements
//];



$pdo = null;
try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    $pdo = null;
    $msg = $e->getMessage();
    error_log('License Manager - Erro de conexão BD: ' . $msg);
    $is_dev = (getenv('APP_ENV') !== false && getenv('APP_ENV') === 'development');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Erro de conexão</title></head><body style="font-family:sans-serif;max-width:600px;margin:2rem auto;padding:1rem;">';
    echo '<h1>Erro de conexão com o banco de dados</h1>';
    echo '<p>Não foi possível conectar ao banco de dados. Tente novamente mais tarde ou entre em contato com o administrador do sistema.</p>';
    if ($is_dev) {
        echo '<p>Verifique o arquivo <code>.env</code> na raiz do projeto (ou as variáveis DB_HOST, DB_NAME, DB_USER, DB_PASS).</p>';
        echo '<p><strong>Configuração em uso:</strong> host=<code>' . htmlspecialchars($db_host) . '</code>, porta=<code>' . htmlspecialchars($db_port) . '</code>, banco=<code>' . htmlspecialchars($db_name) . '</code>, usuário=<code>' . htmlspecialchars($db_user) . '</code>.</p>';
        echo '<p><strong>Detalhe:</strong> <code>' . htmlspecialchars($msg) . '</code></p>';
        $is_access_denied = (strpos($msg, '1045') !== false || stripos($msg, 'Access denied') !== false);
        $is_remote_host = ($db_host !== 'localhost' && $db_host !== '127.0.0.1');
        echo '<hr><p><strong>Dicas:</strong></p><ul>';
        if ($is_access_denied) {
            echo '<li><strong>Access denied (1045):</strong> confira a <strong>senha</strong> em <code>DB_PASS=</code> no .env (sem espaços antes/depois do sinal de igual).</li>';
            if ($is_remote_host) {
                echo '<li><strong>Banco remoto/DBAAS:</strong> no painel do provedor, verifique se o IP de origem da conexão está na <strong>lista de IPs permitidos</strong> (whitelist).</li>';
            }
        }
        echo '<li>Se não existir <code>.env</code>, copie <code>.env.example</code> para <code>.env</code> e preencha DB_HOST, DB_NAME, DB_USER, DB_PASS.</li>';
        echo '<li>Confirme que o MySQL/MariaDB está em execução e que o banco existe.</li>';
        echo '<li>No WAMP/XAMPP local, o usuário <code>root</code> costuma ter senha vazia: use <code>DB_PASS=</code> no .env.</li>';
        echo '</ul>';
    } else {
        echo '<p><small>Detalhes técnicos foram registrados no log do servidor.</small></p>';
    }
    echo '</body></html>';
    exit;
}

require_once __DIR__ . '/schema_license_modes.php';
try {
    ensure_license_modes_schema($pdo);
} catch (Throwable $e) {
    error_log('License Manager - ensure_license_modes_schema: ' . $e->getMessage());
}

?>
