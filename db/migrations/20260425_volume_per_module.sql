-- Quota de volume por módulo (ligada ao período em licenca_volume_periodo).
-- Idempotente: só cria a tabela se não existir.

SET @db := DATABASE();
SET @exists := (
  SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'licenca_volume_periodo_modulo'
);
SET @sql := IF(@exists = 0,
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
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
