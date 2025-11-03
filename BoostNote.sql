-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 03/11/2025 às 20:22
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `test`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `equipamentos`
--

CREATE TABLE `equipamentos` (
  `id` int(10) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `escola_id` int(11) DEFAULT NULL,
  `status` int(2) NOT NULL,
  `obs` varchar(100) NOT NULL,
  `professor` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `equipamentos`
--

INSERT INTO `equipamentos` (`id`, `nome`, `tipo`, `escola_id`, `status`, `obs`, `professor`) VALUES
(29, 'pc 01', 'Chromebook', 1, 0, '', NULL),
(30, 'pc 02', 'Positivo', 1, 0, '', NULL),
(31, 'pc 03', 'Chromebook', 1, 0, '', NULL),
(32, 'pc 05', 'Chromebook', 1, 0, '', NULL),
(33, 'pc 07', 'Chromebook', 1, 0, '', NULL),
(34, 'pc 09', 'Chromebook', 1, 0, '', NULL),
(35, 'pc 04', 'Positivo', 1, 0, '', NULL),
(36, 'pc 06', 'Positivo', 1, 0, '', NULL),
(37, 'pc 08', 'Positivo', 1, 0, '', NULL),
(38, 'pc 10', 'Positivo', 1, 0, '', NULL),
(39, 'pc 01', 'Chromebook', 2, 0, '', NULL),
(40, 'pc 02', 'Positivo', 2, 0, '', NULL),
(41, 'pc 03', 'Chromebook', 2, 0, '', NULL),
(46, 'pc 05', 'Chromebook', 2, 0, '', NULL),
(47, 'pc 07', 'Chromebook', 2, 0, '', NULL),
(48, 'pc 09', 'Chromebook', 2, 0, '', NULL),
(49, 'pc 04', 'Positivo', 2, 0, '', NULL),
(50, 'pc 06', 'Positivo', 2, 0, '', NULL),
(51, 'pc 08', 'Positivo', 2, 0, '', NULL),
(52, 'pc 10', 'Positivo', 2, 0, '', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `escolas`
--

CREATE TABLE `escolas` (
  `id` int(11) NOT NULL,
  `nome` varchar(255) NOT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `status` enum('ativa','inativa','suspensa') NOT NULL DEFAULT 'ativa',
  `cidade` varchar(100) DEFAULT NULL,
  `data_cadastro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `escolas`
--

INSERT INTO `escolas` (`id`, `nome`, `cnpj`, `status`, `cidade`, `data_cadastro`) VALUES
(1, 'E.E Padre Bartolomeu de Gusmão', NULL, 'ativa', 'Santos', '2025-10-06 13:23:29'),
(2, 'E.E Neves Prado', NULL, 'ativa', 'Santos', '2025-10-06 13:23:29'),
(5, 'mario de andrade', '', 'ativa', NULL, '2025-11-03 15:26:35'),
(7, 'ETEC DE CUBATÃO', '', 'inativa', 'Cubatão', '2025-11-03 16:16:49');

-- --------------------------------------------------------

--
-- Estrutura para tabela `feedbacks`
--

CREATE TABLE `feedbacks` (
  `id` int(11) NOT NULL,
  `escola_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `titulo` varchar(50) NOT NULL,
  `descricao` varchar(500) NOT NULL,
  `status` int(1) NOT NULL DEFAULT 1 COMMENT '1: Novo, 2: Em Análise, 3: Resolvido, 4: Rejeitado',
  `data_envio` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `feedbacks`
--

INSERT INTO `feedbacks` (`id`, `escola_id`, `usuario_id`, `titulo`, `descricao`, `status`, `data_envio`) VALUES
(1, 1, 12, 'EU AMEI O SITE!??', 'O site é bem fácil de utilizar!', 3, '2025-11-03 15:50:24');

-- --------------------------------------------------------

--
-- Estrutura para tabela `historico_emprestimos`
--

CREATE TABLE `historico_emprestimos` (
  `id` int(11) NOT NULL,
  `equipamento_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `escola_id` int(11) DEFAULT NULL,
  `data_retirada` datetime NOT NULL,
  `data_devolucao` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `historico_emprestimos`
--

INSERT INTO `historico_emprestimos` (`id`, `equipamento_id`, `usuario_id`, `escola_id`, `data_retirada`, `data_devolucao`) VALUES
(62, 29, 18, 1, '2025-10-06 16:23:58', '2025-10-06 16:24:30'),
(63, 30, 18, 1, '2025-10-06 16:24:01', '2025-10-06 16:24:32'),
(64, 29, 18, 1, '2025-10-07 12:14:21', '2025-10-13 14:49:31'),
(65, 35, 18, 1, '2025-10-07 12:14:24', '2025-10-13 14:49:31'),
(66, 40, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(67, 41, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(68, 49, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(69, 46, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(70, 50, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(71, 47, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(72, 48, 21, 2, '2025-10-07 12:42:15', '2025-10-07 12:57:25'),
(73, 30, 15, 1, '2025-10-13 14:48:12', '2025-10-13 14:49:31'),
(74, 31, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(75, 32, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(76, 36, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(77, 33, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(78, 37, 15, 1, '2025-10-13 14:48:15', NULL),
(79, 34, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(80, 38, 15, 1, '2025-10-13 14:48:15', '2025-10-13 14:49:31'),
(81, 29, 12, 1, '2025-10-13 15:14:36', '2025-10-13 15:14:48'),
(82, 30, 12, 1, '2025-10-13 15:14:36', '2025-10-13 15:14:50'),
(83, 31, 12, 1, '2025-10-13 15:14:36', '2025-10-13 15:14:52'),
(84, 29, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(85, 35, 15, 1, '2025-10-17 12:23:15', NULL),
(86, 32, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(87, 33, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(88, 37, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(89, 34, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(90, 38, 15, 1, '2025-10-17 12:23:15', '2025-10-17 12:24:42'),
(91, 29, 15, 1, '2025-10-17 12:26:15', '2025-10-17 13:04:09'),
(92, 29, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(93, 30, 15, 1, '2025-10-24 08:52:37', NULL),
(94, 31, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(95, 35, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(96, 32, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(97, 36, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(98, 33, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(99, 37, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(100, 34, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38'),
(101, 38, 15, 1, '2025-10-24 08:52:37', '2025-10-24 08:53:38');

-- --------------------------------------------------------

--
-- Estrutura para tabela `problemas`
--

CREATE TABLE `problemas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `escola_id` int(11) DEFAULT NULL,
  `equipamento_id` int(11) DEFAULT NULL,
  `assunto` varchar(255) NOT NULL,
  `descricao` text NOT NULL,
  `status` enum('Pendente','Em Análise','Resolvido') NOT NULL DEFAULT 'Pendente',
  `data_criacao` datetime NOT NULL DEFAULT current_timestamp(),
  `data_resolucao` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `reset_solicitacoes`
--

CREATE TABLE `reset_solicitacoes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nome_contato` varchar(255) NOT NULL,
  `email_contato` varchar(255) NOT NULL,
  `data_solicitacao` datetime DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'Pendente'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `reset_solicitacoes`
--

INSERT INTO `reset_solicitacoes` (`id`, `user_id`, `nome_contato`, `email_contato`, `data_solicitacao`, `status`) VALUES
(1, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-14 15:33:58', 'Resolvido'),
(2, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-14 16:17:30', 'Resolvido'),
(3, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-14 16:19:27', 'Resolvido'),
(4, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-14 16:19:30', 'Resolvido'),
(5, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-14 16:26:26', 'Resolvido'),
(6, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-17 12:19:19', 'Resolvido'),
(7, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-17 13:25:03', 'Resolvido'),
(8, 15, 'Carlos Candido', 'ze@gmail.com', '2025-10-17 13:31:15', 'Resolvido');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(50) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nivel` int(11) NOT NULL,
  `escola_id` int(11) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `forcar_troca_senha` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `nivel`, `escola_id`, `avatar`, `forcar_troca_senha`) VALUES
(12, 'Luann Irineu de Oliveira ', 'ln@gmail.com', '$2y$10$FfDEGGoI65ILmbxT79bvAuknOLwAK9/YN8Zl0JsbyyCdqHfBeK3Oi', 3, 1, NULL, 0),
(15, 'Carlos Candido', 'ze@gmail.com', '$2y$10$cOuXq2xH6ilHKPyxh/Er7.BfFaGmBcRRjoOpCmG/Fvq0WaDwOfKYa', 1, 1, '68e3e26661424.jpg', 0),
(16, 'Yuri Ricardinho', 'yuriricardo@gmail.com', '$2y$10$Yqy0aP7ddFAppc84IUjOueNyudAr8hTjPmNm2x/u7FD5vzkJ41ldC', 0, 1, '68dc2de0e2b9f.jpg', 0),
(18, 'Renan Kell', 'renan.renan.kell@gmail.com', '$2y$10$YQ/LuawsJHSy46UP8YcPIuFnOd88Qg.yZUGiErtbw6PoWFAHS1Nee', 0, 1, '68e010d3b9bc0.png', 0),
(20, 'lil drop', 'lil@gmail.com', '$2y$10$vkoLmhGvtjczQnwKtQDgxumDUuERWolg7NSLzXtRahKn6rjyNppnO', 1, 2, NULL, 0),
(21, 'rodrigo', 'rodrigo@gmail.com', '$2y$10$xkgsJkJ5.alFe0vb7OX8WeYHpVk1kxZMkYAvom0mmptC3/61diGKG', 0, 2, NULL, 0),
(23, 'bbzao', 'bbzao@gmail.com', '$2y$10$USX7wiAGtDzoy212uT.JAe3jKwpucnsM46ur3xFHBoUsj6JmAw/kO', 1, 5, NULL, 0),
(24, 'kleber binhuo', 'binhuo@gmail.com', '$2y$10$PeIE7GcwSmo5uLzyg7hJ8ONvNopZEN7G05CKGiOm1Nu6BK8yaqyuC', 1, 7, NULL, 0);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `equipamentos`
--
ALTER TABLE `equipamentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `escola_id` (`escola_id`);

--
-- Índices de tabela `escolas`
--
ALTER TABLE `escolas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nome` (`nome`);

--
-- Índices de tabela `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_escola_id` (`escola_id`),
  ADD KEY `idx_usuario_id` (`usuario_id`);

--
-- Índices de tabela `historico_emprestimos`
--
ALTER TABLE `historico_emprestimos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `historico_emprestimos_ibfk_1` (`equipamento_id`),
  ADD KEY `escola_id` (`escola_id`);

--
-- Índices de tabela `problemas`
--
ALTER TABLE `problemas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `equipamento_id` (`equipamento_id`),
  ADD KEY `idx_problemas_status` (`status`),
  ADD KEY `problemas_ibfk_3` (`escola_id`);

--
-- Índices de tabela `reset_solicitacoes`
--
ALTER TABLE `reset_solicitacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `escola_id` (`escola_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `equipamentos`
--
ALTER TABLE `equipamentos`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT de tabela `escolas`
--
ALTER TABLE `escolas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de tabela `historico_emprestimos`
--
ALTER TABLE `historico_emprestimos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- AUTO_INCREMENT de tabela `problemas`
--
ALTER TABLE `problemas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `reset_solicitacoes`
--
ALTER TABLE `reset_solicitacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `equipamentos`
--
ALTER TABLE `equipamentos`
  ADD CONSTRAINT `equipamentos_ibfk_1` FOREIGN KEY (`escola_id`) REFERENCES `escolas` (`id`);

--
-- Restrições para tabelas `historico_emprestimos`
--
ALTER TABLE `historico_emprestimos`
  ADD CONSTRAINT `historico_emprestimos_ibfk_1` FOREIGN KEY (`equipamento_id`) REFERENCES `equipamentos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `historico_emprestimos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `historico_emprestimos_ibfk_3` FOREIGN KEY (`escola_id`) REFERENCES `escolas` (`id`);

--
-- Restrições para tabelas `problemas`
--
ALTER TABLE `problemas`
  ADD CONSTRAINT `problemas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `problemas_ibfk_2` FOREIGN KEY (`equipamento_id`) REFERENCES `equipamentos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `problemas_ibfk_3` FOREIGN KEY (`escola_id`) REFERENCES `escolas` (`id`);

--
-- Restrições para tabelas `reset_solicitacoes`
--
ALTER TABLE `reset_solicitacoes`
  ADD CONSTRAINT `reset_solicitacoes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`escola_id`) REFERENCES `escolas` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
