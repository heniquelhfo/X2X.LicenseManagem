-- Precificação: regras por produto + tipo de licença + faixa; preços add-on por módulo

CREATE TABLE IF NOT EXISTS `precificacao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` BIGINT UNSIGNED NOT NULL,
  `tipo_licenca_id` INT UNSIGNED NULL DEFAULT NULL,
  `nome_faixa` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Ex.: 1-10 usuários, 11-50 usuários',
  `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `moeda` CHAR(3) NOT NULL DEFAULT 'BRL',
  `periodicidade` VARCHAR(20) NOT NULL DEFAULT 'anual' COMMENT 'anual, mensal, unico, por_usuario, por_instancia',
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `observacoes` TEXT NULL,
  `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_precificacao_produto` (`produto_id`),
  KEY `idx_precificacao_tipo` (`tipo_licenca_id`),
  CONSTRAINT `fk_precificacao_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_precificacao_tipo` FOREIGN KEY (`tipo_licenca_id`) REFERENCES `tipos_licenca` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `modulo_precos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `modulo_id` INT UNSIGNED NOT NULL,
  `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `moeda` CHAR(3) NOT NULL DEFAULT 'BRL',
  `periodicidade` VARCHAR(20) NOT NULL DEFAULT 'anual',
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_modulo_precos_modulo` (`modulo_id`),
  CONSTRAINT `fk_modulo_precos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
