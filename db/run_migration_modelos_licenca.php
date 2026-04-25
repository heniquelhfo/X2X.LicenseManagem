<?php
/**
 * Aplica a migration de modelos de licença (tipos_licenca, modulos, licenca_modulos, novas colunas).
 * Verifica colunas existentes antes de ALTER para evitar erro "Duplicate column".
 * Executar uma vez: php run_migration_modelos_licenca.php ou via navegador (proteger em produção).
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

$alterLicencas = [
    'tipo_licenca_id' => "ADD COLUMN `tipo_licenca_id` INT UNSIGNED NULL DEFAULT NULL AFTER `cliente_id`",
    'status_assinatura' => "ADD COLUMN `status_assinatura` VARCHAR(30) NULL DEFAULT 'ativa' AFTER `status_licenca`",
    'vitalicia' => "ADD COLUMN `vitalicia` TINYINT(1) NOT NULL DEFAULT 0 AFTER `data_termino_validade`",
    'versao_software_associada' => "ADD COLUMN `versao_software_associada` VARCHAR(50) NULL DEFAULT NULL AFTER `vitalicia`",
    'limite_processos_demo' => "ADD COLUMN `limite_processos_demo` INT UNSIGNED NULL DEFAULT NULL AFTER `numero_ativacoes_permitidas`",
    'uso_processos_demo' => "ADD COLUMN `uso_processos_demo` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `limite_processos_demo`",
    'numero_usuarios_ativos_reportado' => "ADD COLUMN `numero_usuarios_ativos_reportado` INT UNSIGNED NULL DEFAULT NULL AFTER `numero_usuarios`",
    'api_permite_reutilizacao_slot' => "ADD COLUMN `api_permite_reutilizacao_slot` TINYINT(1) NOT NULL DEFAULT 1 AFTER `observacoes`",
];

echo "=== Migration modelos de licença ===\n";

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tipos_licenca` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `nome` VARCHAR(80) NOT NULL,
      `slug` VARCHAR(50) NOT NULL,
      `descricao` TEXT,
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela tipos_licenca: OK\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `modulos` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `codigo` VARCHAR(50) NOT NULL,
      `nome` VARCHAR(150) NOT NULL,
      `descricao` TEXT,
      `ativo` TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uk_codigo` (`codigo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela modulos: OK\n";

    $pdo->exec("INSERT IGNORE INTO `tipos_licenca` (`id`, `nome`, `slug`, `descricao`, `ativo`) VALUES
    (1, 'Anual', 'anual', 'Licença por 12 meses', 1),
    (2, 'Mensal', 'mensal', 'Licença por 1 mês, renovável', 1),
    (3, 'Vitalícia', 'vitalicia', 'Uso perpétuo da versão contratada', 1),
    (4, 'Por Usuário', 'por_usuario', 'Cobrança conforme número de usuários', 1),
    (5, 'Por Instância', 'por_instancia', 'Uma instalação/instância por licença', 1),
    (6, 'Personalizada', 'personalizada', 'Módulos e recursos definidos sob medida', 1),
    (7, 'Demonstração', 'demonstracao', 'Período de teste com limites', 1)");
    echo "Dados tipos_licenca: OK\n";

    $pdo->exec("INSERT IGNORE INTO `modulos` (`id`, `codigo`, `nome`, `descricao`, `ativo`) VALUES
    (1, 'captura', 'Captura', 'Módulo de captura de documentos', 1),
    (2, 'workflow_designer', 'Workflow Designer', 'Designer de fluxos de trabalho', 1),
    (3, 'ocr', 'OCR', 'Reconhecimento óptico de caracteres', 1),
    (4, 'bpmn', 'BPMN', 'Modelagem BPMN', 1),
    (5, 'engines', 'Engines', 'Motores de processamento', 1)");
    echo "Dados modulos: OK\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `licenca_modulos` (
      `licenca_id` BIGINT UNSIGNED NOT NULL,
      `modulo_id` INT UNSIGNED NOT NULL,
      PRIMARY KEY (`licenca_id`, `modulo_id`),
      KEY `fk_lm_modulo` (`modulo_id`),
      CONSTRAINT `fk_licenca_modulos_licenca` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_licenca_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Tabela licenca_modulos: OK\n";

    foreach ($alterLicencas as $col => $def) {
        if (!columnExists($pdo, 'licencas', $col)) {
            $pdo->exec("ALTER TABLE `licencas` " . $def);
            echo "licencas.{$col}: adicionado\n";
        } else {
            echo "licencas.{$col}: já existe\n";
        }
    }

    if (!columnExists($pdo, 'ativacoes', 'identificador_instancia')) {
        $pdo->exec("ALTER TABLE `ativacoes` ADD COLUMN `identificador_instancia` VARCHAR(255) NULL DEFAULT NULL AFTER `hardware_id`");
        echo "ativacoes.identificador_instancia: adicionado\n";
    } else {
        echo "ativacoes.identificador_instancia: já existe\n";
    }

    echo "\nMigration concluída com sucesso.\n";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    exit(1);
}
