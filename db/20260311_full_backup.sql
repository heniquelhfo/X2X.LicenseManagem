/*
SQLyog Community v13.3.0 (64 bit)
MySQL - 8.0.44 : Database - x2x_licmanager
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`x2x_licmanager` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `x2x_licmanager`;

/*Table structure for table `adminauditlogs` */

DROP TABLE IF EXISTS `adminauditlogs`;

CREATE TABLE `adminauditlogs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint unsigned DEFAULT NULL,
  `nome_usuario_admin` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acao_realizada` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidade_afetada` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_entidade_afetada` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detalhes_acao` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_origem` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_log` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_entidade_afetada` (`entidade_afetada`,`id_entidade_afetada`),
  KEY `idx_data_log` (`data_log`),
  CONSTRAINT `adminauditlogs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=167 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `adminauditlogs` */

insert  into `adminauditlogs`(`id`,`usuario_id`,`nome_usuario_admin`,`acao_realizada`,`entidade_afetada`,`id_entidade_afetada`,`detalhes_acao`,`ip_origem`,`user_agent`,`data_log`) values 
(6,1,'admin','Criação de Produto','Produto','1','{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 18:23:06'),
(7,1,'admin','Criação de Cliente','Cliente','1','{\"nome\":\"Cliente Teste\",\"email\":\"lienteteste@cliente.com\",\"telefone\":\"1122334455\",\"empresa_id\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:04:23'),
(8,1,'admin','Criação de Licença','Licenca','1','{\"codigo_licenca\":\"LIC-0401055A2955\",\"produto_id\":\"1\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:05:46'),
(9,1,'admin','Edição de Cliente','Cliente','1','{\"dados_novos\":{\"nome\":\"Cliente Teste\",\"email\":\"lienteteste@cliente.com\",\"telefone\":\"1122334455\",\"empresa_id\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:23:17'),
(10,1,'admin','Atualização de Configurações do Sistema','Configuracao',NULL,'{\"configuracoes_alteradas\":{\"nome_aplicacao\":\"X2X - System - License Manager\",\"email_suporte\":\"suporte@x2xsystem.com.br\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-10 20:59:41'),
(13,3,'admin','Edição de Cliente','Cliente','1','{\"dados_novos\":{\"nome\":\"Cliente Teste\",\"email_contato\":\"lienteteste@cliente.com\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-11 19:29:15'),
(14,3,'admin','Criação de Usuário de Cliente (via Clientes)','Usuario','4','{\"nome_usuario\":\"cliente\",\"cliente_id\":\"1\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-11 19:29:15'),
(15,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-11 21:11:02'),
(16,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 03:36:27'),
(17,3,'admin','Edição de Licença','Licenca','14','{\"dados_novos\":{\"codigo_licenca\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-12\",\"data_fim\":\"2025-05-19\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 05:16:20'),
(18,3,'admin','Edição de Licença','Licenca','14','{\"dados_novos\":{\"codigo_licenca\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-12\",\"data_fim\":\"2025-05-19\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 06:06:48'),
(19,3,'admin','Edição de Licença','Licenca','14','{\"dados_novos\":{\"codigo_licenca\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-12\",\"data_fim\":\"2025-05-19\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 06:08:02'),
(20,3,'admin','Edição de Licença','Licenca','14','{\"dados_novos\":{\"codigo_licenca\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-12\",\"data_fim\":\"2025-05-19\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 06:08:35'),
(21,3,'admin','Edição de Licença','Licenca','14','{\"dados_novos\":{\"codigo_licenca\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Semestral\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-12\",\"data_fim\":\"2025-05-19\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 06:09:02'),
(22,3,'admin','Criação de Licença','Licenca','24','{\"codigo_licenca\":\"LIC-17885-25E9D-62B19-B596A-81CDA-7A143\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":0}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 10:21:03'),
(23,3,'admin','Criação de Licença','Licenca','25','{\"codigo_licenca\":\"LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":0}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-12 11:09:10'),
(24,3,'admin','Criação de Cliente','Cliente','2','{\"nome\":\"cliente 2\",\"email_contato\":\"cliente2@cliente.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-13 00:17:53'),
(25,3,'admin','Criação de Usuário de Cliente (via Clientes)','Usuario','5','{\"nome_usuario\":\"cliente2\",\"cliente_id\":\"2\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-13 00:17:54'),
(26,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:138.0) Gecko/20100101 Firefox/138.0','2025-05-13 00:19:37'),
(27,3,'admin','Edição de Licença','Licenca','3','{\"dados_novos\":{\"codigo_licenca\":\"LIC-5093B85568D8\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-11\",\"data_fim\":\"2025-05-23\",\"api_reuso\":0,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 09:03:55'),
(28,3,'admin','Edição de Licença','Licenca','3','{\"dados_novos\":{\"codigo_licenca\":\"LIC-5093B85568D8\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Bloqueada\",\"data_inicio\":\"2025-05-11\",\"data_fim\":\"2025-05-23\",\"api_reuso\":0,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 09:05:27'),
(29,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"api_reuso\":1}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 09:14:00'),
(30,3,'admin','Edição de Licença','Licenca','13','{\"dados_novos\":{\"codigo_licenca\":\"LIC-18B05-45A87-FA941\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-11\",\"data_fim\":\"2026-05-22\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 09:18:27'),
(31,3,'admin','Edição de Licença','Licenca','13','{\"dados_novos\":{\"codigo_licenca\":\"LIC-18B05-45A87-FA941\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"status\":\"Ativa\",\"data_inicio\":\"2025-05-11\",\"data_fim\":\"2026-05-22\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 09:19:18'),
(32,3,'admin','Edição de Produto','Produto','2','{\"dados_novos\":{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1,\"pacote\":\"1747960112_WindowsAppCMC7.rar\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:28:32'),
(33,3,'admin','Edição de Cliente','Cliente','1','{\"dados_novos\":{\"nome\":\"Cliente Teste\",\"email_contato\":\"lienteteste@cliente.com\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:36:57'),
(34,3,'admin','Atualização de Usuário de Cliente (via Clientes)','Usuario','4','{\"nome_usuario\":\"cliente\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:36:57'),
(35,3,'admin','Edição de Cliente','Cliente','2','{\"dados_novos\":{\"nome\":\"cliente 2\",\"email_contato\":\"cliente2@cliente.com\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:37:40'),
(36,3,'admin','Atualização de Usuário de Cliente (via Clientes)','Usuario','5','{\"nome_usuario\":\"cliente2\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:37:40'),
(37,3,'admin','Criação de Licença','Licenca','46','{\"codigo_licenca\":\"LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A\",\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:41:58'),
(38,3,'admin','Edição de Licença','Licenca','46','{\"dados_novos\":{\"codigo_licenca\":\"LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A\",\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-22\",\"data_fim\":\"2025-06-30\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:42:40'),
(39,3,'admin','Edição de Licença','Licenca','31','{\"dados_novos\":{\"codigo_licenca\":\"LIC-746DB-71E24-46DAA-6EB4D-6B6EE-36D56\",\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-13\",\"data_fim\":\"2025-06-23\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":2}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:45:26'),
(40,3,'admin','Edição de Licença','Licenca','46','{\"dados_novos\":{\"codigo_licenca\":\"LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A\",\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Bloqueada\",\"data_inicio\":\"2025-05-22\",\"data_fim\":\"2025-06-30\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:48:00'),
(41,3,'admin','Edição de Licença','Licenca','46','{\"dados_novos\":{\"codigo_licenca\":\"LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A\",\"produto_id\":\"2\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-22\",\"data_fim\":\"2025-05-21\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 21:52:27'),
(42,3,'admin','Edição de Produto','Produto','2','{\"dados_novos\":{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1,\"pacote\":null}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 22:11:15'),
(43,3,'admin','Edição de Produto','Produto','2','{\"dados_novos\":{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1,\"pacote\":\"1747962714_WindowsAppCMC7.rar\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-22 22:11:56'),
(44,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','13','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"teste - rejeito\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 00:40:00'),
(45,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','12','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Estamos analisando a solicita\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 00:42:47'),
(46,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','12','{\"novo_status\":\"Aguardando Pagamento\",\"obs_admin\":\"Estamos analisando a solicita\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 00:46:50'),
(47,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:14:57'),
(48,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:15:36'),
(49,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:17:12'),
(50,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Pendente\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:20:29'),
(51,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Pendente\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:20:35'),
(52,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:22:23'),
(53,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Aguardando Pagamento\",\"obs_admin\":\"Esta analisando, e aguardando pagamento.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 21:36:10'),
(54,3,'admin','Atualização de Configurações do Sistema','Configuracao',NULL,'{\"configuracoes_alteradas\":{\"smtp_host\":\"email-ssl.com.br\",\"smtp_port\":\"465\",\"smtp_user\":\"info@x2xsystem.com.br\",\"smtp_pass\":\"********\",\"smtp_from_email\":\"info@x2xsystem.com.br\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:39:13'),
(55,3,'admin','Edição de Cliente','Cliente','2','{\"dados_novos\":{\"nome\":\"cliente 2\",\"email_contato\":\"lhfo1978@gmail.com\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:39:52'),
(56,3,'admin','Atualização de Usuário de Cliente (via Clientes)','Usuario','5','{\"nome_usuario\":\"cliente2\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:39:52'),
(57,3,'admin','Edição de Cliente','Cliente','1','{\"dados_novos\":{\"nome\":\"Cliente Teste\",\"email_contato\":\"henrique.lhfo@hotmail.com\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:40:24'),
(58,3,'admin','Atualização de Usuário de Cliente (via Clientes)','Usuario','4','{\"nome_usuario\":\"cliente\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:40:24'),
(59,3,'admin','Atualização de Configurações do Sistema','Configuracao',NULL,'{\"configuracoes_alteradas\":{\"smtp_secure\":\"ssl\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/136.0.0.0 Safari/537.36 Edg/136.0.0.0','2025-05-23 23:51:28'),
(60,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','3','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Estamos aguardando o pagamento para realizar a libera\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0','2025-08-04 23:11:20'),
(61,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','3','{\"novo_status\":\"Aguardando Pagamento\",\"obs_admin\":\"Estamos aguardando o pagamento para realizar a libera\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 Edg/138.0.0.0','2025-08-04 23:11:42'),
(62,3,'admin','Criação de Produto','Produto','3','{\"nome\":\"Engine OCR\",\"versao\":\"2.0.1.2\",\"descricao\":\"Teste de cadastro de produto (Engine OCR)\",\"ativo\":1,\"pacote\":\"1754958499_adderini-folding-stock-alexkart-220230129-137324-1rkk0sf.zip\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:28:19'),
(63,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"3\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"api_reuso\":1}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:32:02'),
(64,3,'admin','Criação de Licenças em Lote','Licenca',NULL,'{\"quantidade\":10,\"produto_id\":\"3\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"api_reuso\":1}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:34:59'),
(65,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','4','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"O \\u00e1rea comercial esta analisando esta solicita\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:36:34'),
(66,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','5','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:43:03'),
(67,3,'admin','Criação de Licença','Licenca','67','{\"codigo_licenca\":\"LIC-41C4B-3F08C-49684-387F4-E51F5-594B9\",\"produto_id\":\"3\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 21:58:17'),
(68,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','4','{\"novo_status\":\"Conclu\\u00edda\",\"obs_admin\":\"O \\u00e1rea comercial esta analisando esta solicita\\u00e7\\u00e3o.\\r\\n\\r\\nLiberada para utiliza\\u00e7\\u00e3o.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 22:00:44'),
(69,3,'admin','Edição de Licença','Licenca','2','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0401055A2955\",\"produto_id\":\"2\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-05-10\",\"data_fim\":\"2025-08-20\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0','2025-08-11 22:02:21'),
(70,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-24 23:28:37'),
(71,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-24 23:32:22'),
(72,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-24 23:44:47'),
(73,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-24 23:57:15'),
(74,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:03:14'),
(75,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:12:10'),
(76,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:13:50'),
(77,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:21:53'),
(78,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:34:29'),
(79,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:51:32'),
(80,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 00:54:34'),
(81,5,'cliente2','Login realizado com sucesso','Usuario','5',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 01:00:40'),
(82,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 02:12:44'),
(83,3,'admin','Login realizado com sucesso','Usuario','3',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 03:06:30'),
(84,5,'cliente2','Login realizado com sucesso','Usuario','5',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 03:06:52'),
(85,3,'admin','Licença atualizada','Licenca','46','Licença LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A foi atualizada','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 03:08:56'),
(86,3,'admin','Licença atualizada','Licenca','46','Licença LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A foi atualizada','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 03:11:27'),
(87,3,'admin','Licença atualizada','Licenca','46','Licença LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A foi atualizada','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 03:13:24'),
(88,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','5','{\"novo_status\":\"Pendente\",\"obs_admin\":\"\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 11:39:07'),
(89,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','5','{\"novo_status\":\"Pendente\",\"obs_admin\":\"Em an\\u00e1lise pela equipe comercial.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 11:39:29'),
(90,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','5','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Em an\\u00e1lise pela equipe comercial.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 11:40:56'),
(91,3,'admin','Edição de Usuário: cliente2','Usuario','5','{\"dados_antigos\":{\"id\":5,\"nome_usuario\":\"cliente2\",\"senha_hash\":\"$2y$10$3pyVDlK5a4NfsTnYk6rMz.R0iclMNyZyWie.1oqmpvesl7WhZQ9Ei\",\"email\":\"lhfo1978@gmail.com\",\"nome_completo\":\"cliente 2\",\"cliente_id_associado\":2,\"tipo_usuario\":\"cliente\",\"ativo\":1,\"data_cadastro\":\"2025-05-13 00:17:54\",\"data_ultimo_login\":\"2025-11-25 03:06:52\",\"token_redefinicao_senha\":null,\"data_expiracao_token\":null,\"data_criacao\":\"2025-05-13 00:17:54\",\"data_atualizacao\":\"2025-11-25 12:10:35\"},\"dados_novos\":{\"id\":5,\"nome_usuario\":\"cliente2\",\"senha_hash\":\"$2y$10$QEf\\/OG7ywBNRvhPhrpv89eTtm4qKHLc8aeKg2jaQ3UQ6tkGFHTwmS\",\"email\":\"lhfo1978@gmail.com\",\"nome_completo\":\"cliente 2\",\"cliente_id_associado\":2,\"tipo_usuario\":\"cliente\",\"ativo\":1,\"data_cadastro\":\"2025-05-13 00:17:54\",\"data_ultimo_login\":\"2025-11-25 03:06:52\",\"token_redefinicao_senha\":null,\"data_expiracao_token\":null,\"data_criacao\":\"2025-05-13 00:17:54\",\"data_atualizacao\":\"2025-11-25 13:13:02\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 13:13:02'),
(92,3,'admin','Edição de Usuário: cliente2','Usuario','5','{\"dados_antigos\":{\"id\":5,\"nome_usuario\":\"cliente2\",\"senha_hash\":\"$2y$10$QEf\\/OG7ywBNRvhPhrpv89eTtm4qKHLc8aeKg2jaQ3UQ6tkGFHTwmS\",\"email\":\"lhfo1978@gmail.com\",\"nome_completo\":\"cliente 2\",\"cliente_id_associado\":2,\"tipo_usuario\":\"cliente\",\"ativo\":1,\"data_cadastro\":\"2025-05-13 00:17:54\",\"data_ultimo_login\":\"2025-11-25 03:06:52\",\"token_redefinicao_senha\":null,\"data_expiracao_token\":null,\"data_criacao\":\"2025-05-13 00:17:54\",\"data_atualizacao\":\"2025-11-25 13:13:02\"},\"dados_novos\":{\"id\":5,\"nome_usuario\":\"cliente2\",\"senha_hash\":\"$2y$10$kz5oWkhv9ykAlNd8oyoCy.U4khZoGVp9k1XDDDrM5BoPtR3fnxFh2\",\"email\":\"lhfo1978@gmail.com\",\"nome_completo\":\"cliente 2\",\"cliente_id_associado\":2,\"tipo_usuario\":\"cliente\",\"ativo\":1,\"data_cadastro\":\"2025-05-13 00:17:54\",\"data_ultimo_login\":\"2025-11-25 03:06:52\",\"token_redefinicao_senha\":null,\"data_expiracao_token\":null,\"data_criacao\":\"2025-05-13 00:17:54\",\"data_atualizacao\":\"2025-11-25 13:13:52\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 13:13:52'),
(93,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','6','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Sendo analisada pela equipe comercial.\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 13:19:11'),
(94,3,'admin','Edição de Produto','Produto','3','{\"dados_novos\":{\"nome\":\"Engine OCR\",\"versao\":\"2.0.1.2\",\"descricao\":\"Teste de cadastro de produto (Engine OCR)\",\"ativo\":1,\"pacote\":\"1764104585_vcredist_2010_sp1_x64.exe\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 18:03:05'),
(95,3,'admin','Edição de Produto','Produto','4','{\"dados_novos\":{\"nome\":\"Software Teste\",\"versao\":\"1.0\",\"descricao\":\"Produto de teste para demonstra\\u00e7\\u00e3o\",\"ativo\":1,\"pacote\":\"1764104613_VisualStudioSetup.exe\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 18:03:33'),
(96,3,'admin','Edição de Produto','Produto','2','{\"dados_novos\":{\"nome\":\"teste\",\"versao\":\"1.0.0.2\",\"descricao\":\"Teste de cadastro de produto\",\"ativo\":1,\"pacote\":\"1764104664_vs_SSMS.exe\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 18:04:24'),
(97,3,'admin','Criação de Licença','Licenca','69','{\"codigo_licenca\":\"LIC-31654-62A30-537EB-B3324-4E3F4-82070\",\"produto_id\":\"3\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 18:05:48'),
(98,3,'admin','Edição de Licença','Licenca','46','{\"dados_novos\":{\"codigo_licenca\":\"LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A\",\"produto_id\":\"4\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Ativa\",\"data_inicio\":\"2025-05-22\",\"data_fim\":\"2025-05-21\",\"api_reuso\":0,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-25 18:08:14'),
(99,3,'admin','Edição de Produto','Produto','3','{\"dados_novos\":{\"nome\":\"Engine OCR\",\"versao\":\"2.0.1.2\",\"descricao\":\"Teste de cadastro de produto (Engine OCR)\",\"ativo\":1,\"pacote\":\"1764109912_vcredist_2010_sp1_x64.exe\"}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-11-25 19:31:52'),
(100,3,'admin','Criação de Licença','Licenca','70','{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 17:10:26'),
(101,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','8','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Estou analisando\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 17:12:38'),
(102,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Expirada\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 18:49:48'),
(103,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Desativada\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 19:13:23'),
(104,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 19:13:45'),
(105,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Ativa\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":3}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 19:44:58'),
(106,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Ativa\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":3}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 19:47:13'),
(107,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Ativa\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":3}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 19:48:33'),
(108,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 21:09:54'),
(109,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 21:10:11'),
(110,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-27\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":3}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 21:11:31'),
(111,3,'admin','Edição de Licença','Licenca','70','{\"dados_novos\":{\"codigo_licenca\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"produto_id\":\"4\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-26\",\"data_fim\":\"2025-11-28\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":3}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 21:12:51'),
(112,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:39:51'),
(113,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Pendente\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:41:04'),
(114,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:46:02'),
(115,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Aguardando Pagamento\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:46:15'),
(116,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:46:34'),
(117,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Conclu\\u00edda\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:47:36'),
(118,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:48:17'),
(119,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Conclu\\u00edda\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:48:44'),
(120,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:49:15'),
(121,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','9','{\"novo_status\":\"Pendente\",\"obs_admin\":\"Estamos analisando esta solicita\\u00e7\\u00e3o.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 22:55:23'),
(122,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','8','{\"novo_status\":\"Rejeitada\",\"obs_admin\":\"Rejeitada por ter outra solicita\\u00e7\\u00e3o com analise em andamento.\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 23:52:20'),
(123,3,'admin','Edição de Licença','Licenca','66','{\"dados_novos\":{\"codigo_licenca\":\"LIC-F6C4B-F81AC-F29F9-3BFBE-160AB-B40FD\",\"produto_id\":\"3\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-08-12\",\"data_fim\":\"2026-12-11\",\"api_reuso\":1,\"num_usuarios\":1,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 23:53:56'),
(124,3,'admin','Edição de Licença','Licenca','66','{\"dados_novos\":{\"codigo_licenca\":\"LIC-F6C4B-F81AC-F29F9-3BFBE-160AB-B40FD\",\"produto_id\":\"3\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"status\":\"Expirada\",\"data_inicio\":\"2025-08-12\",\"data_fim\":\"2026-08-11\",\"api_reuso\":1,\"num_usuarios\":1,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-26 23:54:34'),
(125,3,'admin','Envio de notificações de expiração concluído.','Notificacao',NULL,'{\"total_licencas_notificadas\":38,\"ids_licencas_notificadas\":[35,34,33,32,31,30,29,28,27,26,45,44,43,42,41,40,39,38,37,36,25,24,23,22,21,20,19,18,17,16,15,14,3,2,69,67,46,70]}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:145.0) Gecko/20100101 Firefox/145.0','2025-11-27 00:22:02'),
(126,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Em An\\u00e1lise\",\"obs_admin\":\"estamos analisando o pedido\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-12-02 14:10:08'),
(127,3,'admin','Atualização Status Solicitação Renovação','SolicitacaoRenovacao','1','{\"novo_status\":\"Conclu\\u00edda\",\"obs_admin\":\"estamos analisando o pedido\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-12-02 14:10:44'),
(128,3,'admin','Edição de Licença','Licenca','69','{\"dados_novos\":{\"codigo_licenca\":\"LIC-31654-62A30-537EB-B3324-4E3F4-82070\",\"produto_id\":\"3\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2025-11-25\",\"data_fim\":\"2025-12-06\",\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0','2025-12-02 14:11:25'),
(129,3,'admin','Cadastro de Módulo','Modulo','6','{\"codigo\":\"cmc7\",\"nome\":\"MICR_CMC7\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-05 23:22:32'),
(130,3,'admin','Exclusão de Módulo','Modulo','4',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-06 16:01:30'),
(131,3,'admin','Criação de Produto','Produto','5','{\"nome\":\"DocProcessing\",\"versao\":\"v2.0\",\"descricao\":\"Sistema de processamento de documentos\",\"ativo\":1,\"pacote\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:38:35'),
(132,3,'admin','Criação de Licença','Licenca','71','{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:39:46'),
(133,3,'admin','Cadastro de Módulo','Modulo','7','{\"codigo\":\"docprocessingapi\",\"nome\":\"DocProcessing.API\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:41:39'),
(134,3,'admin','Cadastro de Módulo','Modulo','8','{\"codigo\":\"docprocessingweb\",\"nome\":\"DocProcessing.WEB\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:42:16'),
(135,3,'admin','Edição de Módulo','Modulo','8','{\"codigo\":\"docprocessingweb\",\"nome\":\"DocProcessing.WEB\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:42:43'),
(136,3,'admin','Cadastro de Módulo','Modulo','9','{\"codigo\":\"docprocessingworker\",\"nome\":\"DocProcessing.WORKER\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:43:26'),
(137,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:44:27'),
(138,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:49:05'),
(139,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:49:28'),
(140,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:49:59'),
(141,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:50:29'),
(142,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:50:53'),
(143,3,'admin','Edição de Produto','Produto','5','{\"dados_novos\":{\"nome\":\"DocProcessing\",\"versao\":\"2.0\",\"descricao\":\"Sistema de processamento de documentos\",\"ativo\":1,\"pacote\":null}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 16:55:31'),
(144,3,'admin','Edição de Produto','Produto','5','{\"dados_novos\":{\"nome\":\"DocProcessing\",\"versao\":\"2.0\",\"descricao\":\"Sistema de processamento de documentos\",\"ativo\":1,\"pacote\":null}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 17:58:07'),
(145,3,'admin','Edição de Produto','Produto','3','{\"dados_novos\":{\"nome\":\"Engine OCR\",\"versao\":\"2.0.1.2\",\"descricao\":\"Teste de cadastro de produto (Engine OCR)\",\"ativo\":1,\"pacote\":\"1764109912_vcredist_2010_sp1_x64.exe\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 17:58:30'),
(146,3,'admin','Edição de Produto','Produto','3','{\"dados_novos\":{\"nome\":\"Engine MICR_CMC7\",\"versao\":\"2.0.1.2\",\"descricao\":\"Teste de cadastro de produto (Engine MICR_CMC7)\",\"ativo\":1,\"pacote\":\"1764109912_vcredist_2010_sp1_x64.exe\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 17:59:01'),
(147,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 17:59:58'),
(148,3,'admin','Edição de Licença','Licenca','71','{\"dados_novos\":{\"codigo_licenca\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":300,\"num_ativacoes\":2}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 18:02:06'),
(149,3,'admin','Cadastro Imposto/Encargo','ImpostosEncargos','1',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 18:17:33'),
(150,3,'admin','Exclusão Imposto/Encargo','ImpostosEncargos','1',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 18:18:08'),
(151,3,'admin','Cadastro Regra Comercial','RegrasComerciais','1',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 18:19:20'),
(152,3,'admin','Exclusão de Licença','Licenca','71','{\"codigo_licenca_excluida\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"produto_id_excluido\":5,\"cliente_id_excluido\":2}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 18:48:15'),
(153,3,'admin','Edição de Produto','Produto','5','{\"dados_novos\":{\"nome\":\"DocProcessing\",\"versao\":\"2.0\",\"descricao\":\"Sistema de processamento de documentos\",\"ativo\":1,\"pacote\":null}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 20:32:17'),
(154,3,'admin','Edição de Produto','Produto','5','{\"dados_novos\":{\"nome\":\"DocProcessing\",\"versao\":\"2.0\",\"descricao\":\"Sistema de processamento de documentos\",\"ativo\":1,\"pacote\":null}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 20:33:11'),
(155,3,'admin','Criação de Licença','Licenca','72','{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 20:38:01'),
(156,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:20:28'),
(157,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:26:38'),
(158,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:26:50'),
(159,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:47:12'),
(160,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:47:32'),
(161,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:47:45'),
(162,3,'admin','Edição de Licença','Licenca','72','{\"dados_novos\":{\"codigo_licenca\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Vital\\u00edcia\",\"status\":\"Ativa\",\"data_inicio\":\"2026-03-11\",\"data_fim\":null,\"api_reuso\":1,\"num_usuarios\":null,\"num_ativacoes\":1}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:47:53'),
(163,3,'admin','Criação de Licença','Licenca','73','{\"codigo_licenca\":\"LIC-55BCF-BDF35-13F2E-34F18-D67D7-8C1B9\",\"produto_id\":\"5\",\"cliente_id\":\"1\",\"tipo_licenca\":\"Anual\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:52:50'),
(164,3,'admin','Criação de Licença','Licenca','74','{\"codigo_licenca\":\"LIC-EEBCA-A1356-68B4D-23879-D1940-D531F\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Mensal\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 21:59:25'),
(165,3,'admin','Criação de Licença','Licenca','75','{\"codigo_licenca\":\"LIC-B6FA5-4A065-7CA5E-382FA-2F34C-09DF1\",\"produto_id\":\"5\",\"cliente_id\":\"2\",\"tipo_licenca\":\"Por Usu\\u00e1rio\",\"status\":\"Pendente Ativa\\u00e7\\u00e3o\",\"api_reuso\":1}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 22:00:25'),
(166,3,'admin','Exclusão de Licença','Licenca','74','{\"codigo_licenca_excluida\":\"LIC-EEBCA-A1356-68B4D-23879-D1940-D531F\",\"produto_id_excluido\":5,\"cliente_id_excluido\":2}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:148.0) Gecko/20100101 Firefox/148.0','2026-03-11 22:16:19');

/*Table structure for table `api_rate_limit` */

DROP TABLE IF EXISTS `api_rate_limit`;

CREATE TABLE `api_rate_limit` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `identificador` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'IP ou API key hasheada',
  `janela_inicio` datetime NOT NULL,
  `quantidade_requisicoes` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_identificador` (`identificador`),
  KEY `idx_janela` (`janela_inicio`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `api_rate_limit` */

insert  into `api_rate_limit`(`id`,`identificador`,`janela_inicio`,`quantidade_requisicoes`) values 
(1,'::1','2026-03-12 00:27:22',2);

/*Table structure for table `apilogs` */

DROP TABLE IF EXISTS `apilogs`;

CREATE TABLE `apilogs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `endpoint` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `metodo_http` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `parametros_request` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_origem` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status_resposta_http` int DEFAULT NULL,
  `corpo_resposta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `licenca_key_tentativa` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hardware_id_tentativa` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_licenca_retornado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mensagem_retornada` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_log` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_licenca_key` (`licenca_key_tentativa`),
  KEY `idx_data_log` (`data_log`)
) ENGINE=InnoDB AUTO_INCREMENT=173 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `apilogs` */

