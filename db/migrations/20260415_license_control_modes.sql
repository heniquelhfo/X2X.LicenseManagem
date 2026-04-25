-- Controlo de licença: modo station / system / volume + tabela de quota por período.
-- Idempotente: pode voltar a executar no phpMyAdmin sem erro 1060 (coluna duplicada).

SET @db := DATABASE();

-- produtos.modo_controle_licenca
SET @s := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'produtos' AND COLUMN_NAME = 'modo_controle_licenca') > 0,
    'SELECT ''produtos.modo_controle_licenca já existe'' AS msg',
    'ALTER TABLE produtos ADD COLUMN modo_controle_licenca VARCHAR(20) NOT NULL DEFAULT ''station'' COMMENT ''station|system|volume'' AFTER ativo'
  )
);
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- licencas.modo_controle_licenca
SET @s := (
  SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'licencas' AND COLUMN_NAME = 'modo_controle_licenca') > 0,
    'SELECT ''licencas.modo_controle_licenca já existe'' AS msg',
    'ALTER TABLE licencas ADD COLUMN modo_controle_licenca VARCHAR(20) DEFAULT NULL COMMENT ''NULL = herda do produto'' AFTER produto_id'
  )
);
PREPARE stmt FROM @s;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS licenca_volume_periodo (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  licenca_id BIGINT UNSIGNED NOT NULL,
  periodo_inicio DATE NOT NULL,
  periodo_fim DATE DEFAULT NULL COMMENT 'NULL = sem data fim no período',
  data_renovacao DATE DEFAULT NULL,
  full_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  consumed_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  unidade VARCHAR(50) NOT NULL DEFAULT 'pages' COMMENT 'pages, documents, etc.',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  data_criacao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lvp_licenca_ativo (licenca_id, ativo),
  KEY idx_lvp_datas (licenca_id, periodo_inicio, periodo_fim),
  CONSTRAINT fk_lvp_licenca FOREIGN KEY (licenca_id) REFERENCES licencas (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
