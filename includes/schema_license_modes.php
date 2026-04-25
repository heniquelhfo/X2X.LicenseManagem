<?php
/**
 * Garante colunas/tabelas do controlo de licença (modo station/system/volume).
 * Idempotente: seguro chamar em cada pedido após db_connection.
 */

function pdo_column_exists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
    );
    $stmt->execute(['t' => $table, 'c' => $column]);
    $cache[$key] = ((int) $stmt->fetchColumn()) > 0;
    return $cache[$key];
}

function pdo_table_exists(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
    );
    $stmt->execute(['t' => $table]);
    $cache[$table] = ((int) $stmt->fetchColumn()) > 0;
    return $cache[$table];
}

/**
 * Aplica ALTER/CREATE em falta (uma vez por pedido PHP).
 */
function ensure_license_modes_schema(PDO $pdo): void
{
    static $applied = false;
    if ($applied) {
        return;
    }

    if (!pdo_table_exists($pdo, 'produtos')) {
        $applied = true;
        return;
    }

    if (!pdo_column_exists($pdo, 'produtos', 'modo_controle_licenca')) {
        $pdo->exec(
            "ALTER TABLE produtos ADD COLUMN modo_controle_licenca VARCHAR(20) NOT NULL DEFAULT 'station'
             COMMENT 'station|system|volume' AFTER ativo"
        );
    }

    if (pdo_table_exists($pdo, 'licencas') && !pdo_column_exists($pdo, 'licencas', 'modo_controle_licenca')) {
        $pdo->exec(
            "ALTER TABLE licencas ADD COLUMN modo_controle_licenca VARCHAR(20) DEFAULT NULL
             COMMENT 'NULL = herda do produto' AFTER produto_id"
        );
    }

    if (!pdo_table_exists($pdo, 'licenca_volume_periodo')) {
        $pdo->exec(
            'CREATE TABLE licenca_volume_periodo (
              id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              licenca_id BIGINT UNSIGNED NOT NULL,
              periodo_inicio DATE NOT NULL,
              periodo_fim DATE DEFAULT NULL COMMENT \'NULL = sem data fim no período\',
              data_renovacao DATE DEFAULT NULL,
              full_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
              consumed_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
              unidade VARCHAR(50) NOT NULL DEFAULT \'pages\' COMMENT \'pages, documents, etc.\',
              ativo TINYINT(1) NOT NULL DEFAULT 1,
              data_criacao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              KEY idx_lvp_licenca_ativo (licenca_id, ativo),
              KEY idx_lvp_datas (licenca_id, periodo_inicio, periodo_fim),
              CONSTRAINT fk_lvp_licenca FOREIGN KEY (licenca_id) REFERENCES licencas (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    if (pdo_table_exists($pdo, 'licenca_modulos') && !pdo_column_exists($pdo, 'licenca_modulos', 'volume_quota')) {
        $pdo->exec(
            "ALTER TABLE licenca_modulos ADD COLUMN volume_quota INT UNSIGNED NOT NULL DEFAULT 0
             COMMENT 'Quota volume modelo por modulo (periodo em detalhes)' AFTER quantidade"
        );
    }

    if (pdo_table_exists($pdo, 'licenca_volume_periodo') && pdo_table_exists($pdo, 'modulos') && !pdo_table_exists($pdo, 'licenca_volume_periodo_modulo')) {
        $pdo->exec(
            'CREATE TABLE licenca_volume_periodo_modulo (
              id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              volume_periodo_id BIGINT UNSIGNED NOT NULL,
              modulo_id INT UNSIGNED NOT NULL,
              full_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
              consumed_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
              PRIMARY KEY (id),
              UNIQUE KEY uk_vpm_period_mod (volume_periodo_id, modulo_id),
              KEY idx_vpm_period (volume_periodo_id),
              CONSTRAINT fk_vpm_period FOREIGN KEY (volume_periodo_id) REFERENCES licenca_volume_periodo (id) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT fk_vpm_modulo FOREIGN KEY (modulo_id) REFERENCES modulos (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    $applied = true;
}
