/*
SQLyog Community v13.2.1 (64 bit)
MySQL - 8.0.36 
*********************************************************************
*/
/*!40101 SET NAMES utf8 */;

create table `configuracoes` (
	`id` int (10),
	`chave_config` varchar (300),
	`valor_config` text ,
	`data_atualizacao` timestamp 
); 
insert into `configuracoes` (`id`, `chave_config`, `valor_config`, `data_atualizacao`) values('1','nome_aplicacao','X2X - System - License Manager','2025-05-10 20:59:41');
insert into `configuracoes` (`id`, `chave_config`, `valor_config`, `data_atualizacao`) values('2','email_suporte','suporte@x2xsystem.com.br','2025-05-10 20:59:41');
insert into `configuracoes` (`id`, `chave_config`, `valor_config`, `data_atualizacao`) values('3','api_url_base','http://localhost/x2x_licensemanager/api/','2025-05-10 01:01:01');
insert into `configuracoes` (`id`, `chave_config`, `valor_config`, `data_atualizacao`) values('4','dias_notificacao_expiracao','30','2025-05-10 01:01:01');
insert into `configuracoes` (`id`, `chave_config`, `valor_config`, `data_atualizacao`) values('5','permitir_registro_clientes','0','2025-05-10 01:01:01');