insert  into `apilogs`(`id`,`endpoint`,`metodo_http`,`parametros_request`,`ip_origem`,`user_agent`,`status_resposta_http`,`corpo_resposta`,`licenca_key_tentativa`,`hardware_id_tentativa`,`status_licenca_retornado`,`mensagem_retornada`,`data_log`) values 
(1,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:00:49'),
(2,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:04:12'),
(3,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:27:39'),
(4,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:28:06'),
(5,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:29:11'),
(6,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 00:29:12'),
(7,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:07:17'),
(8,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:07:31'),
(9,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:13:16'),
(10,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:13:17'),
(11,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:13:18'),
(12,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:18:44'),
(13,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:22:58'),
(14,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:23:34'),
(15,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:23:44'),
(16,'deactivate_license.php','GET','{\"license_key\":\"lic-18b05-45a87-fa941\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-18b05-45a87-fa941','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 01:23:45'),
(17,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,213,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 02:32:28'),
(18,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:34:40'),
(19,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 02:43:12'),
(20,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:45:09'),
(21,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:49:29'),
(22,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:54:46'),
(23,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:54:57'),
(24,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 02:59:50'),
(25,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:00:26'),
(26,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,501,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:05:37'),
(27,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,501,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o. API Deactivate Error (deactivate_license.php): SQLSTATE[01000]: Warning: 1265 Data truncated for column \'status_ativacao\' at row 1 | SQLSTATE: 01000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\",\"deactivation_status\":\"server_error\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação. API Deactivate Error (deactivate_license.php): SQLSTATE[01000]: Warning: 1265 Data truncated for column \'status_ativacao\' at row 1 | SQLSTATE: 01000 | Trace: #0 C:\\wamp64\\www\\site\\LicenseManager\\api\\deactivate_license.php(70): PDOStatement->execute(Array)\n#1 {main}','2025-05-12 03:08:20'),
(28,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot está disponível para reutilização.','2025-05-12 03:13:47'),
(29,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 03:19:33'),
(30,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 03:19:58'),
(31,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,502,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:20:17'),
(32,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,502,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:23:35'),
(33,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,502,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:33:30'),
(34,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:39:50'),
(35,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:44:52'),
(36,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 03:51:12'),
(37,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 03:51:23'),
(38,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot está disponível para reutilização.','2025-05-12 03:51:44'),
(39,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 03:52:47'),
(40,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:53:00'),
(41,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 03:58:12'),
(42,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(70): PDOStatement->execute(Array)\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:05:14'),
(43,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry \'3-serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62-inativa_api\' for key \'ativacoes.idx_licenca_hardware\' | SQLSTATE: 23000 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(72): PDOStatement->execute(Array)\\n#1 {main} | Array |  | \"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:12:21'),
(44,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-21\",\"numero_usuarios\":null}}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 04:19:02'),
(45,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[42S22]: Column not found: 1054 Unknown column \'status_ativacao\' in \'field list\' | SQLSTATE: 42S22 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(82): PDO->prepare(\'UPDATE Licencas...\')\\n#1 {main} | Array |  | \"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:19:04'),
(46,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[42S22]: Column not found: 1054 Unknown column \'status_ativacao\' in \'field list\' | SQLSTATE: 42S22 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(77): PDO->prepare(\'UPDATE Licencas...\')\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:20:34'),
(47,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[42S22]: Column not found: 1054 Unknown column \'ativa\' in \'where clause\' | SQLSTATE: 42S22 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(76): PDO->prepare(\'UPDATE Licencas...\')\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:22:28'),
(48,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:24:33'),
(49,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 04:28:05'),
(50,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 04:29:02'),
(51,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:29:49'),
(52,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:31:59'),
(53,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 04:37:35'),
(54,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,500,'{\"status\":\"error\",\"message\":\"Erro no servidor ao processar a desativa\\u00e7\\u00e3o.\",\"deactivation_status\":\"server_error\",\"detailed_error\":\"API Deactivate Error (deactivate_license.php): SQLSTATE[42S22]: Column not found: 1054 Unknown column \'status_ativacao\' in \'field list\' | SQLSTATE: 42S22 | Trace: #0 C:\\\\wamp64\\\\www\\\\site\\\\LicenseManager\\\\api\\\\deactivate_license.php(76): PDO->prepare(\'UPDATE Licencas...\')\\n#1 {main}\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','server_error','Erro no servidor ao processar a desativação.','2025-05-12 04:39:40'),
(55,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:40:34'),
(56,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:43:11'),
(57,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:45:07'),
(58,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 04:45:44'),
(59,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:51:12'),
(60,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Esta licen\\u00e7a foi desativada.\",\"license_status\":\"revoked\",\"data\":null}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','revoked','Esta licença foi desativada.','2025-05-12 04:51:48'),
(61,'deactivate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 04:53:14'),
(62,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-5093b85568d8\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Esta licen\\u00e7a foi desativada.\",\"license_status\":\"revoked\",\"data\":null}','lic-5093b85568d8','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','revoked','Esta licença foi desativada.','2025-05-12 04:54:00'),
(63,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 04:54:18'),
(64,'deactivate_license.php','GET','{\"license_key\":\"lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:54:34'),
(65,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','valid','Licença ativada com sucesso!','2025-05-12 04:54:43'),
(66,'deactivate_license.php','GET','{\"license_key\":\"lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5\",\"hardware_id\":\"serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','lic-c38b1-5b880-9fb7d-e6eae-0b324-edbc5','serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:55:02'),
(67,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 04:57:11'),
(68,'deactivate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:57:30'),
(69,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 04:57:41'),
(70,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença válida e já ativa nesta máquina.','2025-05-12 04:57:46'),
(71,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença válida e já ativa nesta máquina.','2025-05-12 04:57:47'),
(72,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença válida e já ativa nesta máquina.','2025-05-12 04:57:48'),
(73,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença válida e já ativa nesta máquina.','2025-05-12 04:57:49'),
(74,'deactivate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 04:57:56'),
(75,'deactivate_license.php','GET','{\"license_key\":\"LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 05:05:57'),
(76,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 05:16:34'),
(77,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 05:16:55'),
(78,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 06:07:29'),
(79,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 06:07:48'),
(80,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 06:08:21'),
(81,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 06:08:24'),
(82,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 06:08:53'),
(83,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-05-12 06:11:00'),
(84,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 06:11:03'),
(85,'deactivate_license.php','GET','{\"license_key\":\"LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 06:11:06'),
(86,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-81D82-A9CBF-237BF-6DB53-BF5ED-E26F2\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Semestral\",\"data_termino_validade\":\"2025-05-19\",\"numero_usuarios\":null}}','LIC-81D82-A9CBF-237BF-6DB53-BF5ED-E26F2','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 22:11:01'),
(87,'deactivate_license.php','GET','{\"license_key\":\"LIC-81D82-A9CBF-237BF-6DB53-BF5ED-E26F2\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-81D82-A9CBF-237BF-6DB53-BF5ED-E26F2','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 22:11:26'),
(88,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-05-22\",\"numero_usuarios\":null}}','LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 22:11:45'),
(89,'deactivate_license.php','GET','{\"license_key\":\"LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 22:12:14'),
(90,'/site/LicenseManager/api/validate_license.php','GET','{\"license_key\":\"LIC-12174-8B4CF-DC23F\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"teste\",\"tipo_licenca\":\"Anual\",\"data_termino_validade\":\"2026-05-11\",\"numero_usuarios\":null}}','LIC-12174-8B4CF-DC23F','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','valid','Licença ativada com sucesso!','2025-05-12 22:12:23'),
(91,'deactivate_license.php','GET','{\"license_key\":\"LIC-12174-8B4CF-DC23F\",\"hardware_id\":\"SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Ativa\\u00e7\\u00e3o desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-12174-8B4CF-DC23F','SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62','deactivated','Ativação desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-05-12 22:12:37'),
(92,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 18:49:13'),
(93,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2025-11-26 18:49:51'),
(94,'deactivate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-11-26 18:50:07'),
(95,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 18:50:09'),
(96,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 18:50:10'),
(97,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 18:50:11'),
(98,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Esta licen\\u00e7a foi desativada.\",\"license_status\":\"revoked\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','revoked','Esta licença foi desativada.','2025-11-26 19:13:34'),
(99,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2025-11-26 19:13:47'),
(100,'deactivate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-11-26 19:15:12'),
(101,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:15:24'),
(102,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2025-11-26 19:17:18'),
(103,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 19:45:12'),
(104,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:17'),
(105,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:20'),
(106,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:21'),
(107,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:42'),
(108,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:43'),
(109,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:43'),
(110,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:44'),
(111,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:45:44'),
(112,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 19:47:38'),
(113,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 19:47:43'),
(114,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-5ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-5ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2025-11-26 19:48:00'),
(115,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-','valid','Licença ativada com sucesso!','2025-11-26 19:48:12'),
(116,'deactivate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-','deactivated','Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-11-26 19:48:22'),
(117,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Limite m\\u00e1ximo de ativa\\u00e7\\u00f5es para esta licen\\u00e7a foi atingido.\",\"license_status\":\"max_activations\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-','max_activations','Limite máximo de ativações para esta licença foi atingido.','2025-11-26 19:48:24'),
(118,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 20:05:40'),
(119,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-27\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 20:06:03'),
(120,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 20:06:06'),
(121,'deactivate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot de ativa\\u00e7\\u00e3o foi consumido permanentemente.\",\"deactivation_status\":\"deactivated\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot de ativação foi consumido permanentemente.','2025-11-26 20:06:08'),
(122,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 20:06:10'),
(123,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 20:06:11'),
(124,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Limite m\\u00e1ximo de ativa\\u00e7\\u00f5es para esta licen\\u00e7a foi atingido.\",\"license_status\":\"max_activations\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','max_activations','Limite máximo de ativações para esta licença foi atingido.','2025-11-26 21:03:55'),
(125,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:09:34'),
(126,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:09:57'),
(127,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:09:58'),
(128,'deactivate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Nenhuma ativa\\u00e7\\u00e3o ativa encontrada para esta licen\\u00e7a e hardware ID.\",\"deactivation_status\":\"not_active_on_hwid\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','not_active_on_hwid','Nenhuma ativação ativa encontrada para esta licença e hardware ID.','2025-11-26 21:10:28'),
(129,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:10:44'),
(130,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:10:58'),
(131,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a expirada.\",\"license_status\":\"expired\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','expired','Licença expirada.','2025-11-26 21:11:44'),
(132,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 21:12:13'),
(133,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2025-11-26 21:12:57'),
(134,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 21:13:05'),
(135,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-ACA31B7F91F436B9C3EE39A','not_found','Licença não encontrada.','2025-11-26 21:13:12'),
(136,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 21:13:24'),
(137,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto n\\u00e3o est\\u00e1 em um estado v\\u00e1lido.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto não está em um estado válido.','2025-11-26 21:13:26'),
(138,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Heartbeat n\\u00e3o aceito. A ativa\\u00e7\\u00e3o, licen\\u00e7a ou produto est\\u00e1 em um estado v\\u00e1lido\\/ativo.\",\"heartbeat_status\":\"license_inactive\"}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','license_inactive','Heartbeat não aceito. A ativação, licença ou produto está em um estado válido/ativo.','2025-11-26 21:19:11'),
(139,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39','not_found','Licença não encontrada.','2025-11-26 21:19:16'),
(140,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 21:19:22'),
(141,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39','not_found','Licença não encontrada.','2025-11-26 21:19:32'),
(142,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 21:19:44'),
(143,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39','not_found','Licença não encontrada.','2025-11-26 21:19:51'),
(144,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"Software Teste\",\"tipo_licenca\":\"Demonstra\\u00e7\\u00e3o\",\"data_termino_validade\":\"2025-11-28\",\"numero_usuarios\":null}}','LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2025-11-26 21:20:04'),
(145,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-ABCDE-12345-FGHIJ-67890-KLMNO-PQRST\",\"hardware_id\":\"9A78-4B6F-C3D2-E1A0\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0',200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-ABCDE-12345-FGHIJ-67890-KLMNO-PQRST','9A78-4B6F-C3D2-E1A0','not_found','Licença não encontrada.','2026-01-21 20:53:33'),
(146,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-ABCDE-12345-FGHIJ-67890-KLMNO-PQRST\",\"hardware_id\":\"9A78-4B6F-C3D2-E1A0\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:147.0) Gecko/20100101 Firefox/147.0',200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a n\\u00e3o encontrada.\",\"license_status\":\"not_found\",\"data\":null}','LIC-ABCDE-12345-FGHIJ-67890-KLMNO-PQRST','9A78-4B6F-C3D2-E1A0','not_found','Licença não encontrada.','2026-01-21 21:09:24'),
(147,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2026-03-11 16:45:34'),
(148,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 16:48:49'),
(149,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2026-03-11 16:49:22'),
(150,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 16:49:54'),
(151,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2026-03-11 16:50:20'),
(152,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO','valid','Licença ativada com sucesso!','2026-03-11 16:50:42'),
(153,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a j\\u00e1 ativa em outro equipamento. Desative no outro equipamento para ativar aqui.\",\"license_status\":\"active_on_another_machine\",\"data\":null}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','active_on_another_machine','Licença já ativa em outro equipamento. Desative no outro equipamento para ativar aqui.','2026-03-11 16:56:48'),
(154,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença válida e já ativa nesta máquina.','2026-03-11 16:57:11'),
(155,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 16:57:30'),
(156,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"HWID-DESK_LHFO\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','HWID-DESK_LHFO','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 16:58:06'),
(157,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','valid','Licença ativada com sucesso!','2026-03-11 16:59:05'),
(158,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique_1\"}','::1',NULL,200,'{\"status\":\"error\",\"message\":\"Licen\\u00e7a j\\u00e1 ativa em outro equipamento. Desative no outro equipamento para ativar aqui.\",\"license_status\":\"active_on_another_machine\",\"data\":null}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique_1','active_on_another_machine','Licença já ativa em outro equipamento. Desative no outro equipamento para ativar aqui.','2026-03-11 16:59:11'),
(159,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Heartbeat recebido com sucesso.\",\"heartbeat_status\":\"received\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','received','Heartbeat recebido com sucesso.','2026-03-11 17:02:10'),
(160,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','valid','Licença válida e já ativa nesta máquina.','2026-03-11 17:09:14'),
(161,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','valid','Licença válida e já ativa nesta máquina.','2026-03-11 17:09:26'),
(162,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,400,'{\"status\":\"error\",\"message\":\"C\\u00f3digo da licen\\u00e7a e Hardware ID s\\u00e3o obrigat\\u00f3rios para o heartbeat.\",\"heartbeat_status\":\"failed\"}','','DESK_LHFO_Henrique','failed','Código da licença e Hardware ID são obrigatórios para o heartbeat.','2026-03-11 17:11:52'),
(163,'/site/LicenseManager/api/heartbeat.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Heartbeat recebido com sucesso.\",\"heartbeat_status\":\"received\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','received','Heartbeat recebido com sucesso.','2026-03-11 17:12:02'),
(164,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','valid','Licença válida e já ativa nesta máquina.','2026-03-11 17:12:51'),
(165,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_Henrique\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_Henrique','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 17:37:02'),
(166,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929','valid','Licença ativada com sucesso!','2026-03-11 17:38:00'),
(167,'deactivate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 17:38:17'),
(168,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"],\"entitlements\":[\"captura\",\"ocr\",\"engines\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\"]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929','valid','Licença ativada com sucesso!','2026-03-11 17:38:36'),
(169,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478\",\"hardware_id\":\"DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a v\\u00e1lida e j\\u00e1 ativa nesta m\\u00e1quina.\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":300,\"vitalicia\":true,\"versao_software_associada\":null,\"modulos_habilitados\":[\"captura\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\",\"engines\",\"ocr\",\"workflow_designer\"],\"entitlements\":[{\"codigo\":\"captura\",\"quantidade\":1},{\"codigo\":\"docprocessingapi\",\"quantidade\":2},{\"codigo\":\"docprocessingweb\",\"quantidade\":2},{\"codigo\":\"docprocessingworker\",\"quantidade\":2},{\"codigo\":\"engines\",\"quantidade\":1},{\"codigo\":\"ocr\",\"quantidade\":1},{\"codigo\":\"workflow_designer\",\"quantidade\":1}]}}','LIC-2D964-2F764-ACAB1-C6A17-1E25B-03478','DESK_LHFO_0d1d77c267870d6d576bd01ad2c607e82faa7edeb13360967175a8c1f866a929','valid','Licença válida e já ativa nesta máquina.','2026-03-11 18:02:34'),
(170,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":null,\"vitalicia\":true,\"versao_software_associada\":\"2.0\",\"modulos_habilitados\":[],\"entitlements\":[]}}','LIC-46759-F77D9-EECE1-1C385-64301-41F34','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2026-03-11 20:49:26'),
(171,'deactivate_license.php','POST','{\"license_key\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a desativada com sucesso. O slot est\\u00e1 dispon\\u00edvel para reutiliza\\u00e7\\u00e3o.\",\"deactivation_status\":\"deactivated\"}','LIC-46759-F77D9-EECE1-1C385-64301-41F34','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','deactivated','Licença desativada com sucesso. O slot está disponível para reutilização.','2026-03-11 21:27:22'),
(172,'/site/LicenseManager/api/validate_license.php','POST','{\"license_key\":\"LIC-46759-F77D9-EECE1-1C385-64301-41F34\",\"hardware_id\":\"HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A\"}','::1',NULL,200,'{\"status\":\"success\",\"message\":\"Licen\\u00e7a ativada com sucesso!\",\"license_status\":\"valid\",\"data\":{\"produto_nome\":\"DocProcessing\",\"tipo_licenca\":\"Vital\\u00edcia\",\"data_termino_validade\":null,\"numero_usuarios\":null,\"vitalicia\":true,\"versao_software_associada\":\"2.0\",\"modulos_habilitados\":[\"captura\",\"docprocessingapi\",\"docprocessingweb\",\"docprocessingworker\",\"engines\",\"ocr\"],\"entitlements\":[{\"codigo\":\"captura\",\"quantidade\":1},{\"codigo\":\"docprocessingapi\",\"quantidade\":2},{\"codigo\":\"docprocessingweb\",\"quantidade\":2},{\"codigo\":\"docprocessingworker\",\"quantidade\":2},{\"codigo\":\"engines\",\"quantidade\":1},{\"codigo\":\"ocr\",\"quantidade\":1}]}}','LIC-46759-F77D9-EECE1-1C385-64301-41F34','HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A','valid','Licença ativada com sucesso!','2026-03-11 21:27:32');

/*Table structure for table `ativacoes` */

DROP TABLE IF EXISTS `ativacoes`;

CREATE TABLE `ativacoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `licenca_id` bigint unsigned NOT NULL,
  `hardware_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `identificador_instancia` varchar(255) DEFAULT NULL,
  `ip_ativacao` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_ativacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status_ativacao` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ultimo_heartbeat` datetime DEFAULT NULL,
  `ativa` tinyint(1) DEFAULT '1' COMMENT '1 para ativa, 0 para desativada',
  PRIMARY KEY (`id`),
  KEY `idx_ativa` (`ativa`),
  KEY `ativacoes_ibfk_1` (`licenca_id`),
  KEY `idx_ativacoes_hardware` (`hardware_id`),
  KEY `idx_ativacoes_licenca` (`licenca_id`),
  CONSTRAINT `ativacoes_ibfk_1` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `ativacoes` */

insert  into `ativacoes`(`id`,`licenca_id`,`hardware_id`,`identificador_instancia`,`ip_ativacao`,`data_ativacao`,`status_ativacao`,`ultimo_heartbeat`,`ativa`) values 
(1,3,'serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62',NULL,'::1','2025-05-12 04:19:02','inativa_api',NULL,0),
(2,14,'serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62',NULL,'::1','2025-05-12 04:54:18','inativa_api',NULL,0),
(3,14,'serverdesk-lhfo1978-hwid-1f0deb73d6eb4e40ab62',NULL,'::1','2025-05-12 04:54:43','inativa_api',NULL,0),
(4,15,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 04:57:11','inativa_api',NULL,0),
(5,15,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 04:57:41','inativa_api','2025-05-12 04:57:49',0),
(6,14,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 05:16:34','inativa_api',NULL,0),
(7,14,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 06:07:29','inativa_api',NULL,0),
(8,14,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 06:08:21','inativa_api',NULL,0),
(9,14,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 06:11:03','inativa_api',NULL,0),
(10,16,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 22:11:01','inativa_api',NULL,0),
(11,25,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 22:11:45','inativa_api',NULL,0),
(12,6,'SERVERDESK-LHFO1978-HWID-1F0DEB73D6EB4E40AB62',NULL,'::1','2025-05-12 22:12:23','inativa_api',NULL,0),
(13,70,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2025-11-26 18:49:51','inativa_api',NULL,0),
(14,70,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2025-11-26 19:13:47','inativa_api',NULL,0),
(15,70,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2025-11-26 19:17:18','inativa_api','2025-11-26 20:06:03',0),
(16,70,'HWID-DESK_LHFO-5ACA31B7F91F436B9C3EE39A',NULL,'::1','2025-11-26 19:47:59','ativa',NULL,1),
(17,70,'HWID-DESK_LHFO-',NULL,'::1','2025-11-26 19:48:11','inativa_api',NULL,0),
(18,70,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2025-11-26 21:12:57','ativa','2025-11-26 21:20:04',1),
(26,72,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2026-03-11 20:49:26','inativa',NULL,0),
(27,72,'HWID-DESK_LHFO-4ACA31B7F91F436B9C3EE39A',NULL,'::1','2026-03-11 21:27:32','ativa',NULL,1);

/*Table structure for table `clientes` */

DROP TABLE IF EXISTS `clientes`;

CREATE TABLE `clientes` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nome_cliente` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_cliente` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_cliente` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cnpj_cpf` varchar(20) DEFAULT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `estado` varchar(50) DEFAULT NULL,
  `cep` varchar(20) DEFAULT NULL,
  `pais` varchar(100) DEFAULT NULL,
  `empresa_id` bigint unsigned DEFAULT NULL,
  `observacoes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_cliente` (`email_cliente`),
  KEY `empresa_id` (`empresa_id`),
  KEY `idx_clientes_email` (`email_cliente`),
  KEY `idx_clientes_empresa` (`empresa_id`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `clientes` */

insert  into `clientes`(`id`,`nome_cliente`,`email_cliente`,`telefone_cliente`,`cnpj_cpf`,`endereco`,`cidade`,`estado`,`cep`,`pais`,`empresa_id`,`observacoes`,`ativo`,`data_cadastro`,`data_atualizacao`) values 
(1,'Cliente Teste','henrique.lhfo@hotmail.com','1122334455',NULL,NULL,NULL,NULL,NULL,NULL,3,'Testes de cadastro de cliente',1,'2025-05-10 20:04:23','2025-05-23 23:40:24'),
(2,'cliente 2','lhfo1978@gmail.com','1122334455',NULL,NULL,NULL,NULL,NULL,NULL,4,'Testet',1,'2025-05-13 00:17:53','2025-05-23 23:39:51');

/*Table structure for table `configuracoes` */

DROP TABLE IF EXISTS `configuracoes`;

CREATE TABLE `configuracoes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `chave_config` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor_config` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave_config` (`chave_config`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `configuracoes` */

insert  into `configuracoes`(`id`,`chave_config`,`valor_config`,`data_atualizacao`) values 
(13,'nome_aplicacao','License Manager','2025-05-22 16:46:50'),
(14,'email_suporte','suporte@x2xsystem.com.br','2025-05-10 20:59:41'),
(15,'api_url_base','https://x2xsystem.com.br/LicenseManager/api/','2025-05-10 01:01:01'),
(16,'dias_notificacao_expiracao','30','2025-05-10 01:01:01'),
(17,'permitir_registro_clientes','0','2025-05-10 01:01:01'),
(19,'smtp_host','email-ssl.com.br','2025-05-23 23:39:13'),
(20,'smtp_port','465','2025-05-23 23:39:13'),
(21,'smtp_user','info@x2xsystem.com.br','2025-05-23 23:39:13'),
(22,'smtp_pass','2EjA1nsygK(-s2ehhlZuUOLb','2025-05-23 23:39:13'),
(23,'smtp_from_email','info@x2xsystem.com.br','2025-05-23 23:39:13'),
(24,'smtp_secure','ssl','2025-05-23 23:51:27');

/*Table structure for table `configuracoesrenovacao` */

DROP TABLE IF EXISTS `configuracoesrenovacao`;

CREATE TABLE `configuracoesrenovacao` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `chave` varchar(255) NOT NULL,
  `valor` text,
  `descricao` text,
  `tipo` enum('string','int','decimal','boolean','json') DEFAULT 'string',
  `ativo` tinyint(1) DEFAULT '1',
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `configuracoesrenovacao` */

insert  into `configuracoesrenovacao`(`id`,`chave`,`valor`,`descricao`,`tipo`,`ativo`,`data_atualizacao`) values 
(1,'renovacao_automatica_habilitada','true','Habilita renovação automática de licenças','boolean',1,'2025-11-24 21:25:28'),
(2,'dias_notificacao_expiracao','30','Dias de antecedência para notificar expiração','int',1,'2025-11-24 21:25:28'),
(3,'max_renovacoes_por_licenca','10','Número máximo de renovações por licença','int',1,'2025-11-24 21:25:28'),
(4,'permitir_renovacao_expirada','false','Permite renovação de licenças já expiradas','boolean',1,'2025-11-24 21:25:28'),
(5,'valor_renovacao_padrao','0.00','Valor padrão para renovação','decimal',1,'2025-11-24 21:25:28'),
(6,'politica_renovacao','{\"permitir_renovacao_parcial\": true, \"cobrar_taxa_atraso\": true, \"desconto_renovacao_antecipada\": 0.10}','Política de renovação em formato JSON','json',1,'2025-11-24 21:25:28');

/*Table structure for table `empresas` */

DROP TABLE IF EXISTS `empresas`;

CREATE TABLE `empresas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `razao_social` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_fantasia` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cnpj` varchar(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `inscricao_estadual` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inscricao_municipal` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefone_principal` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_principal` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_logradouro` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_numero` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_complemento` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_bairro` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_cidade` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_estado` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endereco_cep` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacoes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cnpj` (`cnpj`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `empresas` */

insert  into `empresas`(`id`,`razao_social`,`nome_fantasia`,`cnpj`,`inscricao_estadual`,`inscricao_municipal`,`telefone_principal`,`email_principal`,`endereco_logradouro`,`endereco_numero`,`endereco_complemento`,`endereco_bairro`,`endereco_cidade`,`endereco_estado`,`endereco_cep`,`observacoes`,`data_cadastro`,`data_atualizacao`) values 
(3,'Empresa Exemplo Alpha Ltda','Alpha Soluções','11.111.111/0001-11',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-05-09 23:46:10','2025-05-09 23:46:10'),
(4,'Beta Tecnologia e Inovação SA','Beta Tech','22.222.222/0001-22',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-05-09 23:46:10','2025-05-09 23:46:10'),
(5,'Empresa Teste LTDA','Empresa Teste','12.345.678/0001-90',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-24 21:25:28','2025-11-24 21:25:28');

/*Table structure for table `historicorenovacoes` */

DROP TABLE IF EXISTS `historicorenovacoes`;

CREATE TABLE `historicorenovacoes` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `licenca_id` bigint unsigned NOT NULL,
  `solicitacao_id` bigint unsigned DEFAULT NULL,
  `regra_id` bigint DEFAULT NULL,
  `tipo_renovacao_id` bigint DEFAULT NULL,
  `data_renovacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_anterior_termino` datetime DEFAULT NULL,
  `data_nova_termino` datetime DEFAULT NULL,
  `valor_cobrado` decimal(10,2) DEFAULT '0.00',
  `admin_id` bigint unsigned DEFAULT NULL,
  `observacoes` text,
  `metodo_renovacao` varchar(50) DEFAULT 'Manual',
  PRIMARY KEY (`id`),
  KEY `licenca_id` (`licenca_id`),
  KEY `solicitacao_id` (`solicitacao_id`),
  KEY `regra_id` (`regra_id`),
  KEY `tipo_renovacao_id` (`tipo_renovacao_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `historicorenovacoes_ibfk_1` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historicorenovacoes_ibfk_2` FOREIGN KEY (`solicitacao_id`) REFERENCES `solicitacoesrenovacao` (`id`) ON DELETE SET NULL,
  CONSTRAINT `historicorenovacoes_ibfk_3` FOREIGN KEY (`regra_id`) REFERENCES `regrasrenovacao` (`id`) ON DELETE SET NULL,
  CONSTRAINT `historicorenovacoes_ibfk_4` FOREIGN KEY (`tipo_renovacao_id`) REFERENCES `tiposrenovacao` (`id`) ON DELETE SET NULL,
  CONSTRAINT `historicorenovacoes_ibfk_5` FOREIGN KEY (`admin_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `historicorenovacoes` */

/*Table structure for table `impostos_encargos` */

DROP TABLE IF EXISTS `impostos_encargos`;

CREATE TABLE `impostos_encargos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sigla` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Ex.: ISS, PIS, COFINS',
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percentual' COMMENT 'percentual ou fixo',
  `valor` decimal(12,4) NOT NULL DEFAULT '0.0000' COMMENT 'Percentual (0-100) ou valor fixo',
  `moeda` char(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Para tipo fixo',
  `aplicavel_a` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'geral' COMMENT 'geral, produto, licenca, modulo',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `ordem_exibicao` int unsigned DEFAULT '0',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_impostos_ativo` (`ativo`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `impostos_encargos` */

/*Table structure for table `licenca_modulos` */

DROP TABLE IF EXISTS `licenca_modulos`;

CREATE TABLE `licenca_modulos` (
  `licenca_id` bigint unsigned NOT NULL,
  `modulo_id` int unsigned NOT NULL,
  `quantidade` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`licenca_id`,`modulo_id`),
  KEY `fk_lm_modulo` (`modulo_id`),
  CONSTRAINT `fk_licenca_modulos_licenca` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_licenca_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `licenca_modulos` */

insert  into `licenca_modulos`(`licenca_id`,`modulo_id`,`quantidade`) values 
(72,1,1),
(72,3,1),
(72,7,2),
(72,8,2),
(72,9,2),
(73,1,1),
(73,3,1),
(73,7,2),
(73,8,2),
(73,9,2),
(75,1,1),
(75,7,1),
(75,8,1),
(75,9,1);

/*Table structure for table `licencas` */

DROP TABLE IF EXISTS `licencas`;

CREATE TABLE `licencas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `produto_id` bigint unsigned NOT NULL,
  `cliente_id` bigint unsigned NOT NULL,
  `tipo_licenca_id` int unsigned DEFAULT NULL,
  `codigo_licenca` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_licenca` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_inicio_validade` date DEFAULT NULL,
  `data_termino_validade` date DEFAULT NULL,
  `vitalicia` tinyint(1) NOT NULL DEFAULT '0',
  `versao_software_associada` varchar(50) DEFAULT NULL,
  `status_licenca` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pendente Ativação',
  `status_assinatura` varchar(30) DEFAULT 'ativa',
  `numero_usuarios` bigint unsigned DEFAULT NULL,
  `numero_usuarios_ativos_reportado` int unsigned DEFAULT NULL,
  `numero_ativacoes_permitidas` bigint unsigned DEFAULT '1',
  `limite_processos_demo` int unsigned DEFAULT NULL,
  `uso_processos_demo` int unsigned NOT NULL DEFAULT '0',
  `numero_ativacoes_realizadas` bigint unsigned DEFAULT '0',
  `observacoes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `api_permite_reutilizacao_slot` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'Se TRUE, desativação via API libera o slot para reuso. Se FALSE, desativação via API também consome o slot permitido.',
  `ultimo_heartbeat` datetime DEFAULT NULL,
  `data_ultima_notificacao_expiracao` date DEFAULT NULL COMMENT 'Data da última notificação de expiração enviada',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_licenca` (`codigo_licenca`),
  KEY `produto_id` (`produto_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `idx_status_licenca` (`status_licenca`),
  KEY `idx_data_termino_validade` (`data_termino_validade`),
  KEY `idx_licencas_codigo` (`codigo_licenca`),
  KEY `idx_licencas_cliente` (`cliente_id`),
  KEY `idx_licencas_produto` (`produto_id`),
  KEY `idx_licencas_status` (`status_licenca`),
  CONSTRAINT `licencas_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `licencas` */

insert  into `licencas`(`id`,`produto_id`,`cliente_id`,`tipo_licenca_id`,`codigo_licenca`,`tipo_licenca`,`data_inicio_validade`,`data_termino_validade`,`vitalicia`,`versao_software_associada`,`status_licenca`,`status_assinatura`,`numero_usuarios`,`numero_usuarios_ativos_reportado`,`numero_ativacoes_permitidas`,`limite_processos_demo`,`uso_processos_demo`,`numero_ativacoes_realizadas`,`observacoes`,`api_permite_reutilizacao_slot`,`ultimo_heartbeat`,`data_ultima_notificacao_expiracao`,`data_criacao`,`data_atualizacao`) values 
(2,2,1,NULL,'LIC-0401055A2955','Demonstração','2025-05-10','2025-11-23',0,NULL,'Expirada','ativa',NULL,NULL,1,NULL,0,0,'Testes de cadastro de licenças.',1,NULL,'2025-11-27','2025-05-10 20:05:46','2025-11-27 00:21:53'),
(3,2,1,NULL,'LIC-5093B85568D8','Demonstração','2025-05-11','2025-05-23',0,NULL,'Bloqueada','ativa',NULL,NULL,1,NULL,0,0,'Testes de cadastro de licença.',0,NULL,'2025-11-27','2025-05-11 18:57:05','2025-11-27 00:21:51'),
(4,2,1,NULL,'LIC-07948-E00D6-3C965','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(5,2,1,NULL,'LIC-6F7A0-8AA78-98A20','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(6,2,1,NULL,'LIC-12174-8B4CF-DC23F','Anual','2025-05-11','2026-05-11',0,NULL,'Desativada','ativa',NULL,NULL,0,NULL,0,0,'Teste de liberação de 10 licenças.',1,'2025-05-12 22:12:23',NULL,'2025-05-11 21:11:02','2025-05-12 22:12:37'),
(7,2,1,NULL,'LIC-4DCB1-6EECF-B335D','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(8,2,1,NULL,'LIC-21BE4-067FB-62E35','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(9,2,1,NULL,'LIC-B71F6-77255-3E205','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(10,2,1,NULL,'LIC-8BCDB-9F41B-3CC55','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(11,2,1,NULL,'LIC-66EA9-664D1-EEBAD','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-11 21:11:02'),
(12,2,1,NULL,'LIC-16CA0-6804A-BDD19','Anual','2025-05-11','2026-05-11',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-12 01:40:34'),
(13,2,1,NULL,'LIC-18B05-45A87-FA941','Anual','2025-05-11','2026-05-22',0,NULL,'Ativa','ativa',NULL,NULL,1,NULL,0,0,'Teste de liberação de 10 licenças.\r\nAlterada para término em 22/05/2025',1,NULL,NULL,'2025-05-11 21:11:02','2025-05-22 09:19:18'),
(14,2,1,NULL,'LIC-C38B1-5B880-9FB7D-E6EAE-0B324-EDBC5','Semestral','2025-05-12','2025-05-19',0,NULL,'Desativada','ativa',NULL,NULL,0,NULL,0,0,'Teste de licenças DEMO',1,'2025-05-12 06:11:03','2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:48'),
(15,2,1,NULL,'LIC-BBD21-0667F-12F13-CFAB7-E304A-F8175','Semestral','2025-05-12','2025-05-19',0,NULL,'Desativada','ativa',NULL,NULL,0,NULL,0,0,'Teste de licenças DEMO',1,'2025-05-12 04:57:49','2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:46'),
(16,2,1,NULL,'LIC-81D82-A9CBF-237BF-6DB53-BF5ED-E26F2','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de licenças DEMO',1,'2025-05-12 22:11:01','2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:44'),
(17,2,1,NULL,'LIC-A87DE-55FE0-59931-AB3E6-95430-89DA6','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:41'),
(18,2,1,NULL,'LIC-97A81-8FDD2-9B252-31D27-EE9B3-582FA','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:39'),
(19,2,1,NULL,'LIC-6ABAE-A3B30-28B64-0856C-EC214-B9029','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:37'),
(20,2,1,NULL,'LIC-B885B-ABF41-D6B04-884FD-3D51B-44DCE','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:34'),
(21,2,1,NULL,'LIC-8DE50-CEA13-2A131-9583C-9D2BE-7B929','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:32'),
(22,2,1,NULL,'LIC-5D348-1D218-54F10-C82FF-70549-7C5FA','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:29'),
(23,2,1,NULL,'LIC-BACB2-E05B6-41758-77A6D-0643A-39BD4','Semestral','2025-05-12','2025-05-19',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'Teste de licenças DEMO',1,NULL,'2025-11-27','2025-05-12 03:36:27','2025-11-27 00:21:27'),
(24,2,1,NULL,'LIC-17885-25E9D-62B19-B596A-81CDA-7A143','Demonstração','2025-05-12','2025-05-22',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'',0,NULL,'2025-11-27','2025-05-12 10:21:02','2025-11-27 00:21:24'),
(25,2,1,NULL,'LIC-1C4DA-E45B2-825DB-31C6B-192A9-F59E7','Demonstração','2025-05-12','2025-05-22',0,NULL,'Desativada','ativa',NULL,NULL,0,NULL,0,0,'',0,'2025-05-12 22:11:45','2025-11-27','2025-05-12 11:09:10','2025-11-27 00:21:22'),
(26,2,2,NULL,'LIC-F33B5-64004-31E67-59436-15671-8B52E','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:56'),
(27,2,2,NULL,'LIC-607BF-D4DF0-F0E4E-6A69C-B4365-8D796','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:53'),
(28,2,2,NULL,'LIC-5A42C-96504-32DCE-5C114-A812C-3A8C6','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:51'),
(29,2,2,NULL,'LIC-BF449-201FD-7896F-34F6B-94EFD-7404E','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:49'),
(30,2,2,NULL,'LIC-88B2F-8A797-1EF38-5EF16-B16A9-95C71','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:46'),
(31,2,2,NULL,'LIC-746DB-71E24-46DAA-6EB4D-6B6EE-36D56','Demonstração','2025-05-13','2025-06-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:44'),
(32,2,2,NULL,'LIC-D6D31-6BEA0-95316-A6A76-97BD3-1D9F5','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:41'),
(33,2,2,NULL,'LIC-C0CDF-41179-4168E-688C6-011EB-20ADF','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:39'),
(34,2,2,NULL,'LIC-94E24-E3BC8-BC722-32011-93344-EFB45','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:36'),
(35,2,2,NULL,'LIC-2E93C-DD196-699AA-C7D9D-3099F-891FB','Demonstração','2025-05-13','2025-05-23',0,NULL,'Pendente Ativação','ativa',NULL,NULL,2,NULL,0,0,'01 - Teste de lote de licenças',1,NULL,'2025-11-27','2025-05-13 00:19:37','2025-11-27 00:20:34'),
(36,2,1,NULL,'LIC-76032-9291F-D4DF1-2C7CC-6045C-ECC52','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:20'),
(37,2,1,NULL,'LIC-00A58-82116-917FA-A929A-72D17-ED12B','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:17'),
(38,2,1,NULL,'LIC-5FF7C-54BD1-CD710-EC0B7-0E5DA-50D98','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:15'),
(39,2,1,NULL,'LIC-BF00D-3390E-3E4C5-66265-0095C-34458','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:12'),
(40,2,1,NULL,'LIC-75BAD-8E425-CE51A-0B6C9-8D167-F4F7C','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:10'),
(41,2,1,NULL,'LIC-4583E-A4F7C-3E2F0-B5687-093CF-52618','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:08'),
(42,2,1,NULL,'LIC-94213-D78C3-37729-ADDA1-1EB91-225D2','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:05'),
(43,2,1,NULL,'LIC-F0057-B39F4-C6DAE-BB238-CC696-5B564','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:03'),
(44,2,1,NULL,'LIC-980D0-0B693-0A747-E017A-953DE-84058','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:21:01'),
(45,2,1,NULL,'LIC-7932A-70622-96D8B-2E09E-42B51-3BAEB','Demonstração','2025-05-22','2025-05-30',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Licenças de demonstração.',1,NULL,'2025-11-27','2025-05-22 09:14:00','2025-11-27 00:20:58'),
(46,4,2,NULL,'LIC-61B15-0D400-F0DC6-B0B62-1047B-9C99A','Demonstração','2025-05-22','2025-05-21',0,NULL,'Ativa','ativa',NULL,NULL,1,NULL,0,0,'Licença de demonstração - venceu em 21/05/2025',0,NULL,'2025-11-27','2025-05-22 21:41:58','2025-11-27 00:22:00'),
(47,3,1,NULL,'LIC-BE6AC-AC30C-68C44-7B88D-BAB2F-8EE48','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(48,3,1,NULL,'LIC-46F2D-8E593-6BCA6-9410E-D7E26-354FC','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(49,3,1,NULL,'LIC-AAADF-B942A-24F51-4AD40-43D00-629F2','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(50,3,1,NULL,'LIC-A169A-0D69D-537A6-4F575-E91E5-0FBC8','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(51,3,1,NULL,'LIC-621EC-86530-9FA44-F9D58-CCC55-DE835','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(52,3,1,NULL,'LIC-1709C-217B3-FEAD8-18987-20B7D-B4E9D','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(53,3,1,NULL,'LIC-50CDE-43FB4-661EA-3F32B-4D5B3-63275','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(54,3,1,NULL,'LIC-3DF4F-1C760-93FE0-DA75C-F9E5F-2A86D','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(55,3,1,NULL,'LIC-ED701-2BA5F-A64DE-F29F3-19E2A-864DA','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(56,3,1,NULL,'LIC-60578-4C60E-5CAF9-32A9D-9409E-CC599','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:32:02','2025-08-11 21:32:02'),
(57,3,1,NULL,'LIC-9B585-DBA17-116DB-78F9D-26F78-69E32','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(58,3,1,NULL,'LIC-E2CA2-19D9A-32196-8A571-1E007-651AD','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(59,3,1,NULL,'LIC-3C1CB-70AD5-C2F7B-4A689-DBF10-06E91','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(60,3,1,NULL,'LIC-592F4-A0FFA-98EE2-10713-1B898-F66A8','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(61,3,1,NULL,'LIC-209DE-85FD6-B8067-C47A6-9E78C-3DFB2','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(62,3,1,NULL,'LIC-EBE71-52363-28E1C-6E521-11A75-5B9B9','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(63,3,1,NULL,'LIC-3DCD5-1CCA2-38782-F3FCD-F033B-85E6D','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(64,3,1,NULL,'LIC-A5E5B-6629D-5EB4F-34C06-67D95-6E24A','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(65,3,1,NULL,'LIC-B22D2-D7BF1-BDEDB-C46DF-F7180-C6348','Anual','2025-08-12','2026-08-11',0,NULL,'Pendente Ativação','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-08-11 21:34:59'),
(66,3,1,NULL,'LIC-F6C4B-F81AC-F29F9-3BFBE-160AB-B40FD','Anual','2025-08-12','2026-08-11',0,NULL,'Expirada','ativa',1,NULL,1,NULL,0,0,'Liberação de licenças de Engine OCR (Anual)',1,NULL,NULL,'2025-08-11 21:34:59','2025-11-26 23:54:34'),
(67,3,1,NULL,'LIC-41C4B-3F08C-49684-387F4-E51F5-594B9','Demonstração','2025-08-11','2025-08-15',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'',1,NULL,'2025-11-27','2025-08-11 21:58:17','2025-11-27 00:21:58'),
(69,3,2,NULL,'LIC-31654-62A30-537EB-B3324-4E3F4-82070','Demonstração','2025-11-25','2025-12-06',0,NULL,'Pendente Ativação','ativa',NULL,NULL,1,NULL,0,0,'Teste de cadastro de licença.',1,NULL,'2025-11-27','2025-11-25 18:05:48','2025-12-02 14:11:25'),
(70,4,1,NULL,'LIC-0AF46-04A21-6F9E7-7BD19-9E3BC-80C6E','Demonstração','2025-11-26','2025-11-28',0,NULL,'Ativa','ativa',NULL,NULL,3,NULL,0,2,'TESTE de cadastro de licença',1,'2025-11-26 21:20:04','2025-11-27','2025-11-26 17:10:26','2025-11-27 00:22:02'),
(72,5,2,NULL,'LIC-46759-F77D9-EECE1-1C385-64301-41F34','Vitalícia','2026-03-11',NULL,1,'2.0','Ativa','ativa',NULL,NULL,1,350,0,1,'',1,'2026-03-11 21:27:32',NULL,'2026-03-11 20:38:01','2026-03-11 21:47:53'),
(73,5,1,NULL,'LIC-55BCF-BDF35-13F2E-34F18-D67D7-8C1B9','Anual','2026-03-11',NULL,0,'2.0','Pendente Ativação','ativa',300,NULL,1,NULL,0,0,'TESTE 02',1,NULL,NULL,'2026-03-11 21:52:50','2026-03-11 21:52:50'),
(75,5,2,NULL,'LIC-B6FA5-4A065-7CA5E-382FA-2F34C-09DF1','Por Usuário','2026-03-11',NULL,0,NULL,'Pendente Ativação','ativa',10,NULL,1,NULL,0,0,'',1,NULL,NULL,'2026-03-11 22:00:25','2026-03-11 22:00:25');

/*Table structure for table `modulo_precos` */

DROP TABLE IF EXISTS `modulo_precos`;

CREATE TABLE `modulo_precos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `modulo_id` int unsigned NOT NULL,
  `valor` decimal(12,2) NOT NULL DEFAULT '0.00',
  `moeda` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BRL',
  `periodicidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'anual',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_modulo_precos_modulo` (`modulo_id`),
  CONSTRAINT `fk_modulo_precos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `modulo_precos` */

/*Table structure for table `modulos` */

DROP TABLE IF EXISTS `modulos`;

CREATE TABLE `modulos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `modulos` */

insert  into `modulos`(`id`,`codigo`,`nome`,`descricao`,`ativo`) values 
(1,'captura','Captura','Módulo de captura de documentos',1),
(2,'workflow_designer','Workflow Designer','Designer de fluxos de trabalho',1),
(3,'ocr','OCR','Reconhecimento óptico de caracteres',1),
(5,'engines','Engines','Motores de processamento',1),
(6,'cmc7','MICR_CMC7','Engine de reconhecimento de caracteres do tipo CMC7.',1),
(7,'docprocessingapi','DocProcessing.API','API do sistema DocProcessing',1),
(8,'docprocessingweb','DocProcessing.WEB','Portal Web (Admin/Cliente)',1),
(9,'docprocessingworker','DocProcessing.WORKER','Orquestrador de processos',1);

/*Table structure for table `precificacao` */

DROP TABLE IF EXISTS `precificacao`;

CREATE TABLE `precificacao` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `produto_id` bigint unsigned NOT NULL,
  `tipo_licenca_id` int unsigned DEFAULT NULL,
  `nome_faixa` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Ex.: 1-10 usuários, 11-50 usuários',
  `valor` decimal(12,2) NOT NULL DEFAULT '0.00',
  `moeda` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BRL',
  `periodicidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'anual' COMMENT 'anual, mensal, unico, por_usuario, por_instancia',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_precificacao_produto` (`produto_id`),
  KEY `idx_precificacao_tipo` (`tipo_licenca_id`),
  CONSTRAINT `fk_precificacao_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_precificacao_tipo` FOREIGN KEY (`tipo_licenca_id`) REFERENCES `tipos_licenca` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `precificacao` */

/*Table structure for table `precificacao_modulo_produto` */

DROP TABLE IF EXISTS `precificacao_modulo_produto`;

CREATE TABLE `precificacao_modulo_produto` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `produto_id` bigint unsigned NOT NULL,
  `modulo_id` int unsigned NOT NULL,
  `valor` decimal(12,2) NOT NULL DEFAULT '0.00',
  `moeda` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BRL',
  `periodicidade` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'anual',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_modulo_produto` (`produto_id`,`modulo_id`),
  KEY `idx_pmp_produto` (`produto_id`),
  KEY `idx_pmp_modulo` (`modulo_id`),
  CONSTRAINT `fk_pmp_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pmp_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `precificacao_modulo_produto` */

/*Table structure for table `produto_modulos` */

DROP TABLE IF EXISTS `produto_modulos`;

CREATE TABLE `produto_modulos` (
  `produto_id` bigint unsigned NOT NULL,
  `modulo_id` int unsigned NOT NULL,
  PRIMARY KEY (`produto_id`,`modulo_id`),
  KEY `fk_pm_modulo` (`modulo_id`),
  CONSTRAINT `fk_produto_modulos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_produto_modulos_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `produto_modulos` */

insert  into `produto_modulos`(`produto_id`,`modulo_id`) values 
(2,1),
(4,1),
(5,1),
(2,2),
(4,2),
(2,3),
(4,3),
(5,3),
(2,5),
(4,5),
(5,5),
(2,6),
(3,6),
(4,6),
(2,7),
(4,7),
(5,7),
(2,8),
(4,8),
(5,8),
(2,9),
(4,9),
(5,9);

/*Table structure for table `produtos` */

DROP TABLE IF EXISTS `produtos`;

CREATE TABLE `produtos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `versao` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descricao` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `pacote` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pacote_instalacao` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `produtos` */

insert  into `produtos`(`id`,`nome`,`versao`,`descricao`,`ativo`,`data_cadastro`,`data_atualizacao`,`pacote`,`pacote_instalacao`) values 
(2,'teste','1.0.0.2','Teste de cadastro de produto',1,'2025-05-10 18:23:06','2025-11-25 18:04:24','1747962714_WindowsAppCMC7.rar','1764104664_vs_SSMS.exe'),
(3,'Engine MICR_CMC7','2.0.1.2','Teste de cadastro de produto (Engine MICR_CMC7)',1,'2025-08-11 21:28:19','2026-03-11 17:59:01','1754958499_adderini-folding-stock-alexkart-220230129-137324-1rkk0sf.zip','1764109912_vcredist_2010_sp1_x64.exe'),
(4,'Software Teste','1.0','Produto de teste para demonstração',1,'2025-11-24 21:25:28','2025-11-25 18:03:33',NULL,'1764104613_VisualStudioSetup.exe'),
(5,'DocProcessing','2.0','Sistema de processamento de documentos',1,'2026-03-11 16:38:35','2026-03-11 20:33:11',NULL,NULL);

/*Table structure for table `regras_comerciais` */

DROP TABLE IF EXISTS `regras_comerciais`;

CREATE TABLE `regras_comerciais` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Ex.: Manutenção evolutiva, Suporte',
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manutencao_evolutiva' COMMENT 'manutencao_evolutiva, suporte',
  `percentual` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT 'Percentual sobre base (produto/licença)',
  `aplicavel_a` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'licenca' COMMENT 'produto, licenca, geral',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `observacoes` text COLLATE utf8mb4_unicode_ci,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_regras_tipo` (`tipo`),
  KEY `idx_regras_ativo` (`ativo`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `regras_comerciais` */

insert  into `regras_comerciais`(`id`,`nome`,`tipo`,`percentual`,`aplicavel_a`,`ativo`,`observacoes`,`data_criacao`,`data_atualizacao`) values 
(1,'Manutenção Evolutiva e Suporte por 12 meses','manutencao_evolutiva',0.10,'produto',1,'Manutenção evolutiva e suporte conforme acordo comercial.','2026-03-11 18:19:20','2026-03-11 18:19:20');

/*Table structure for table `regrasrenovacao` */

DROP TABLE IF EXISTS `regrasrenovacao`;

CREATE TABLE `regrasrenovacao` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `descricao` text,
  `produto_id` bigint unsigned DEFAULT NULL,
  `tipo_licenca` varchar(100) DEFAULT NULL,
  `dias_antecedencia` int DEFAULT '30',
  `dias_renovacao` int DEFAULT '365',
  `permitir_renovacao_automatica` tinyint(1) DEFAULT '0',
  `requer_aprovacao_admin` tinyint(1) DEFAULT '1',
  `max_renovacoes` int DEFAULT '0',
  `valor_renovacao` decimal(10,2) DEFAULT '0.00',
  `ativo` tinyint(1) DEFAULT '1',
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `regrasrenovacao_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `regrasrenovacao` */

/*Table structure for table `solicitacoesrenovacao` */

DROP TABLE IF EXISTS `solicitacoesrenovacao`;

CREATE TABLE `solicitacoesrenovacao` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `licenca_id` bigint unsigned NOT NULL,
  `cliente_id` bigint NOT NULL,
  `data_solicitacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(50) DEFAULT 'Pendente',
  `observacoes_cliente` text,
  `observacoes_admin` text,
  `informacoes_analise` text,
  `data_resposta` datetime DEFAULT NULL,
  `admin_id_analise` bigint unsigned DEFAULT NULL,
  `status_solicitacao` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pendente',
  `data_resolucao` datetime DEFAULT NULL,
  `resolvido_por_usuario_id` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `licenca_id` (`licenca_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `resolvido_por_usuario_id` (`admin_id_analise`),
  CONSTRAINT `solicitacoesrenovacao_ibfk_1` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoesrenovacao_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitacoesrenovacao_ibfk_3` FOREIGN KEY (`admin_id_analise`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `solicitacoesrenovacao` */

insert  into `solicitacoesrenovacao`(`id`,`licenca_id`,`cliente_id`,`data_solicitacao`,`status`,`observacoes_cliente`,`observacoes_admin`,`informacoes_analise`,`data_resposta`,`admin_id_analise`,`status_solicitacao`,`data_resolucao`,`resolvido_por_usuario_id`) values 
(1,69,2,'2025-12-02 14:09:32','Pendente',NULL,'estamos analisando o pedido',NULL,NULL,NULL,'Concluída','2025-12-02 14:10:44',3),
(2,46,2,'2025-12-02 15:26:45','Pendente',NULL,NULL,NULL,NULL,NULL,'Pendente',NULL,NULL);

/*Table structure for table `tipos_licenca` */

DROP TABLE IF EXISTS `tipos_licenca`;

CREATE TABLE `tipos_licenca` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `tipos_licenca` */

insert  into `tipos_licenca`(`id`,`nome`,`slug`,`descricao`,`ativo`) values 
(1,'Anual','anual','Licença por 12 meses',1),
(2,'Mensal','mensal','Licença por 1 mês, renovável',1),
(3,'Vitalícia','vitalicia','Uso perpétuo da versão contratada',1),
(4,'Por Usuário','por_usuario','Cobrança conforme número de usuários',1),
(5,'Por Instância','por_instancia','Uma instalação/instância por licença',1),
(6,'Personalizada','personalizada','Módulos e recursos definidos sob medida',1),
(7,'Demonstração','demonstracao','Período de teste com limites',1);

/*Table structure for table `tiposrenovacao` */

DROP TABLE IF EXISTS `tiposrenovacao`;

CREATE TABLE `tiposrenovacao` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `descricao` text,
  `dias_duracao` int NOT NULL,
  `multiplicador_valor` decimal(5,2) DEFAULT '1.00',
  `ativo` tinyint(1) DEFAULT '1',
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `tiposrenovacao` */

insert  into `tiposrenovacao`(`id`,`nome`,`descricao`,`dias_duracao`,`multiplicador_valor`,`ativo`,`data_criacao`) values 
(1,'Mensal','Renovação por 30 dias',30,0.10,1,'2025-11-24 21:25:28'),
(2,'Trimestral','Renovação por 90 dias',90,0.25,1,'2025-11-24 21:25:28'),
(3,'Semestral','Renovação por 180 dias',180,0.50,1,'2025-11-24 21:25:28'),
(4,'Anual','Renovação por 365 dias',365,1.00,1,'2025-11-24 21:25:28'),
(5,'Bienal','Renovação por 730 dias',730,1.80,1,'2025-11-24 21:25:28'),
(6,'Mensal','Renovação por 30 dias',30,0.10,1,'2025-11-24 21:25:44'),
(7,'Trimestral','Renovação por 90 dias',90,0.25,1,'2025-11-24 21:25:44'),
(8,'Semestral','Renovação por 180 dias',180,0.50,1,'2025-11-24 21:25:44'),
(9,'Anual','Renovação por 365 dias',365,1.00,1,'2025-11-24 21:25:44'),
(10,'Bienal','Renovação por 730 dias',730,1.80,1,'2025-11-24 21:25:44');

/*Table structure for table `usuarios` */

DROP TABLE IF EXISTS `usuarios`;

CREATE TABLE `usuarios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nome_usuario` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `senha_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_completo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cliente_id_associado` bigint DEFAULT NULL,
  `tipo_usuario` enum('admin','cliente') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cliente',
  `ativo` tinyint(1) NOT NULL DEFAULT '1',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_ultimo_login` datetime DEFAULT NULL,
  `token_redefinicao_senha` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data_expiracao_token` datetime DEFAULT NULL,
  `data_criacao` datetime DEFAULT CURRENT_TIMESTAMP,
  `data_atualizacao` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome_usuario` (`nome_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_token_redefinicao` (`token_redefinicao_senha`),
  KEY `fk_usuarios_cliente_id_associado` (`cliente_id_associado`),
  KEY `idx_usuarios_nome` (`nome_usuario`),
  KEY `idx_usuarios_email` (`email`),
  KEY `idx_usuarios_tipo` (`tipo_usuario`),
  CONSTRAINT `fk_usuarios_cliente_id_associado` FOREIGN KEY (`cliente_id_associado`) REFERENCES `clientes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `usuarios` */

insert  into `usuarios`(`id`,`nome_usuario`,`senha_hash`,`email`,`nome_completo`,`cliente_id_associado`,`tipo_usuario`,`ativo`,`data_cadastro`,`data_ultimo_login`,`token_redefinicao_senha`,`data_expiracao_token`,`data_criacao`,`data_atualizacao`) values 
(3,'admin','$2y$10$3pyVDlK5a4NfsTnYk6rMz.R0iclMNyZyWie.1oqmpvesl7WhZQ9Ei','admin@x2x.com','Administrador X2X',NULL,'admin',1,'2025-05-10 00:29:04','2026-03-11 21:04:04',NULL,NULL,'2025-05-11 18:48:52','2026-03-11 21:04:04'),
(4,'cliente','$2y$10$3pyVDlK5a4NfsTnYk6rMz.R0iclMNyZyWie.1oqmpvesl7WhZQ9Ei','henrique.lhfo@hotmail.com','Cliente Teste',1,'cliente',1,'2025-05-11 19:29:15','2026-01-19 17:03:27',NULL,NULL,'2025-05-11 19:29:15','2026-01-19 17:03:27'),
(5,'cliente2','$2y$10$kz5oWkhv9ykAlNd8oyoCy.U4khZoGVp9k1XDDDrM5BoPtR3fnxFh2','lhfo1978@gmail.com','cliente 2',2,'cliente',1,'2025-05-13 00:17:54','2026-03-03 08:55:06',NULL,NULL,'2025-05-13 00:17:54','2026-03-03 08:55:06');

/* Procedure structure for procedure `sp_create_admin_audit_log` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_admin_audit_log` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_admin_audit_log`(
    IN p_usuario_id BIGINT,
    IN p_nome_usuario_admin VARCHAR(100),
    IN p_acao_realizada VARCHAR(255),
    IN p_entidade_afetada VARCHAR(100),
    IN p_id_entidade_afetada VARCHAR(255),
    IN p_detalhes_acao TEXT,
    IN p_ip_origem VARCHAR(45),
    IN p_user_agent TEXT
)
BEGIN
    INSERT INTO adminauditlogs (
        usuario_id, nome_usuario_admin, acao_realizada, entidade_afetada,
        id_entidade_afetada, detalhes_acao, ip_origem, user_agent, data_log
    )
    VALUES (
        p_usuario_id, p_nome_usuario_admin, p_acao_realizada, p_entidade_afetada,
        p_id_entidade_afetada, p_detalhes_acao, p_ip_origem, p_user_agent, NOW()
    );
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_api_log` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_api_log` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_api_log`(
    IN p_endpoint VARCHAR(255),
    IN p_metodo_http VARCHAR(10),
    IN p_ip_origem VARCHAR(45),
    IN p_user_agent TEXT,
    IN p_parametros_request TEXT,
    IN p_status_resposta_http INT,
    IN p_corpo_resposta TEXT,
    IN p_licenca_key_tentativa VARCHAR(255),
    IN p_hardware_id_tentativa VARCHAR(255),
    IN p_status_licenca_retornado VARCHAR(50),
    IN p_mensagem_retornada TEXT
)
BEGIN
    INSERT INTO apilogs (
        data_log, endpoint, metodo_http, ip_origem, user_agent, parametros_request,
        status_resposta_http, corpo_resposta, licenca_key_tentativa, hardware_id_tentativa,
        status_licenca_retornado, mensagem_retornada
    )
    VALUES (
        NOW(), p_endpoint, p_metodo_http, p_ip_origem, p_user_agent, p_parametros_request,
        p_status_resposta_http, p_corpo_resposta, p_licenca_key_tentativa, p_hardware_id_tentativa,
        p_status_licenca_retornado, p_mensagem_retornada
    );
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_ativacao`(
    IN p_licenca_id BIGINT,
    IN p_hardware_id VARCHAR(255),
    IN p_ip_ativacao VARCHAR(45),
    IN p_status_ativacao VARCHAR(50)
)
BEGIN
    INSERT INTO ativacoes (licenca_id, hardware_id, data_ativacao, ip_ativacao, status_ativacao, ativa)
    VALUES (p_licenca_id, p_hardware_id, NOW(), p_ip_ativacao, p_status_ativacao, 1);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_cliente`(
    IN p_nome_cliente VARCHAR(255),
    IN p_email_cliente VARCHAR(255),
    IN p_telefone_cliente VARCHAR(50),
    IN p_cnpj_cpf VARCHAR(20),
    IN p_endereco VARCHAR(255),
    IN p_cidade VARCHAR(100),
    IN p_estado VARCHAR(50),
    IN p_cep VARCHAR(20),
    IN p_pais VARCHAR(100),
    IN p_empresa_id BIGINT,
    IN p_observacoes TEXT,
    IN p_ativo TINYINT
)
BEGIN
    INSERT INTO clientes (
        nome_cliente, email_cliente, telefone_cliente, cnpj_cpf, endereco, 
        cidade, estado, cep, pais, empresa_id, observacoes, ativo, 
        data_cadastro, data_atualizacao
    )
    VALUES (
        p_nome_cliente, p_email_cliente, p_telefone_cliente, p_cnpj_cpf, p_endereco,
        p_cidade, p_estado, p_cep, p_pais, p_empresa_id, p_observacoes, p_ativo,
        NOW(), NOW()
    );
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_configuracao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_configuracao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_configuracao_renovacao`(
    IN p_chave VARCHAR(255),
    IN p_valor TEXT,
    IN p_descricao TEXT,
    IN p_tipo VARCHAR(50)
)
BEGIN
    INSERT INTO configuracoesrenovacao (chave, valor, descricao, tipo)
    VALUES (p_chave, p_valor, p_descricao, p_tipo);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_empresa` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_empresa` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_empresa`(
    IN p_razao_social VARCHAR(255),
    IN p_nome_fantasia VARCHAR(255),
    IN p_cnpj VARCHAR(18),
    IN p_inscricao_estadual VARCHAR(50),
    IN p_inscricao_municipal VARCHAR(50),
    IN p_telefone_principal VARCHAR(50),
    IN p_email_principal VARCHAR(255),
    IN p_endereco_logradouro VARCHAR(255),
    IN p_endereco_numero VARCHAR(20),
    IN p_endereco_complemento VARCHAR(100),
    IN p_endereco_bairro VARCHAR(100),
    IN p_endereco_cidade VARCHAR(100),
    IN p_endereco_estado VARCHAR(2),
    IN p_endereco_cep VARCHAR(10),
    IN p_observacoes TEXT
)
BEGIN
    INSERT INTO empresas (
        razao_social, nome_fantasia, cnpj, inscricao_estadual, inscricao_municipal,
        telefone_principal, email_principal, endereco_logradouro, endereco_numero,
        endereco_complemento, endereco_bairro, endereco_cidade, endereco_estado,
        endereco_cep, observacoes, data_cadastro, data_atualizacao
    )
    VALUES (
        p_razao_social, p_nome_fantasia, p_cnpj, p_inscricao_estadual, p_inscricao_municipal,
        p_telefone_principal, p_email_principal, p_endereco_logradouro, p_endereco_numero,
        p_endereco_complemento, p_endereco_bairro, p_endereco_cidade, p_endereco_estado,
        p_endereco_cep, p_observacoes, NOW(), NOW()
    );
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_historico_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_historico_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_historico_renovacao`(
    IN p_licenca_id BIGINT,
    IN p_solicitacao_id BIGINT,
    IN p_regra_id BIGINT,
    IN p_tipo_renovacao_id BIGINT,
    IN p_data_anterior_termino DATETIME,
    IN p_data_nova_termino DATETIME,
    IN p_valor_cobrado DECIMAL(10,2),
    IN p_admin_id BIGINT,
    IN p_observacoes TEXT,
    IN p_metodo_renovacao VARCHAR(50)
)
BEGIN
    INSERT INTO historicorenovacoes (licenca_id, solicitacao_id, regra_id, tipo_renovacao_id,
                                    data_anterior_termino, data_nova_termino, valor_cobrado,
                                    admin_id, observacoes, metodo_renovacao)
    VALUES (p_licenca_id, p_solicitacao_id, p_regra_id, p_tipo_renovacao_id,
            p_data_anterior_termino, p_data_nova_termino, p_valor_cobrado,
            p_admin_id, p_observacoes, p_metodo_renovacao);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_licenca`(
    IN p_produto_id BIGINT,
    IN p_cliente_id BIGINT,
    IN p_codigo_licenca VARCHAR(255),
    IN p_tipo_licenca VARCHAR(100),
    IN p_data_inicio_validade DATE,
    IN p_data_termino_validade DATE,
    IN p_status_licenca VARCHAR(50),
    IN p_numero_usuarios INT,
    IN p_numero_ativacoes_permitidas INT,
    IN p_observacoes TEXT,
    IN p_api_permite_reutilizacao_slot TINYINT
)
BEGIN
    INSERT INTO licencas (
        produto_id, cliente_id, codigo_licenca, tipo_licenca, data_criacao,
        data_inicio_validade, data_termino_validade, status_licenca, numero_usuarios,
        numero_ativacoes_permitidas, numero_ativacoes_realizadas, observacoes,
        api_permite_reutilizacao_slot, data_atualizacao
    )
    VALUES (
        p_produto_id, p_cliente_id, p_codigo_licenca, p_tipo_licenca, NOW(),
        p_data_inicio_validade, p_data_termino_validade, p_status_licenca, p_numero_usuarios,
        p_numero_ativacoes_permitidas, 0, p_observacoes,
        p_api_permite_reutilizacao_slot, NOW()
    );
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_or_update_configuracao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_or_update_configuracao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_or_update_configuracao`(
    IN p_chave VARCHAR(255),
    IN p_valor TEXT
)
BEGIN
    INSERT INTO configuracoes (chave_config, valor_config) 
    VALUES (p_chave, p_valor)
    ON DUPLICATE KEY UPDATE valor_config = p_valor;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_produto` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_produto` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_produto`(
    IN p_nome VARCHAR(255),
    IN p_versao VARCHAR(50),
    IN p_descricao TEXT,
    IN p_ativo TINYINT,
    IN p_pacote VARCHAR(255)
)
BEGIN
    INSERT INTO produtos (nome, versao, descricao, ativo, pacote, data_cadastro, data_atualizacao)
    VALUES (p_nome, p_versao, p_descricao, p_ativo, p_pacote, NOW(), NOW());
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_regra_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_regra_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_regra_renovacao`(
    IN p_nome VARCHAR(255),
    IN p_descricao TEXT,
    IN p_produto_id BIGINT,
    IN p_tipo_licenca VARCHAR(100),
    IN p_dias_antecedencia INT,
    IN p_dias_renovacao INT,
    IN p_permitir_renovacao_automatica BOOLEAN,
    IN p_requer_aprovacao_admin BOOLEAN,
    IN p_max_renovacoes INT,
    IN p_valor_renovacao DECIMAL(10,2)
)
BEGIN
    INSERT INTO regrasrenovacao (nome, descricao, produto_id, tipo_licenca, dias_antecedencia, 
                                dias_renovacao, permitir_renovacao_automatica, requer_aprovacao_admin, 
                                max_renovacoes, valor_renovacao)
    VALUES (p_nome, p_descricao, p_produto_id, p_tipo_licenca, p_dias_antecedencia, 
            p_dias_renovacao, p_permitir_renovacao_automatica, p_requer_aprovacao_admin, 
            p_max_renovacoes, p_valor_renovacao);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_solicitacao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_solicitacao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_solicitacao_renovacao`(
    IN p_licenca_id BIGINT,
    IN p_cliente_id BIGINT,
    IN p_observacoes_cliente TEXT
)
BEGIN
    INSERT INTO solicitacoesrenovacao (licenca_id, cliente_id, data_solicitacao, status, observacoes_cliente)
    VALUES (p_licenca_id, p_cliente_id, NOW(), 'Pendente', p_observacoes_cliente);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_tipo_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_tipo_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_tipo_renovacao`(
    IN p_nome VARCHAR(255),
    IN p_descricao TEXT,
    IN p_dias_duracao INT,
    IN p_multiplicador_valor DECIMAL(5,2)
)
BEGIN
    INSERT INTO tiposrenovacao (nome, descricao, dias_duracao, multiplicador_valor)
    VALUES (p_nome, p_descricao, p_dias_duracao, p_multiplicador_valor);
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_create_usuario` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_create_usuario` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_create_usuario`(
    IN p_nome_usuario VARCHAR(100),
    IN p_email VARCHAR(255),
    IN p_nome_completo VARCHAR(255),
    IN p_senha_hash VARCHAR(255),
    IN p_tipo_usuario VARCHAR(50),
    IN p_cliente_id_associado BIGINT,
    IN p_ativo TINYINT
)
BEGIN
    INSERT INTO usuarios (nome_usuario, email, nome_completo, senha_hash, tipo_usuario, cliente_id_associado, ativo, data_criacao, data_atualizacao)
    VALUES (p_nome_usuario, p_email, p_nome_completo, p_senha_hash, p_tipo_usuario, p_cliente_id_associado, p_ativo, NOW(), NOW());
    
    SELECT LAST_INSERT_ID() as id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_ativacao`(IN p_id BIGINT)
BEGIN
    DELETE FROM ativacoes WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_cliente`(IN p_id BIGINT)
BEGIN
    DELETE FROM clientes WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_configuracao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_configuracao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_configuracao`(IN p_chave VARCHAR(255))
BEGIN
    DELETE FROM configuracoes WHERE chave_config = p_chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_configuracao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_configuracao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_configuracao_renovacao`(IN p_chave VARCHAR(255))
BEGIN
    DELETE FROM configuracoesrenovacao WHERE chave = p_chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_empresa` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_empresa` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_empresa`(IN p_id BIGINT)
BEGIN
    DELETE FROM empresas WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_licenca`(IN p_id BIGINT)
BEGIN
    DELETE FROM licencas WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_produto` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_produto` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_produto`(IN p_id BIGINT)
BEGIN
    DELETE FROM produtos WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_regra_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_regra_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_regra_renovacao`(IN p_id BIGINT)
BEGIN
    DELETE FROM regrasrenovacao WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_solicitacao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_solicitacao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_solicitacao_renovacao`(IN p_id BIGINT)
BEGIN
    DELETE FROM solicitacoesrenovacao WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_tipo_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_tipo_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_tipo_renovacao`(IN p_id BIGINT)
BEGIN
    DELETE FROM tiposrenovacao WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_delete_usuario` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_delete_usuario` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_delete_usuario`(IN p_id BIGINT)
BEGIN
    DELETE FROM usuarios WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_desativar_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_desativar_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_desativar_ativacao`(IN p_id BIGINT)
BEGIN
    UPDATE ativacoes 
    SET status_ativacao = 'inativa_api',
        ativa = 0
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_gerar_licencas_em_lote` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_gerar_licencas_em_lote` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_gerar_licencas_em_lote`(
    IN p_quantidade INT,
    IN p_produto_id BIGINT,
    IN p_cliente_id BIGINT,
    IN p_tipo_licenca VARCHAR(100),
    IN p_api_reuso TINYINT
)
BEGIN
    DECLARE i INT DEFAULT 0;
    DECLARE codigo_licenca VARCHAR(255);
    
    WHILE i < p_quantidade DO
        SET codigo_licenca = CONCAT('LIC-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-', 
                                   UPPER(SUBSTRING(UUID(), 1, 8)));
        
        INSERT INTO licencas (
            produto_id, cliente_id, codigo_licenca, tipo_licenca, data_criacao,
            status_licenca, numero_ativacoes_permitidas, numero_ativacoes_realizadas,
            api_permite_reutilizacao_slot, data_atualizacao
        )
        VALUES (
            p_produto_id, p_cliente_id, codigo_licenca, p_tipo_licenca, NOW(),
            'Pendente Ativação', 1, 0, p_api_reuso, NOW()
        );
        
        SET i = i + 1;
    END WHILE;
    
    SELECT p_quantidade as licencas_criadas;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_admin_audit_logs_by_data_range` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_admin_audit_logs_by_data_range` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_admin_audit_logs_by_data_range`(
    IN p_data_inicio DATETIME,
    IN p_data_fim DATETIME
)
BEGIN
    SELECT * FROM adminauditlogs 
    WHERE data_log BETWEEN p_data_inicio AND p_data_fim
    ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_admin_audit_logs_by_entidade` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_admin_audit_logs_by_entidade` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_admin_audit_logs_by_entidade`(
    IN p_entidade VARCHAR(100),
    IN p_id_entidade VARCHAR(255)
)
BEGIN
    SELECT * FROM adminauditlogs 
    WHERE entidade_afetada = p_entidade 
    AND (p_id_entidade IS NULL OR id_entidade_afetada = p_id_entidade)
    ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_admin_audit_logs_by_usuario` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_admin_audit_logs_by_usuario` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_admin_audit_logs_by_usuario`(IN p_usuario_id BIGINT)
BEGIN
    SELECT * FROM adminauditlogs WHERE usuario_id = p_usuario_id ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_admin_audit_logs` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_admin_audit_logs` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_admin_audit_logs`()
BEGIN
    SELECT al.*, u.nome_usuario
    FROM adminauditlogs al
    LEFT JOIN usuarios u ON al.usuario_id = u.id
    ORDER BY al.data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_api_logs` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_api_logs` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_api_logs`()
BEGIN
    SELECT * FROM apilogs ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_ativacoes` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_ativacoes` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_ativacoes`()
BEGIN
    SELECT a.*, l.codigo_licenca, p.nome AS produto_nome
    FROM ativacoes a
    INNER JOIN licencas l ON a.licenca_id = l.id
    INNER JOIN produtos p ON l.produto_id = p.id
    ORDER BY a.data_ativacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_clientes` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_clientes` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_clientes`()
BEGIN
    SELECT c.*, e.razao_social, e.nome_fantasia 
    FROM clientes c 
    LEFT JOIN empresas e ON c.empresa_id = e.id 
    ORDER BY c.nome_cliente;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_configuracoes` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_configuracoes` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_configuracoes`()
BEGIN
    SELECT * FROM configuracoes ORDER BY chave_config;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_configuracoes_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_configuracoes_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_configuracoes_renovacao`()
BEGIN
    SELECT * FROM configuracoesrenovacao ORDER BY chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_empresas` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_empresas` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_empresas`()
BEGIN
    SELECT * FROM empresas ORDER BY razao_social;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_historico_renovacoes` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_historico_renovacoes` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_historico_renovacoes`()
BEGIN
    SELECT hr.*, l.codigo_licenca, p.nome AS produto_nome, tr.nome AS tipo_renovacao_nome,
           u.nome_completo AS admin_nome
    FROM historicorenovacoes hr
    INNER JOIN licencas l ON hr.licenca_id = l.id
    INNER JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN tiposrenovacao tr ON hr.tipo_renovacao_id = tr.id
    LEFT JOIN usuarios u ON hr.admin_id = u.id
    ORDER BY hr.data_renovacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_licencas` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_licencas` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_licencas`()
BEGIN
    SELECT l.*, p.nome AS produto_nome, c.nome_cliente, c.email_cliente
    FROM licencas l
    LEFT JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN clientes c ON l.cliente_id = c.id
    ORDER BY l.data_criacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_produtos` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_produtos` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_produtos`()
BEGIN
    SELECT * FROM produtos ORDER BY nome;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_regras_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_regras_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_regras_renovacao`()
BEGIN
    SELECT rr.*, p.nome AS produto_nome
    FROM regrasrenovacao rr
    LEFT JOIN produtos p ON rr.produto_id = p.id
    ORDER BY rr.nome;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_solicitacoes_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_solicitacoes_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_solicitacoes_renovacao`()
BEGIN
    SELECT sr.*, sr.status AS status, sr.data_resposta as data_analise, l.codigo_licenca, c.nome_cliente, u.nome_usuario AS admin_nome
    FROM solicitacoesrenovacao sr
    LEFT JOIN licencas l ON sr.licenca_id = l.id
    LEFT JOIN clientes c ON sr.cliente_id = c.id
    LEFT JOIN usuarios u ON sr.admin_id_analise = u.id
    ORDER BY sr.data_solicitacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_tipos_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_tipos_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_tipos_renovacao`()
BEGIN
    SELECT * FROM tiposrenovacao ORDER BY nome;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_all_usuarios` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_all_usuarios` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_all_usuarios`()
BEGIN
    SELECT * FROM usuarios ORDER BY nome_usuario;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_api_logs_by_data_range` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_api_logs_by_data_range` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_api_logs_by_data_range`(
    IN p_data_inicio DATETIME,
    IN p_data_fim DATETIME
)
BEGIN
    SELECT * FROM apilogs 
    WHERE data_log BETWEEN p_data_inicio AND p_data_fim
    ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_api_logs_by_endpoint` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_api_logs_by_endpoint` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_api_logs_by_endpoint`(IN p_endpoint VARCHAR(255))
BEGIN
    SELECT * FROM apilogs WHERE endpoint = p_endpoint ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_api_logs_by_status` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_api_logs_by_status` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_api_logs_by_status`(IN p_status_http INT)
BEGIN
    SELECT * FROM apilogs WHERE status_resposta_http = p_status_http ORDER BY data_log DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_ativacao_by_hardware_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_ativacao_by_hardware_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_ativacao_by_hardware_id`(IN p_hardware_id VARCHAR(255))
BEGIN
    SELECT a.*, l.codigo_licenca, p.nome AS produto_nome
    FROM ativacoes a
    INNER JOIN licencas l ON a.licenca_id = l.id
    INNER JOIN produtos p ON l.produto_id = p.id
    WHERE a.hardware_id = p_hardware_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_ativacao_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_ativacao_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_ativacao_by_id`(IN p_id BIGINT)
BEGIN
    SELECT a.*, l.codigo_licenca, p.nome AS produto_nome
    FROM ativacoes a
    INNER JOIN licencas l ON a.licenca_id = l.id
    INNER JOIN produtos p ON l.produto_id = p.id
    WHERE a.id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_ativacoes_by_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_ativacoes_by_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_ativacoes_by_licenca`(IN p_licenca_id BIGINT)
BEGIN
    SELECT a.*, l.codigo_licenca
    FROM ativacoes a
    INNER JOIN licencas l ON a.licenca_id = l.id
    WHERE a.licenca_id = p_licenca_id
    ORDER BY a.data_ativacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_clientes_by_empresa` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_clientes_by_empresa` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_clientes_by_empresa`(IN p_empresa_id BIGINT)
BEGIN
    SELECT * FROM clientes WHERE empresa_id = p_empresa_id ORDER BY nome_cliente;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_cliente_by_email` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_cliente_by_email` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_cliente_by_email`(IN p_email VARCHAR(255))
BEGIN
    SELECT c.*, e.razao_social, e.nome_fantasia 
    FROM clientes c 
    LEFT JOIN empresas e ON c.empresa_id = e.id 
    WHERE c.email_cliente = p_email;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_cliente_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_cliente_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_cliente_by_id`(IN p_id BIGINT)
BEGIN
    SELECT c.*, e.razao_social, e.nome_fantasia 
    FROM clientes c 
    LEFT JOIN empresas e ON c.empresa_id = e.id 
    WHERE c.id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_configuracao_by_chave` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_configuracao_by_chave` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_configuracao_by_chave`(IN p_chave VARCHAR(255))
BEGIN
    SELECT * FROM configuracoes WHERE chave_config = p_chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_configuracao_renovacao_by_chave` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_configuracao_renovacao_by_chave` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_configuracao_renovacao_by_chave`(IN p_chave VARCHAR(255))
BEGIN
    SELECT * FROM configuracoesrenovacao WHERE chave = p_chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_empresa_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_empresa_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_empresa_by_id`(IN p_id BIGINT)
BEGIN
    SELECT * FROM empresas WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_historico_renovacao_by_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_historico_renovacao_by_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_historico_renovacao_by_licenca`(IN p_licenca_id BIGINT)
BEGIN
    SELECT hr.*, l.codigo_licenca, p.nome AS produto_nome, tr.nome AS tipo_renovacao_nome,
           u.nome_completo AS admin_nome
    FROM historicorenovacoes hr
    INNER JOIN licencas l ON hr.licenca_id = l.id
    INNER JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN tiposrenovacao tr ON hr.tipo_renovacao_id = tr.id
    LEFT JOIN usuarios u ON hr.admin_id = u.id
    WHERE hr.licenca_id = p_licenca_id
    ORDER BY hr.data_renovacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_licencas_by_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_licencas_by_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_licencas_by_cliente`(IN p_cliente_id BIGINT)
BEGIN
    SELECT l.*, p.nome AS produto_nome
    FROM licencas l
    INNER JOIN produtos p ON l.produto_id = p.id
    WHERE l.cliente_id = p_cliente_id
    ORDER BY l.data_criacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_licencas_by_produto` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_licencas_by_produto` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_licencas_by_produto`(IN p_produto_id BIGINT)
BEGIN
    SELECT l.*, c.nome_cliente, c.email_cliente
    FROM licencas l
    INNER JOIN clientes c ON l.cliente_id = c.id
    WHERE l.produto_id = p_produto_id
    ORDER BY l.data_criacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_licencas_by_status` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_licencas_by_status` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_licencas_by_status`(IN p_status VARCHAR(50))
BEGIN
    SELECT l.*, p.nome AS produto_nome, c.nome_cliente, c.email_cliente
    FROM licencas l
    LEFT JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN clientes c ON l.cliente_id = c.id
    WHERE l.status_licenca = p_status
    ORDER BY l.data_criacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_licencas_para_renovacao_automatica` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_licencas_para_renovacao_automatica` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_licencas_para_renovacao_automatica`()
BEGIN
    SELECT l.*, p.nome AS produto_nome, c.nome_cliente, rr.*
    FROM licencas l
    INNER JOIN produtos p ON l.produto_id = p.id
    INNER JOIN clientes c ON l.cliente_id = c.id
    INNER JOIN regrasrenovacao rr ON (rr.produto_id = l.produto_id OR rr.produto_id IS NULL)
    WHERE l.status_licenca = 'Ativa'
    AND l.data_termino_validade IS NOT NULL
    AND l.data_termino_validade <= DATE_ADD(NOW(), INTERVAL rr.dias_antecedencia DAY)
    AND l.data_termino_validade > NOW()
    AND rr.ativo = TRUE
    AND rr.permitir_renovacao_automatica = TRUE
    AND (rr.tipo_licenca IS NULL OR rr.tipo_licenca = l.tipo_licenca);
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_licenca_by_codigo` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_licenca_by_codigo` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_licenca_by_codigo`(IN p_codigo_licenca VARCHAR(255))
BEGIN
    SELECT l.*, p.nome AS produto_nome, c.nome_cliente, c.email_cliente
    FROM licencas l
    LEFT JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN clientes c ON l.cliente_id = c.id
    WHERE l.codigo_licenca = p_codigo_licenca;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_license_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_license_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_license_by_id`(IN p_license_id BIGINT)
BEGIN
    SELECT l.*, p.nome AS produto_nome, c.nome_cliente, c.email_cliente
    FROM licencas l
    LEFT JOIN produtos p ON l.produto_id = p.id
    LEFT JOIN clientes c ON l.cliente_id = c.id
    WHERE l.id = p_license_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_produtos_ativos` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_produtos_ativos` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_produtos_ativos`()
BEGIN
    SELECT * FROM produtos WHERE ativo = 1 ORDER BY nome;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_produto_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_produto_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_produto_by_id`(IN p_id BIGINT)
BEGIN
    SELECT * FROM produtos WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_regras_renovacao_by_produto` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_regras_renovacao_by_produto` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_regras_renovacao_by_produto`(IN p_produto_id BIGINT)
BEGIN
    SELECT rr.*, p.nome AS produto_nome
    FROM regrasrenovacao rr
    LEFT JOIN produtos p ON rr.produto_id = p.id
    WHERE rr.produto_id = p_produto_id AND rr.ativo = TRUE
    ORDER BY rr.nome;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_regra_renovacao_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_regra_renovacao_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_regra_renovacao_by_id`(IN p_id BIGINT)
BEGIN
    SELECT rr.*, p.nome AS produto_nome
    FROM regrasrenovacao rr
    LEFT JOIN produtos p ON rr.produto_id = p.id
    WHERE rr.id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_solicitacao_renovacao_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_solicitacao_renovacao_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_solicitacao_renovacao_by_id`(IN p_id BIGINT)
BEGIN
    SELECT sr.*, sr.status AS status, sr.data_resposta as data_analise, l.codigo_licenca, c.nome_cliente, u.nome_usuario AS admin_nome
    FROM solicitacoesrenovacao sr
    INNER JOIN licencas l ON sr.licenca_id = l.id
    INNER JOIN clientes c ON sr.cliente_id = c.id
    LEFT JOIN usuarios u ON sr.admin_id_analise = u.id
    WHERE sr.id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_solicitacoes_renovacao_by_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_solicitacoes_renovacao_by_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_solicitacoes_renovacao_by_cliente`(IN p_cliente_id BIGINT)
BEGIN
    SELECT sr.*, sr.status AS status, sr.data_resposta as data_analise, l.codigo_licenca
    FROM solicitacoesrenovacao sr
    INNER JOIN licencas l ON sr.licenca_id = l.id
    WHERE sr.cliente_id = p_cliente_id
    ORDER BY sr.data_solicitacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_solicitacoes_renovacao_by_status` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_solicitacoes_renovacao_by_status` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_solicitacoes_renovacao_by_status`(IN p_status VARCHAR(50))
BEGIN
    SELECT sr.*, sr.status AS status, sr.data_resposta as data_analise, l.codigo_licenca, c.nome_cliente
    FROM solicitacoesrenovacao sr
    INNER JOIN licencas l ON sr.licenca_id = l.id
    INNER JOIN clientes c ON sr.cliente_id = c.id
    WHERE sr.status = p_status
    ORDER BY sr.data_solicitacao DESC;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_tipo_renovacao_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_tipo_renovacao_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_tipo_renovacao_by_id`(IN p_id BIGINT)
BEGIN
    SELECT * FROM tiposrenovacao WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_usuarios_by_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_usuarios_by_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_usuarios_by_cliente`(IN p_cliente_id BIGINT)
BEGIN
    SELECT * FROM usuarios WHERE cliente_id_associado = p_cliente_id ORDER BY nome_usuario;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_usuarios_by_tipo` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_usuarios_by_tipo` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_usuarios_by_tipo`(IN p_tipo_usuario VARCHAR(50))
BEGIN
    SELECT * FROM usuarios WHERE tipo_usuario = p_tipo_usuario ORDER BY nome_usuario;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_usuario_by_email` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_usuario_by_email` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_usuario_by_email`(IN p_email VARCHAR(255))
BEGIN
    SELECT * FROM usuarios WHERE email = p_email;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_usuario_by_id` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_usuario_by_id` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_usuario_by_id`(IN p_id BIGINT)
BEGIN
    SELECT * FROM usuarios WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_get_usuario_by_nome_usuario` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_get_usuario_by_nome_usuario` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_get_usuario_by_nome_usuario`(IN p_nome_usuario VARCHAR(100))
BEGIN
    SELECT * FROM usuarios WHERE nome_usuario = p_nome_usuario;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_renovar_licenca_automatica` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_renovar_licenca_automatica` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_renovar_licenca_automatica`(
    IN p_licenca_id BIGINT,
    IN p_nova_data_termino DATETIME,
    IN p_regra_id BIGINT,
    IN p_tipo_renovacao_id BIGINT,
    IN p_valor_cobrado DECIMAL(10,2)
)
BEGIN
    DECLARE v_data_anterior_termino DATETIME;
    
    -- Obter data anterior de término
    SELECT data_termino_validade INTO v_data_anterior_termino
    FROM licencas WHERE id = p_licenca_id;
    
    -- Atualizar licença
    UPDATE licencas 
    SET data_termino_validade = p_nova_data_termino,
        data_atualizacao = NOW()
    WHERE id = p_licenca_id;
    
    -- Registrar no histórico
    INSERT INTO historicorenovacoes (licenca_id, regra_id, tipo_renovacao_id,
                                    data_anterior_termino, data_nova_termino, valor_cobrado,
                                    metodo_renovacao)
    VALUES (p_licenca_id, p_regra_id, p_tipo_renovacao_id,
            v_data_anterior_termino, p_nova_data_termino, p_valor_cobrado,
            'Automatica');
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_ativacao`(
    IN p_id BIGINT,
    IN p_licenca_id BIGINT,
    IN p_hardware_id VARCHAR(255),
    IN p_ip_ativacao VARCHAR(45),
    IN p_status_ativacao VARCHAR(50),
    IN p_ativa TINYINT
)
BEGIN
    UPDATE ativacoes 
    SET licenca_id = p_licenca_id,
        hardware_id = p_hardware_id,
        ip_ativacao = p_ip_ativacao,
        status_ativacao = p_status_ativacao,
        ativa = p_ativa
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_cliente` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_cliente` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_cliente`(
    IN p_id BIGINT,
    IN p_nome_cliente VARCHAR(255),
    IN p_email_cliente VARCHAR(255),
    IN p_telefone_cliente VARCHAR(50),
    IN p_cnpj_cpf VARCHAR(20),
    IN p_endereco VARCHAR(255),
    IN p_cidade VARCHAR(100),
    IN p_estado VARCHAR(50),
    IN p_cep VARCHAR(20),
    IN p_pais VARCHAR(100),
    IN p_empresa_id BIGINT,
    IN p_observacoes TEXT,
    IN p_ativo TINYINT
)
BEGIN
    UPDATE clientes 
    SET nome_cliente = p_nome_cliente,
        email_cliente = p_email_cliente,
        telefone_cliente = p_telefone_cliente,
        cnpj_cpf = p_cnpj_cpf,
        endereco = p_endereco,
        cidade = p_cidade,
        estado = p_estado,
        cep = p_cep,
        pais = p_pais,
        empresa_id = p_empresa_id,
        observacoes = p_observacoes,
        ativo = p_ativo,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_configuracao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_configuracao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_configuracao_renovacao`(
    IN p_chave VARCHAR(255),
    IN p_valor TEXT,
    IN p_descricao TEXT,
    IN p_tipo VARCHAR(50),
    IN p_ativo BOOLEAN
)
BEGIN
    UPDATE configuracoesrenovacao 
    SET valor = p_valor,
        descricao = p_descricao,
        tipo = p_tipo,
        ativo = p_ativo,
        data_atualizacao = NOW()
    WHERE chave = p_chave;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_empresa` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_empresa` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_empresa`(
    IN p_id BIGINT,
    IN p_razao_social VARCHAR(255),
    IN p_nome_fantasia VARCHAR(255),
    IN p_cnpj VARCHAR(18),
    IN p_inscricao_estadual VARCHAR(50),
    IN p_inscricao_municipal VARCHAR(50),
    IN p_telefone_principal VARCHAR(50),
    IN p_email_principal VARCHAR(255),
    IN p_endereco_logradouro VARCHAR(255),
    IN p_endereco_numero VARCHAR(20),
    IN p_endereco_complemento VARCHAR(100),
    IN p_endereco_bairro VARCHAR(100),
    IN p_endereco_cidade VARCHAR(100),
    IN p_endereco_estado VARCHAR(2),
    IN p_endereco_cep VARCHAR(10),
    IN p_observacoes TEXT
)
BEGIN
    UPDATE empresas 
    SET razao_social = p_razao_social,
        nome_fantasia = p_nome_fantasia,
        cnpj = p_cnpj,
        inscricao_estadual = p_inscricao_estadual,
        inscricao_municipal = p_inscricao_municipal,
        telefone_principal = p_telefone_principal,
        email_principal = p_email_principal,
        endereco_logradouro = p_endereco_logradouro,
        endereco_numero = p_endereco_numero,
        endereco_complemento = p_endereco_complemento,
        endereco_bairro = p_endereco_bairro,
        endereco_cidade = p_endereco_cidade,
        endereco_estado = p_endereco_estado,
        endereco_cep = p_endereco_cep,
        observacoes = p_observacoes,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_heartbeat_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_heartbeat_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_heartbeat_ativacao`(IN p_id BIGINT)
BEGIN
    UPDATE ativacoes 
    SET ultimo_heartbeat = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_heartbeat_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_heartbeat_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_heartbeat_licenca`(IN p_id BIGINT)
BEGIN
    UPDATE licencas 
    SET ultimo_heartbeat = NOW(),
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_licenca`(
    IN p_id BIGINT,
    IN p_produto_id BIGINT,
    IN p_cliente_id BIGINT,
    IN p_codigo_licenca VARCHAR(255),
    IN p_tipo_licenca VARCHAR(100),
    IN p_data_inicio_validade DATE,
    IN p_data_termino_validade DATE,
    IN p_status_licenca VARCHAR(50),
    IN p_numero_usuarios INT,
    IN p_numero_ativacoes_permitidas INT,
    IN p_observacoes TEXT,
    IN p_api_permite_reutilizacao_slot TINYINT
)
BEGIN
    UPDATE licencas 
    SET produto_id = p_produto_id,
        cliente_id = p_cliente_id,
        codigo_licenca = p_codigo_licenca,
        tipo_licenca = p_tipo_licenca,
        data_inicio_validade = p_data_inicio_validade,
        data_termino_validade = p_data_termino_validade,
        status_licenca = p_status_licenca,
        numero_usuarios = p_numero_usuarios,
        numero_ativacoes_permitidas = p_numero_ativacoes_permitidas,
        observacoes = p_observacoes,
        api_permite_reutilizacao_slot = p_api_permite_reutilizacao_slot,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_produto` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_produto` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_produto`(
    IN p_id BIGINT,
    IN p_nome VARCHAR(255),
    IN p_versao VARCHAR(50),
    IN p_descricao TEXT,
    IN p_ativo TINYINT,
    IN p_pacote VARCHAR(255)
)
BEGIN
    UPDATE produtos 
    SET nome = p_nome,
        versao = p_versao,
        descricao = p_descricao,
        ativo = p_ativo,
        pacote = p_pacote,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_regra_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_regra_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_regra_renovacao`(
    IN p_id BIGINT,
    IN p_nome VARCHAR(255),
    IN p_descricao TEXT,
    IN p_produto_id BIGINT,
    IN p_tipo_licenca VARCHAR(100),
    IN p_dias_antecedencia INT,
    IN p_dias_renovacao INT,
    IN p_permitir_renovacao_automatica BOOLEAN,
    IN p_requer_aprovacao_admin BOOLEAN,
    IN p_max_renovacoes INT,
    IN p_valor_renovacao DECIMAL(10,2),
    IN p_ativo BOOLEAN
)
BEGIN
    UPDATE regrasrenovacao 
    SET nome = p_nome,
        descricao = p_descricao,
        produto_id = p_produto_id,
        tipo_licenca = p_tipo_licenca,
        dias_antecedencia = p_dias_antecedencia,
        dias_renovacao = p_dias_renovacao,
        permitir_renovacao_automatica = p_permitir_renovacao_automatica,
        requer_aprovacao_admin = p_requer_aprovacao_admin,
        max_renovacoes = p_max_renovacoes,
        valor_renovacao = p_valor_renovacao,
        ativo = p_ativo,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_solicitacao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_solicitacao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_solicitacao_renovacao`(
    IN p_id BIGINT,
    IN p_licenca_id BIGINT,
    IN p_cliente_id BIGINT,
    IN p_status VARCHAR(50),
    IN p_observacoes_cliente TEXT,
    IN p_observacoes_admin TEXT,
    IN p_admin_id_analise BIGINT
)
BEGIN
    UPDATE solicitacoesrenovacao 
    SET licenca_id = p_licenca_id,
        cliente_id = p_cliente_id,
        status = p_status,
        observacoes_cliente = p_observacoes_cliente,
        observacoes_admin = p_observacoes_admin,
        admin_id_analise = p_admin_id_analise
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_status_ativacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_status_ativacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_status_ativacao`(
    IN p_id BIGINT,
    IN p_novo_status VARCHAR(50)
)
BEGIN
    UPDATE ativacoes 
    SET status_ativacao = p_novo_status
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_status_licenca` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_status_licenca` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_status_licenca`(
    IN p_id BIGINT,
    IN p_novo_status VARCHAR(50)
)
BEGIN
    UPDATE licencas 
    SET status_licenca = p_novo_status,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_status_solicitacao_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_status_solicitacao_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_status_solicitacao_renovacao`(
    IN p_id BIGINT,
    IN p_novo_status VARCHAR(50),
    IN p_observacoes_admin TEXT,
    IN p_admin_id BIGINT
)
BEGIN
    UPDATE solicitacoesrenovacao 
    SET status = p_novo_status,
        observacoes_admin = p_observacoes_admin,
        admin_id_analise = p_admin_id,
        data_resposta = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_tipo_renovacao` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_tipo_renovacao` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_tipo_renovacao`(
    IN p_id BIGINT,
    IN p_nome VARCHAR(255),
    IN p_descricao TEXT,
    IN p_dias_duracao INT,
    IN p_multiplicador_valor DECIMAL(5,2),
    IN p_ativo BOOLEAN
)
BEGIN
    UPDATE tiposrenovacao 
    SET nome = p_nome,
        descricao = p_descricao,
        dias_duracao = p_dias_duracao,
        multiplicador_valor = p_multiplicador_valor,
        ativo = p_ativo
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_usuario` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_usuario` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_usuario`(
    IN p_id BIGINT,
    IN p_nome_usuario VARCHAR(100),
    IN p_email VARCHAR(255),
    IN p_nome_completo VARCHAR(255),
    IN p_tipo_usuario VARCHAR(50),
    IN p_cliente_id_associado BIGINT,
    IN p_ativo TINYINT
)
BEGIN
    UPDATE usuarios 
    SET nome_usuario = p_nome_usuario,
        email = p_email,
        nome_completo = p_nome_completo,
        tipo_usuario = p_tipo_usuario,
        cliente_id_associado = p_cliente_id_associado,
        ativo = p_ativo,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_usuario_senha` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_usuario_senha` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_usuario_senha`(
    IN p_id BIGINT,
    IN p_senha_hash VARCHAR(255)
)
BEGIN
    UPDATE usuarios 
    SET senha_hash = p_senha_hash,
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/* Procedure structure for procedure `sp_update_usuario_ultimo_login` */

/*!50003 DROP PROCEDURE IF EXISTS  `sp_update_usuario_ultimo_login` */;

DELIMITER $$

/*!50003 CREATE PROCEDURE `sp_update_usuario_ultimo_login`(IN p_id BIGINT)
BEGIN
    UPDATE usuarios 
    SET data_ultimo_login = NOW(),
        data_atualizacao = NOW()
    WHERE id = p_id;
END */$$
DELIMITER ;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
