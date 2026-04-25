<?php
/**
 * Aplica a migration: produto_modulos (módulos por produto) e quantidade em licenca_modulos.
 * Executar uma vez: php run_migration_modulos_por_produto.php
 */

$baseDir = dirname(__DIR__);
require_once $baseDir . '/includes/env_loader.php';
require_once $baseDir . '/includes/db_connection.php';

if (!isset($pdo)) {
    die("Erro: conexão com o banco não disponível.\n");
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

echo "=== Migration módulos por produto ===\n";

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `produto_modulos` (
      `produto_id` BIGINT UNSIGNED NOT NULL,
      `modulo_id` INT UNSIGNED NOT NULL,
      PRIMARY KEY (`produto_id`, `modulo_id`),
      KEY `fk_pm_modulo` (`modulo_id`),
      CONSTRAINT `fk_produto_modulos_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_produto_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela produto_modulos: OK\n";

    if (!columnExists($pdo, 'licenca_modulos', 'quantidade')) {
        $pdo->exec("ALTER TABLE `licenca_modulos` ADD COLUMN `quantidade` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `modulo_id`");
        echo "licenca_modulos.quantidade: adicionado\n";
    } else {
        echo "licenca_modulos.quantidade: já existe\n";
    }

    if (tableExists($pdo, 'produto_modulos')) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM produto_modulos");
        $count = (int) $stmt->fetchColumn();
        if ($count === 0) {
            $pdo->exec("INSERT IGNORE INTO produto_modulos (produto_id, modulo_id) SELECT p.id, m.id FROM produtos p CROSS JOIN modulos m WHERE m.ativo = 1");
            echo "Backfill produto_modulos: executado\n";
        } else {
            echo "produto_modulos já possui registros; backfill ignorado.\n";
        }
    }

    echo "\nMigration concluída com sucesso.\n";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    exit(1);
}
