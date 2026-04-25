<?php
/**
 * Diagnóstico: schema e guia de testes para modo station/system/volume e quota volume.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';
require_once __DIR__ . '/../includes/admin_functions.php';

if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../includes/schema_license_modes.php';

$page_title = 'Diagnóstico — Controlo de licenças';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';

$checks = [];
$dbName = null;
try {
    $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
    $checks[] = ['ok' => true, 'label' => 'Ligação PDO', 'detail' => 'Base ativa: ' . htmlspecialchars((string) $dbName)];
} catch (Throwable $e) {
    $checks[] = ['ok' => false, 'label' => 'Ligação PDO', 'detail' => $e->getMessage()];
}

foreach (
    [
        ['produtos', 'modo_controle_licenca'],
        ['licencas', 'modo_controle_licenca'],
    ] as $pair
) {
    [$tbl, $col] = $pair;
    try {
        $ex = pdo_column_exists($pdo, $tbl, $col);
        $checks[] = [
            'ok' => $ex,
            'label' => "$tbl.$col",
            'detail' => $ex ? 'Coluna presente.' : 'Em falta — execute a migração ou recarregue a app (auto-migrate em db_connection).',
        ];
    } catch (Throwable $e) {
        $checks[] = ['ok' => false, 'label' => "$tbl.$col", 'detail' => $e->getMessage()];
    }
}

try {
    $t = pdo_table_exists($pdo, 'licenca_volume_periodo');
    $checks[] = [
        'ok' => $t,
        'label' => 'Tabela licenca_volume_periodo',
        'detail' => $t ? 'Existe.' : 'Em falta.',
    ];
} catch (Throwable $e) {
    $checks[] = ['ok' => false, 'label' => 'Tabela licenca_volume_periodo', 'detail' => $e->getMessage()];
}

try {
    $t2 = pdo_table_exists($pdo, 'licenca_volume_periodo_modulo');
    $checks[] = [
        'ok' => $t2,
        'label' => 'Tabela licenca_volume_periodo_modulo',
        'detail' => $t2 ? 'Existe (quota volume por módulo).' : 'Em falta — recarregue a app ou execute a migração SQL.',
    ];
} catch (Throwable $e) {
    $checks[] = ['ok' => false, 'label' => 'Tabela licenca_volume_periodo_modulo', 'detail' => $e->getMessage()];
}

$probeSelect = null;
try {
    $pdo->query('SELECT id, modo_controle_licenca FROM produtos LIMIT 1');
    $probeSelect = true;
} catch (Throwable $e) {
    $probeSelect = false;
    $checks[] = ['ok' => false, 'label' => 'SELECT produtos.modo_controle_licenca', 'detail' => $e->getMessage()];
}
if ($probeSelect === true) {
    $checks[] = ['ok' => true, 'label' => 'SELECT produtos.modo_controle_licenca', 'detail' => 'Query válida (admin/produtos.php não deve dar 1054).'];
}

/** Caminho sugerido para CLI (PowerShell) quando `php` não está no PATH. */
$phpExeForCli = '';
if (defined('PHP_BINARY') && PHP_BINARY !== '' && is_file(PHP_BINARY)) {
    $phpExeForCli = PHP_BINARY;
}
$wampPhpExample = 'C:\\wamp64\\bin\\php\\php8.3.28\\php.exe';
$phpExeDisplay = $phpExeForCli !== '' ? $phpExeForCli : $wampPhpExample;

$script = $_SERVER['SCRIPT_NAME'] ?? '';
$baseAdmin = rtrim(dirname($script), '/\\');
$baseProject = rtrim(dirname($baseAdmin), '/\\');
$origin = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$apiBase = $origin . $baseProject . '/api';

