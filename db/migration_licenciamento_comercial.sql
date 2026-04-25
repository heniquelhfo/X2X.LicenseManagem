-- Impostos e encargos aplicáveis; regras de manutenção/suporte; precificação de módulos por produto

CREATE TABLE IF NOT EXISTS `impostos_encargos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL,
  `sigla` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Ex.: ISS, PIS, COFINS',
  `tipo` VARCHAR(20) NOT NULL DEFAULT 'percentual' COMMENT 'percentual ou fixo',
  `valor` DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'Percentual (0-100) ou valor fixo',
  `moeda` CHAR(3) NULL DEFAULT NULL COMMENT 'Para tipo fixo',
  `aplicavel_a` VARCHAR(50) NULL DEFAULT 'geral' COMMENT 'geral, produto, licenca, modulo',
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `ordem_exibicao` INT UNSIGNED NULL DEFAULT 0,
  `observacoes` TEXT NULL,
  `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_impostos_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `regras_comerciais` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) NOT NULL COMMENT 'Ex.: Manutenção evolutiva, Suporte',
  `tipo` VARCHAR(50) NOT NULL DEFAULT 'manutencao_evolutiva' COMMENT 'manutencao_evolutiva, suporte',
  `percentual` DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Percentual sobre base (produto/licença)',
  `aplicavel_a` VARCHAR(50) NOT NULL DEFAULT 'licenca' COMMENT 'produto, licenca, geral',
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `observacoes` TEXT NULL,
  `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_regras_tipo` (`tipo`),
  KEY `idx_regras_ativo` (`ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Precificação de módulos POR PRODUTO (para licença tipo Personalizada)
CREATE TABLE IF NOT EXISTS `precificacao_modulo_produto` (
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
  KEY `idx_pmp_modulo` (`modulo_id`),
  CONSTRAINT `fk_pmp_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pmp_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
