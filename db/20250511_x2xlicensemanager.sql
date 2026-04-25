/*
SQLyog Community v13.2.1 (64 bit)
MySQL - 8.0.36 : Database - x2x_licensemanager
*********************************************************************
*/
DROP DATABASE IF EXISTS x2x_licensemanager;
/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`x2x_licensemanager` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `x2x_licensemanager`;

/*Table structure for table `adminauditlogs` */

DROP TABLE IF EXISTS `adminauditlogs`;

CREATE TABLE `adminauditlogs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` BIGINT UNSIGNED DEFAULT NULL,
  `nome_usuario_admin` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acao_realizada` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade_afetada` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_entidade_afetada` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detalhes_acao` TEXT COLLATE utf8mb4_unicode_ci,
  `ip_origem` VARCHAR(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` TEXT COLLATE utf8mb4_unicode_ci,
  `data_log` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_entidade_afetada` (`entidade_afetada`,`id_entidade_afetada`),
  KEY `idx_data_log` (`data_log`),
  CONSTRAINT `adminauditlogs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=INNODB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `adminauditlogs` */

LOCK TABLES `adminauditlogs` WRITE;

INSERT  INTO `adminauditlogs`(`usuario_id`,`nome_usuario_admin`,`acao_realizada`,`entidade_afetada`,`id_entidade_afetada`,`detalhes_acao`,`ip_origem`,`user_agent`,`data_log`) VALUES 
(1,'admin','Criação de Produto','Produto','1','{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 18:23:06'),
(1,'admin','Criação de Cliente','Cliente','1','{\"nome\":\"Cliente Teste\",\"email\":\"lienteteste@cliente.com\",\"telefone\":\"1122334455\",\"empresa_id\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:04:23'),
(1,'admin','Criação de Licença','Licenca','1','{\"codigo_licenca\":\"LIC-0401055A2955\",\"produto_id\":\"1\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:05:46'),
(1,'admin','Edição de Cliente','Cliente','1','{\"dados_novos\":{\"nome\":\"Cliente Teste\",\"email\":\"lienteteste@cliente.com\",\"telefone\":\"1122334455\",\"empresa_id\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:23:17'),
(1,'admin','Atualização de Configurações do Sistema','Configuracao',NULL,'{\"configuracoes_alteradas\":{\"nome_aplicacao\":\"X2X - System - License Manager\",\"email_suporte\":\"suporte@x2xsystem.com.br\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:59:41');

UNLOCK TABLES;

/*Table structure for table `apilogs` */

DROP TABLE IF EXISTS `apilogs`;

CREATE TABLE `apilogs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `endpoint` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metodo_http` VARCHAR(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parametros_request` TEXT COLLATE utf8mb4_unicode_ci,
  `ip_origem` VARCHAR(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` TEXT COLLATE utf8mb4_unicode_ci,
  `status_resposta_http` INT DEFAULT NULL,
  `corpo_resposta` LONGTEXT COLLATE utf8mb4_unicode_ci,
  `licenca_key_tentativa` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hardware_id_tentativa` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_licenca_retornado` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mensagem_retornada` TEXT COLLATE utf8mb4_unicode_ci,
  `data_log` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_licenca_key` (`licenca_key_tentativa`),
  KEY `idx_data_log` (`data_log`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `apilogs` */

LOCK TABLES `apilogs` WRITE;

UNLOCK TABLES;

/*Table structure for table `ativacoes` */

DROP TABLE IF EXISTS `ativacoes`;

CREATE TABLE `ativacoes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `licenca_id` BIGINT UNSIGNED NOT NULL,
  `hardware_id` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_ativacao` VARCHAR(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_ativacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `status_ativacao` ENUM('ativa','inativa','revogada') COLLATE utf8mb4_unicode_ci DEFAULT 'ativa',
  `ultimo_heartbeat` DATETIME DEFAULT NULL,
  `ativa` TINYINT(1) DEFAULT '1' COMMENT '1 para ativa, 0 para desativada',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_licenca_hardware` (`licenca_id`,`hardware_id`,`status_ativacao`),
  KEY `idx_ativa` (`ativa`),
  CONSTRAINT `ativacoes_ibfk_1` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `ativacoes` */

LOCK TABLES `ativacoes` WRITE;

UNLOCK TABLES;

/*Table structure for table `clientes` */

DROP TABLE IF EXISTS `clientes`;

CREATE TABLE `clientes` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `nome_cliente` VARCHAR(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_cliente` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_cliente` VARCHAR(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `empresa_id` BIGINT UNSIGNED DEFAULT NULL,
  `observacoes` TEXT COLLATE utf8mb4_unicode_ci,
  `data_cadastro` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_cliente` (`email_cliente`),
  KEY `empresa_id` (`empresa_id`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=INNODB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `clientes` */

LOCK TABLES `clientes` WRITE;

INSERT  INTO `clientes`(`nome_cliente`,`email_cliente`,`telefone_cliente`,`empresa_id`,`observacoes`,`data_cadastro`,`data_atualizacao`) VALUES 
('Cliente Teste','lienteteste@cliente.com','1122334455',1,'Testes de cadastro de cliente','2025-05-10 20:04:23','2025-05-10 20:23:17');

UNLOCK TABLES;

/*Table structure for table `configuracoes` */

DROP TABLE IF EXISTS `configuracoes`;

CREATE TABLE `configuracoes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave_config` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor_config` TEXT COLLATE utf8mb4_unicode_ci,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave_config` (`chave_config`)
) ENGINE=INNODB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `configuracoes` */

LOCK TABLES `configuracoes` WRITE;

INSERT  INTO `configuracoes`(`chave_config`,`valor_config`,`data_atualizacao`) VALUES 
('nome_aplicacao','X2X - System - License Manager','2025-05-10 20:59:41'),
('email_suporte','suporte@x2xsystem.com.br','2025-05-10 20:59:41'),
('api_url_base','http://localhost/x2x_licensemanager/api/','2025-05-10 01:01:01'),
('dias_notificacao_expiracao','30','2025-05-10 01:01:01'),
('permitir_registro_clientes','0','2025-05-10 01:01:01');

UNLOCK TABLES;

/*Table structure for table `empresas` */

DROP TABLE IF EXISTS `empresas`;

CREATE TABLE `empresas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `razao_social` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_fantasia` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cnpj` VARCHAR(18) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inscricao_estadual` VARCHAR(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inscricao_municipal` VARCHAR(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_principal` VARCHAR(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_principal` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_logradouro` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_numero` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_complemento` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_bairro` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_cidade` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_estado` VARCHAR(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_cep` VARCHAR(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` TEXT COLLATE utf8mb4_unicode_ci,
  `data_cadastro` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cnpj` (`cnpj`)
) ENGINE=INNODB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `empresas` */

LOCK TABLES `empresas` WRITE;

INSERT  INTO `empresas`(`id`,`razao_social`,`nome_fantasia`,`cnpj`,`inscricao_estadual`,`inscricao_municipal`,`telefone_principal`,`email_principal`,`endereco_logradouro`,`endereco_numero`,`endereco_complemento`,`endereco_bairro`,`endereco_cidade`,`endereco_estado`,`endereco_cep`,`observacoes`,`data_cadastro`,`data_atualizacao`) VALUES 
('Empresa Exemplo Alpha Ltda','Alpha Soluções','11.111.111/0001-11',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-05-09 23:46:10','2025-05-09 23:46:10'),
('Beta Tecnologia e Inovação SA','Beta Tech','22.222.222/0001-22',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-05-09 23:46:10','2025-05-09 23:46:10');

UNLOCK TABLES;

/*Table structure for table `licencas` */

DROP TABLE IF EXISTS `licencas`;

CREATE TABLE `licencas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produto_id` BIGINT UNSIGNED NOT NULL,
  `cliente_id` BIGINT UNSIGNED NOT NULL,
  `codigo_licenca` VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_licenca` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_inicio_validade` DATE DEFAULT NULL,
  `data_termino_validade` DATE DEFAULT NULL,
  `status_licenca` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pendente Ativação',
  `numero_usuarios` BIGINT UNSIGNED DEFAULT NULL,
  `numero_ativacoes_permitidas` BIGINT UNSIGNED DEFAULT '1',
  `numero_ativacoes_realizadas` BIGINT UNSIGNED DEFAULT '0',
  `observacoes` TEXT COLLATE utf8mb4_unicode_ci,
  `ultimo_heartbeat` DATETIME DEFAULT NULL,
  `data_criacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_licenca` (`codigo_licenca`),
  KEY `produto_id` (`produto_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `idx_status_licenca` (`status_licenca`),
  KEY `idx_data_termino_validade` (`data_termino_validade`),
  CONSTRAINT `licencas_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `licencas_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=INNODB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `licencas` */

LOCK TABLES `licencas` WRITE;

INSERT  INTO `licencas`(`id`,`produto_id`,`cliente_id`,`codigo_licenca`,`tipo_licenca`,`data_inicio_validade`,`data_termino_validade`,`status_licenca`,`numero_usuarios`,`numero_ativacoes_permitidas`,`numero_ativacoes_realizadas`,`observacoes`,`ultimo_heartbeat`,`data_criacao`,`data_atualizacao`) VALUES 
(1,1,'LIC-0401055A2955','Demonstração','2025-05-10','2025-05-20','Pendente Ativação',NULL,1,0,'Testes de cadastro de licenças',NULL,'2025-05-10 20:05:46','2025-05-10 20:05:46');

UNLOCK TABLES;

/*Table structure for table `produtos` */

DROP TABLE IF EXISTS `produtos`;

CREATE TABLE `produtos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `versao` VARCHAR(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descricao` TEXT COLLATE utf8mb4_unicode_ci,
  `ativo` TINYINT(1) DEFAULT '1',
  `data_cadastro` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=INNODB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `produtos` */

LOCK TABLES `produtos` WRITE;

INSERT  INTO `produtos`(`id`,`nome`,`versao`,`descricao`,`ativo`,`data_cadastro`,`data_atualizacao`) VALUES 
('teste','1.0.0.2','Teste de cadastro de produto',1,'2025-05-10 18:23:06','2025-05-10 18:23:06');

UNLOCK TABLES;

/*Table structure for table `usuarios` */

DROP TABLE IF EXISTS `usuarios`;

CREATE TABLE `usuarios` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome_usuario` VARCHAR(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `senha_hash` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` VARCHAR(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cliente_id_associado` BIGINT NULL DEFAULT NULL,
  `tipo_usuario` ENUM('admin','cliente') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cliente',
  `ativo` TINYINT(1) NOT NULL DEFAULT '1',
  `data_cadastro` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `data_ultimo_login` DATETIME DEFAULT NULL,
  `token_redefinicao_senha` VARCHAR(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_expiracao_token` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome_usuario` (`nome_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_token_redefinicao` (`token_redefinicao_senha`)
) ENGINE=INNODB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


/*Data for the table `usuarios` */

LOCK TABLES `usuarios` WRITE;

INSERT  INTO `usuarios`(`nome_usuario`,`senha_hash`,`email`,`nome_completo`,`cliente_id_associado`,`tipo_usuario`,`ativo`,`data_cadastro`,`data_ultimo_login`,`token_redefinicao_senha`,`data_expiracao_token`) VALUES 
('admin','$2y$10$rNYm7GnFQz.R9W26nfxmees4kn5iFUT0RSpGH4dyk0LKQTJYKEidq','admin@x2x.com','Administrador X2X',NULL,'admin',1,'2025-05-10 00:29:04','2025-05-10 17:11:23',NULL,NULL);

UNLOCK TABLES;

ALTER TABLE Usuarios
-- ADD COLUMN cliente_id_associado BIGINT NULL DEFAULT NULL,
ADD CONSTRAINT fk_usuarios_cliente_id_associado
    FOREIGN KEY (cliente_id_associado)
    REFERENCES Clientes(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
