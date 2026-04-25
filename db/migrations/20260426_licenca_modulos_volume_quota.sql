-- Quota de volume "modelo" por módulo na licença (entitlement), além da quantidade.
-- Idempotente.

SET @db := DATABASE();
SET @exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'licenca_modulos' AND COLUMN_NAME = 'volume_quota'
);
SET @sql := IF(@exists = 0,
  'ALTER TABLE licenca_modulos ADD COLUMN volume_quota INT UNSIGNED NOT NULL DEFAULT 0
   COMMENT ''Quota volume modelo por modulo'' AFTER quantidade',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
