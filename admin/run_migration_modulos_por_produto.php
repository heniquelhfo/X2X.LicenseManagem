<?php
/**
 * Aplica a migration: produto_modulos e quantidade em licenca_modulos.
 * Acessível pela web apenas para administradores logados.
 * URL: .../admin/run_migration_modulos_por_produto.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db_connection.php';

if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

if (!isset($pdo)) {
    die('Erro: conexão com o banco não disponível.');
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function columnExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$table, $column]);
    return (bool) $stmt->fetch();
}

function tableExists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $stmt->execute([$table]);
    return (bool) $stmt->fetch();
}

$log = [];
$erro = null;

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `produto_modulos` (
      `produto_id` BIGINT UNSIGNED NOT NULL,
      `modulo_id` INT UNSIGNED NOT NULL,
      PRIMARY KEY (`produto_id`, `modulo_id`),
      KEY `fk_pm_modulo` (`modulo_id`),
      CONSTRAINT `fk_produto_modulos_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_produto_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $log[] = 'Tabela produto_modulos: OK';

    if (!columnExists($pdo, 'licenca_modulos', 'quantidade')) {
        $pdo->exec("ALTER TABLE `licenca_modulos` ADD COLUMN `quantidade` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `modulo_id`");
        $log[] = 'Coluna licenca_modulos.quantidade: adicionada';
    } else {
        $log[] = 'Coluna licenca_modulos.quantidade: já existe';
    }

    if (tableExists($pdo, 'produto_modulos')) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM produto_modulos");
        $count = (int) $stmt->fetchColumn();
        if ($count === 0) {
            $pdo->exec("INSERT IGNORE INTO produto_modulos (produto_id, modulo_id) SELECT p.id, m.id FROM produtos p CROSS JOIN modulos m WHERE m.ativo = 1");
            $log[] = 'Backfill produto_modulos: executado';
        } else {
            $log[] = 'produto_modulos já possui registros; backfill ignorado';
        }
    }

    $log[] = 'Migration concluída com sucesso.';
} catch (PDOException $e) {
    $erro = $e->getMessage();
    $log[] = 'Erro: ' . $erro;
}

$page_title = 'Migration - Módulos por produto';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div id="mainContentArea" class="content flex-1 flex flex-col overflow-hidden">
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-primary-dark p-6">
        <div class="container mx-auto max-w-2xl">
            <div class="glass p-6 rounded-lg">
                <h1 class="text-xl font-bold text-white mb-4">Migration: Módulos por produto</h1>
                <?php if ($erro): ?>
                    <div class="bg-red-500 bg-opacity-20 text-red-300 border border-red-700 px-4 py-3 rounded mb-4" role="alert">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php else: ?>
                    <div class="bg-green-500 bg-opacity-20 text-green-300 border border-green-700 px-4 py-3 rounded mb-4" role="alert">
                        Migration executada. Veja o log abaixo.
                    </div>
                <?php endif; ?>
                <pre class="text-gray-300 text-sm bg-gray-800 p-4 rounded overflow-x-auto"><?php echo htmlspecialchars(implode("\n", $log)); ?></pre>
                <p class="mt-4 text-gray-400 text-sm">Você pode remover ou não acessar este arquivo após executar uma vez.</p>
                <a href="licencas.php" class="inline-block mt-4 text-yellow-500 hover:text-yellow-400">← Voltar para Licenças</a>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