?>
<div class="flex-1 flex flex-col overflow-hidden">
    <header class="bg-gray-800 text-white shadow p-4 flex justify-between items-center">
        <h1 class="text-2xl font-semibold"><?php echo htmlspecialchars($page_title); ?></h1>
        <a href="produtos.php" class="glass-light hover:bg-gray-700 text-gray-300 font-bold py-2 px-4 rounded-lg text-sm">← Produtos</a>
    </header>
    <main class="flex-1 overflow-auto bg-primary-dark p-6 text-gray-300">
        <div class="container mx-auto max-w-4xl space-y-8">

            <section class="glass p-6 rounded-lg">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Estado do schema</h2>
                <ul class="space-y-2">
                    <?php foreach ($checks as $c): ?>
                    <li class="flex items-start gap-2">
                        <span class="<?php echo $c['ok'] ? 'text-green-400' : 'text-red-400'; ?>"><?php echo $c['ok'] ? '✓' : '✗'; ?></span>
                        <span><strong><?php echo htmlspecialchars($c['label']); ?>:</strong> <?php echo htmlspecialchars($c['detail']); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="glass p-6 rounded-lg">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Testes manuais (admin)</h2>
                <ol class="list-decimal list-inside space-y-2 text-sm">
                    <li><strong>Produto:</strong> em <a href="produtos.php" class="text-yellow-400 hover:underline">Produtos</a>, edite um produto e defina modo <code>volume</code> (ou deixe <code>station</code> e sobrescreva na licença).</li>
                    <li><strong>Licença:</strong> em <a href="licencas.php" class="text-yellow-400 hover:underline">Licenças</a>, modo “Volume” ou “Herda do produto” com produto em volume.</li>
                    <li><strong>Período de quota:</strong> abra <a href="licencas.php" class="text-yellow-400 hover:underline">Licenças</a> → detalhes da licença → secção “Quota volume”; crie período com início ≤ hoje, <code>full_count</code> &gt; 0.</li>
                    <li><strong>Volume por módulo:</strong> no mesmo formulário, preencha “Quota no período” para os módulos desejados (&gt; 0). A API devolve <code>data.volume.modules</code> (código, <code>remaining</code>, <code>entitlement_quantidade</code>, etc.) e o consumo usa <code>volume_por_modulo</code> em JSON no <code>report_usage</code>.</li>
                    <li><strong>API validate:</strong> com Postman ou curl, chame <code>validate_license.php</code>; no JSON <code>data</code> deve aparecer <code>modo_controle_licenca</code>, <code>station</code> e, em volume com período, <code>volume.remaining</code> (soma dos módulos se houver quotas por módulo).</li>
                    <li><strong>Sem período (volume):</strong> remova/desative períodos ativos — a validação deve devolver <code>license_status: volume_not_configured</code>.</li>
                    <li><strong>Quota esgotada:</strong> período global esgotado ou todos os módulos com quota a 0 — <code>volume_exhausted</code>.</li>
                </ol>
            </section>

            <section class="glass p-6 rounded-lg">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Exemplos curl (ajuste URL e chaves)</h2>
                <p class="text-sm text-gray-400 mb-2">Base calculada para este pedido: <code class="text-yellow-200"><?php echo htmlspecialchars($apiBase); ?></code></p>
                <pre class="bg-gray-900 p-4 rounded text-xs text-green-300 overflow-x-auto">curl -sS -X POST "<?php echo htmlspecialchars($apiBase); ?>/validate_license.php" \
  -d "license_key=LIC-SEU-CODIGO" \
  -d "hardware_id=HW-TESTE-001"</pre>
                <pre class="bg-gray-900 p-4 rounded text-xs text-green-300 overflow-x-auto mt-3">curl -sS -X POST "<?php echo htmlspecialchars($apiBase); ?>/report_usage.php" \
  -d "license_key=LIC-SEU-CODIGO" \
  -d "hardware_id=HW-TESTE-001" \
  -d "volume_unidades=10"</pre>
                <p class="text-xs text-gray-500 mt-2">Com quotas por módulo no período ativo, use <code>volume_por_modulo</code> (JSON) em vez de <code>volume_unidades</code>:</p>
                <pre class="bg-gray-900 p-4 rounded text-xs text-green-300 overflow-x-auto mt-2">curl -sS -X POST "<?php echo htmlspecialchars($apiBase); ?>/report_usage.php" \
  -d "license_key=LIC-SEU-CODIGO" \
  -d "hardware_id=HW-TESTE-001" \
  --data-urlencode 'volume_por_modulo={"OCR":10,"DocProcessing.API":1}'</pre>
                <p class="text-xs text-gray-500 mt-2">Se <code>API_SECRET_KEY</code> estiver definido no .env, envie o header <code>X-API-Key: …</code> conforme a documentação do projeto.</p>
            </section>

            <section class="glass p-6 rounded-lg">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">PHPUnit</h2>
                <p class="text-sm mb-2">No PowerShell, se <code>php</code> e <code>composer</code> derem “não reconhecido”, o WAMP não colocou o PHP no PATH. Use o executável completo (ajuste a pasta <code>php8.x.x</code> à sua instalação em <code>C:\wamp64\bin\php\</code>):</p>
                <?php if ($phpExeForCli !== ''): ?>
                <p class="text-xs text-gray-400 mb-2">PHP detetado neste pedido (pode usar o mesmo ficheiro no terminal): <code class="text-yellow-200 break-all"><?php echo htmlspecialchars($phpExeForCli); ?></code></p>
                <?php endif; ?>
                <pre class="bg-gray-900 p-4 rounded text-xs text-green-300 overflow-x-auto">cd C:\wamp64\www\site\LicenseManager
&amp; "<?php echo htmlspecialchars(str_replace('/', '\\', $phpExeDisplay), ENT_NOQUOTES, 'UTF-8'); ?>" composer.phar install
&amp; "<?php echo htmlspecialchars(str_replace('/', '\\', $phpExeDisplay), ENT_NOQUOTES, 'UTF-8'); ?>" vendor\bin\phpunit tests\Unit\LicenseServiceVolumeTest.php
&amp; "<?php echo htmlspecialchars(str_replace('/', '\\', $phpExeDisplay), ENT_NOQUOTES, 'UTF-8'); ?>" vendor\bin\phpunit tests\Unit\LicenseServiceTest.php</pre>
                <p class="text-xs text-gray-500 mt-2"><strong>Composer:</strong> se não tiver <code>composer</code> global, descarregue <a href="https://getcomposer.org/download/" class="text-yellow-400 hover:underline" target="_blank" rel="noopener">composer.phar</a> para a raiz do projeto e use o comando acima, ou instale o Composer para Windows e adicione-o ao PATH.</p>
                <p class="text-xs text-gray-500 mt-2"><code>LicenseServiceVolumeTest.php</code> cobre modo volume e <code>reportVolumeConsumption</code>.</p>
            </section>

        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
