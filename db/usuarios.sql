/*
SQLyog Community v13.2.1 (64 bit)
MySQL - 8.0.36 
*********************************************************************
*/
/*!40101 SET NAMES utf8 */;

create table `usuarios` (
	`id` int (10),
	`nome_usuario` varchar (150),
	`senha_hash` varchar (765),
	`email` varchar (765),
	`nome_completo` varchar (300),
	`tipo_usuario` char (21),
	`ativo` tinyint (1),
	`data_cadastro` timestamp ,
	`data_ultimo_login` datetime ,
	`token_redefinicao_senha` varchar (765),
	`data_expiracao_token` datetime 
); 
insert into `usuarios` (`id`, `nome_usuario`, `senha_hash`, `email`, `nome_completo`, `tipo_usuario`, `ativo`, `data_cadastro`, `data_ultimo_login`, `token_redefinicao_senha`, `data_expiracao_token`) values('1','admin','$2y$10$rNYm7GnFQz.R9W26nfxmees4kn5iFUT0RSpGH4dyk0LKQTJYKEidq','admin@x2x.com','Administrador X2X','admin','1','2025-05-10 00:29:04','2025-05-10 17:11:23',NULL,NULL);
