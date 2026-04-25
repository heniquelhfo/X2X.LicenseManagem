<?php
/**
 * Job de expiração automática de licenças
 *
 * Atualiza status_licenca e status_assinatura para Expirada quando data_termino_validade < hoje
 * e a licença não é vitalícia. Executar via cron (ex.: diariamente):
 * 0 2 * * * php /caminho/para/LicenseManager/cron/expirar_licencas.php
 */

if (php_sapi_name() !== 'cli') {
    die('Executar apenas via CLI.');
}

$baseDir = dirname(__DIR__);
require_once $baseDir . '/includes/env_loader.php';
require_once $baseDir . '/includes/db_connection.php';

if (!isset($pdo)) {
    fwrite(STDERR, "Erro: conexão com o banco não disponível.\n");
    exit(1);
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    $hasVitalicia = (bool) $pdo->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'licencas' AND COLUMN_NAME = 'vitalicia'")->fetch();
    $hasStatusAssinatura = (bool) $pdo->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'licencas' AND COLUMN_NAME = 'status_assinatura'")->fetch();

    if ($hasStatusAssinatura) {
        $setClause = "SET status_licenca = 'Expirada', status_assinatura = 'expirada'";
    } else {
        $setClause = "SET status_licenca = 'Expirada'";
    }
    $whereClause = "WHERE data_termino_validade IS NOT NULL AND data_termino_validade < CURDATE() AND status_licenca != 'Expirada'";
    if ($hasVitalicia) {
        $whereClause .= " AND (vitalicia IS NULL OR vitalicia = 0)";
    }
    $stmt = $pdo->prepare("UPDATE licencas " . $setClause . " " . $whereClause);
    $stmt->execute();
    $count = $stmt->rowCount();
    echo date('Y-m-d H:i:s') . " - Licenças expiradas: {$count}\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Erro: " . $e->getMessage() . "\n");
    exit(1);
}
