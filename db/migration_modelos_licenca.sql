-- Migration: Modelos de licença (TiposLicenca, Modulos, LicencaModulos, novos campos)
-- Executar uma vez no banco. Se alguma coluna/tabela já existir, ignorar o erro ou comentar a linha.

-- 1. Tabela de tipos de licença padronizados
CREATE TABLE IF NOT EXISTS `tipos_licenca` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(50) NOT NULL,
  `descricao` TEXT,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tipos_licenca` (`id`, `nome`, `slug`, `descricao`, `ativo`) VALUES
(1, 'Anual', 'anual', 'Licença por 12 meses', 1),
(2, 'Mensal', 'mensal', 'Licença por 1 mês, renovável', 1),
(3, 'Vitalícia', 'vitalicia', 'Uso perpétuo da versão contratada', 1),
(4, 'Por Usuário', 'por_usuario', 'Cobrança conforme número de usuários', 1),
(5, 'Por Instância', 'por_instancia', 'Uma instalação/instância por licença', 1),
(6, 'Personalizada', 'personalizada', 'Módulos e recursos definidos sob medida', 1),
(7, 'Demonstração', 'demonstracao', 'Período de teste com limites', 1);

-- 2. Tabela de módulos/funcionalidades (entitlement)
CREATE TABLE IF NOT EXISTS `modulos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(50) NOT NULL,
  `nome` VARCHAR(150) NOT NULL,
  `descricao` TEXT,
  `ativo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `modulos` (`id`, `codigo`, `nome`, `descricao`, `ativo`) VALUES
(1, 'captura', 'Captura', 'Módulo de captura de documentos', 1),
(2, 'workflow_designer', 'Workflow Designer', 'Designer de fluxos de trabalho', 1),
(3, 'ocr', 'OCR', 'Reconhecimento óptico de caracteres', 1),
(4, 'bpmn', 'BPMN', 'Modelagem BPMN', 1),
(5, 'engines', 'Engines', 'Motores de processamento', 1);

-- 3. Associação licença <-> módulos (entitlement)
CREATE TABLE IF NOT EXISTS `licenca_modulos` (
  `licenca_id` BIGINT UNSIGNED NOT NULL,
  `modulo_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`licenca_id`, `modulo_id`),
  KEY `fk_lm_modulo` (`modulo_id`),
  CONSTRAINT `fk_licenca_modulos_licenca` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_licenca_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Novas colunas em licencas (ignore erro "Duplicate column" se já existir)
ALTER TABLE `licencas` ADD COLUMN `tipo_licenca_id` INT UNSIGNED NULL DEFAULT NULL AFTER `cliente_id`;
ALTER TABLE `licencas` ADD COLUMN `status_assinatura` VARCHAR(30) NULL DEFAULT 'ativa' COMMENT 'ativa, pendente_renovacao, cancelada, expirada' AFTER `status_licenca`;
ALTER TABLE `licencas` ADD COLUMN `vitalicia` TINYINT(1) NOT NULL DEFAULT 0 AFTER `data_termino_validade`;
ALTER TABLE `licencas` ADD COLUMN `versao_software_associada` VARCHAR(50) NULL DEFAULT NULL AFTER `vitalicia`;
ALTER TABLE `licencas` ADD COLUMN `limite_processos_demo` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Limite de processos para demo' AFTER `numero_ativacoes_permitidas`;
ALTER TABLE `licencas` ADD COLUMN `uso_processos_demo` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Contador de processos usados na demo' AFTER `limite_processos_demo`;
ALTER TABLE `licencas` ADD COLUMN `numero_usuarios_ativos_reportado` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Último valor reportado pelo cliente' AFTER `numero_usuarios`;
-- api_permite_reutilizacao_slot pode já existir em instalações antigas; se der erro, comente a linha:
ALTER TABLE `licencas` ADD COLUMN `api_permite_reutilizacao_slot` TINYINT(1) NOT NULL DEFAULT 1 AFTER `observacoes`;

-- 5. Coluna identificador_instancia em ativacoes
ALTER TABLE `ativacoes` ADD COLUMN `identificador_instancia` VARCHAR(255) NULL DEFAULT NULL AFTER `hardware_id`;

-- Índice e FK opcionais para tipo_licenca_id (descomente se usar FK)
-- ALTER TABLE `licencas` ADD KEY `idx_tipo_licenca_id` (`tipo_licenca_id`);
-- ALTER TABLE `licencas` ADD CONSTRAINT `fk_licencas_tipo` FOREIGN KEY (`tipo_licenca_id`) REFERENCES `tipos_licenca` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
