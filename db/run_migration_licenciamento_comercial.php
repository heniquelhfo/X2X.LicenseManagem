<?php
/**
 * Aplica a migration de licenciamento comercial:
 * - impostos_encargos
 * - regras_comerciais (manutenção evolutiva e suporte)
 * - precificacao_modulo_produto (preço de módulo por produto, para licença Personalizada)
 * Pré-requisito: tabelas produtos e modulos (execute run_migration_modelos_licenca.php antes).
 */

$baseDir = dirname(__DIR__);
require_once $baseDir . '/includes/env_loader.php';
require_once $baseDir . '/includes/db_connection.php';

if (!isset($pdo)) {
    die("Erro: conexão com o banco não disponível.\n");
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Migration licenciamento comercial ===\n";

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `impostos_encargos` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `nome` VARCHAR(150) NOT NULL,
      `sigla` VARCHAR(20) NULL DEFAULT NULL,
      `tipo` VARCHAR(20) NOT NULL DEFAULT 'percentual',
      `valor` DECIMAL(12,4) NOT NULL DEFAULT 0,
      `moeda` CHAR(3) NULL DEFAULT NULL,
      `aplicavel_a` VARCHAR(50) NULL DEFAULT 'geral',
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      `ordem_exibicao` INT UNSIGNED NULL DEFAULT 0,
      `observacoes` TEXT NULL,
      `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_impostos_ativo` (`ativo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela impostos_encargos: OK\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `regras_comerciais` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `nome` VARCHAR(150) NOT NULL,
      `tipo` VARCHAR(50) NOT NULL DEFAULT 'manutencao_evolutiva',
      `percentual` DECIMAL(5,2) NOT NULL DEFAULT 0,
      `aplicavel_a` VARCHAR(50) NOT NULL DEFAULT 'licenca',
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      `observacoes` TEXT NULL,
      `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_regras_tipo` (`tipo`),
      KEY `idx_regras_ativo` (`ativo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela regras_comerciais: OK\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `precificacao_modulo_produto` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `produto_id` BIGINT UNSIGNED NOT NULL,
      `modulo_id` INT UNSIGNED NOT NULL,
      `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
      `moeda` CHAR(3) NOT NULL DEFAULT 'BRL',
      `periodicidade` VARCHAR(20) NOT NULL DEFAULT 'anual',
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      `observacoes` TEXT NULL,
      `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
      `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_modulo_produto` (`produto_id`, `modulo_id`),
      KEY `idx_pmp_produto` (`produto_id`),
      KEY `idx_pmp_modulo` (`modulo_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela precificacao_modulo_produto: OK\n";

    echo "\nMigration licenciamento comercial concluída.\n";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    if (strpos($e->getMessage(), 'modulos') !== false || strpos($e->getMessage(), 'produtos') !== false) {
        echo "Execute antes: db/run_migration_modelos_licenca.php\n";
    }
    exit(1);
}
