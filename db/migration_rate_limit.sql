-- Tabela para rate limiting da API (por IP ou identificador)
-- Executar manualmente se ainda não existir

CREATE TABLE IF NOT EXISTS `api_rate_limit` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identificador` VARCHAR(128) NOT NULL COMMENT 'IP ou API key hasheada',
  `janela_inicio` DATETIME NOT NULL,
  `quantidade_requisicoes` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_identificador` (`identificador`),
  KEY `idx_janela` (`janela_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
