-- Módulos por produto + quantidade na licença
-- Executar uma vez. Ignorar erros "Duplicate column" se já existir.

-- 1. Tabela de associação produto <-> módulos (quais módulos estão disponíveis para cada produto)
CREATE TABLE IF NOT EXISTS `produto_modulos` (
  `produto_id` BIGINT UNSIGNED NOT NULL,
  `modulo_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`produto_id`, `modulo_id`),
  KEY `fk_pm_modulo` (`modulo_id`),
  CONSTRAINT `fk_produto_modulos_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produto_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Quantidade de uso do módulo na licença (ex.: 3 instâncias de OCR)
ALTER TABLE `licenca_modulos` ADD COLUMN `quantidade` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `modulo_id`;

-- 3. Backfill: para cada produto existente, associar todos os módulos ativos (comportamento anterior: todos os módulos disponíveis para todos os produtos)
INSERT IGNORE INTO `produto_modulos` (`produto_id`, `modulo_id`)
  SELECT p.id, m.id FROM produtos p CROSS JOIN modulos m WHERE m.ativo = 1;
