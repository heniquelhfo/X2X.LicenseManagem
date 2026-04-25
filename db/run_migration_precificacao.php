<?php
/**
 * Aplica a migration de precificação (tabelas precificacao e modulo_precos).
 * Pré-requisito: tabelas produtos, tipos_licenca e modulos existirem (execute run_migration_modelos_licenca.php antes).
 */

$baseDir = dirname(__DIR__);
require_once $baseDir . '/includes/env_loader.php';
require_once $baseDir . '/includes/db_connection.php';

if (!isset($pdo)) {
    die("Erro: conexão com o banco não disponível.\n");
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Migration precificação ===\n";

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `precificacao` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `produto_id` BIGINT UNSIGNED NOT NULL,
      `tipo_licenca_id` INT UNSIGNED NULL DEFAULT NULL,
      `nome_faixa` VARCHAR(100) NULL DEFAULT NULL,
      `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      `moeda` CHAR(3) NOT NULL DEFAULT 'BRL',
      `periodicidade` VARCHAR(20) NOT NULL DEFAULT 'anual',
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      `observacoes` TEXT NULL,
      `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_precificacao_produto` (`produto_id`),
      KEY `idx_precificacao_tipo` (`tipo_licenca_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela precificacao: OK\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `modulo_precos` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `modulo_id` INT UNSIGNED NOT NULL,
      `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      `moeda` CHAR(3) NOT NULL DEFAULT 'BRL',
      `periodicidade` VARCHAR(20) NOT NULL DEFAULT 'anual',
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_modulo_precos_modulo` (`modulo_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela modulo_precos: OK\n";

    echo "\nMigration precificação concluída.\n";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    if (strpos($e->getMessage(), 'tipos_licenca') !== false || strpos($e->getMessage(), 'modulos') !== false) {
        echo "Execute antes: db/run_migration_modelos_licenca.php\n";
    }
    exit(1);
}
