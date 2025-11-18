-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 29/03/2025 às 14:59
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `estoque`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `almoxarifados`
--

CREATE TABLE `almoxarifados` (
  `id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `almoxarifados`
--

INSERT INTO `almoxarifados` (`id`, `nome`) VALUES
(1, 'Almoxarifado Principal'),
(2, 'Almoxarifado Secundário');

-- --------------------------------------------------------

--
-- Estrutura para tabela `estoque`
--

CREATE TABLE `estoque` (
  `id` int(11) NOT NULL,
  `data_validade` date DEFAULT NULL,
  `localizacao_id` int(11) DEFAULT NULL,
  `quantidade` int(11) NOT NULL DEFAULT 0,
  `produto_id` int(11) NOT NULL,
  `data_movimentacao` datetime DEFAULT current_timestamp(),
  `tipo_movimentacao` enum('entrada','saida','uso_interno') NOT NULL,
  `lote` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `estoque`
--

INSERT INTO `estoque` (`id`, `data_validade`, `localizacao_id`, `quantidade`, `produto_id`, `data_movimentacao`, `tipo_movimentacao`, `lote`) VALUES
(44, NULL, 1, 15, 20, '2024-11-30 10:22:55', 'entrada', NULL),
(45, NULL, 1, 0, 21, '2024-11-30 10:22:55', 'entrada', NULL),
(46, NULL, 1, 298, 22, '2024-11-30 10:22:55', 'entrada', NULL),
(47, NULL, 1, 0, 23, '2024-11-30 10:22:55', 'entrada', NULL),
(48, NULL, 1, 0, 24, '2024-11-30 10:22:55', 'entrada', NULL),
(49, NULL, 1, 0, 25, '2024-11-30 10:22:55', 'entrada', NULL),
(50, NULL, 1, 1, 26, '2024-11-30 10:22:55', 'entrada', NULL),
(51, NULL, 1, 0, 27, '2024-11-30 10:22:55', 'entrada', NULL),
(53, NULL, 2, 151, 24, '2024-11-30 10:22:55', 'entrada', NULL),
(55, NULL, 3, 10, 27, '2024-11-30 10:22:55', 'entrada', NULL),
(56, NULL, 3, 0, 26, '2024-11-30 10:22:55', 'entrada', NULL),
(58, NULL, 2, 45, 23, '2024-11-30 10:22:55', 'entrada', NULL),
(60, NULL, 2, 5, 20, '2024-11-30 10:22:55', 'entrada', NULL),
(61, NULL, 3, 60, 20, '2024-11-30 10:22:55', 'entrada', NULL),
(62, NULL, 2, 30, 21, '2024-11-30 10:22:55', 'entrada', NULL),
(63, NULL, 2, 463, 22, '2024-11-30 10:22:55', 'entrada', NULL),
(64, NULL, 3, 30, 21, '2024-11-30 10:22:55', 'entrada', NULL),
(70, NULL, 3, 182, 22, '2024-11-30 11:24:47', 'entrada', NULL),
(71, NULL, 1, 0, 28, '2024-11-30 14:45:06', 'entrada', NULL),
(111, '2025-01-07', 1, 200, 29, '2024-12-07 13:56:05', 'entrada', 'Lote105'),
(119, NULL, 3, 50, 28, '2024-12-07 14:48:00', 'entrada', NULL),
(135, '2025-01-22', 1, 300, 30, '2024-12-07 16:13:34', 'entrada', 'LOTE0050'),
(136, '2025-02-13', 1, 300, 33, '2024-12-07 16:22:28', 'entrada', 'LOTE 0055'),
(140, NULL, 3, 3, 33, '2024-12-07 16:36:57', 'entrada', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `itens_solicitados`
--

CREATE TABLE `itens_solicitados` (
  `id` int(11) NOT NULL,
  `solicitacao_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_enviada` int(11) DEFAULT 0,
  `status` enum('pendente','enviado','confirmado') DEFAULT 'pendente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `localizacao`
--

CREATE TABLE `localizacao` (
  `id` int(11) NOT NULL,
  `nome` varchar(50) DEFAULT NULL,
  `descricao` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `localizacao`
--

INSERT INTO `localizacao` (`id`, `nome`, `descricao`) VALUES
(1, NULL, 'Estoque Principal'),
(2, NULL, 'Almoxarifado 1'),
(3, NULL, 'Almoxarifado 2'),
(4, 'Estoque Principal', 'Local onde são mantidos os produtos principais.'),
(5, 'Almoxarifado 1', 'Primeiro almoxarifado para armazenamento de produtos.'),
(6, 'Almoxarifado 2', 'Segundo almoxarifado para armazenamento de produtos.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `lotes`
--

CREATE TABLE `lotes` (
  `id` int(11) NOT NULL,
  `produto_id` int(11) DEFAULT NULL,
  `numero_lote` varchar(50) DEFAULT NULL,
  `data_fabricacao` date DEFAULT NULL,
  `data_validade` date DEFAULT NULL,
  `quantidade` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `lotes`
--

INSERT INTO `lotes` (`id`, `produto_id`, `numero_lote`, `data_fabricacao`, `data_validade`, `quantidade`) VALUES
(1, 20, 'Lote000', NULL, '2024-12-03', 60),
(2, 20, 'Lote000', NULL, '2024-12-07', 10),
(3, 20, 'Lote000', NULL, '2024-12-07', 10),
(4, 20, 'Lote000', NULL, '2024-12-07', 10),
(5, 20, 'Lote000', NULL, '2024-12-07', 10),
(6, 20, 'Lote000', NULL, '2024-12-07', 10),
(7, 21, 'lote500', NULL, '2024-12-02', 50),
(8, 22, 'Lote0006', NULL, '2024-12-25', 500),
(9, 20, 'Lote550', NULL, '2024-12-17', 500),
(10, 29, 'Lote105', NULL, '2025-01-07', 200),
(11, 30, 'LOTE0050', NULL, '2025-01-22', 300),
(12, 33, 'LOTE 0055', NULL, '2025-02-13', 450);

-- --------------------------------------------------------

--
-- Estrutura para tabela `movimentacoes`
--

CREATE TABLE `movimentacoes` (
  `id` int(11) NOT NULL,
  `nf` varchar(50) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `lote` varchar(50) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `tipo` enum('entrada','saida','transferencia') NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `usuario` varchar(50) NOT NULL,
  `numero_nf` int(11) NOT NULL,
  `data_movimentacao` timestamp NOT NULL DEFAULT current_timestamp(),
  `estoque_origem_id` int(11) DEFAULT NULL,
  `estoque_destino_id` int(11) DEFAULT NULL,
  `observacao` varchar(255) DEFAULT NULL,
  `status` enum('pendente','concluida') DEFAULT 'pendente',
  `lote_id` int(11) DEFAULT NULL,
  `data_validade` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `movimentacoes`
--

INSERT INTO `movimentacoes` (`id`, `nf`, `produto_id`, `lote`, `quantidade`, `tipo`, `motivo`, `usuario`, `numero_nf`, `data_movimentacao`, `estoque_origem_id`, `estoque_destino_id`, `observacao`, `status`, `lote_id`, `data_validade`) VALUES
(49, '', 22, '', 1000, 'entrada', NULL, 'admin', 0, '2024-11-23 15:10:47', NULL, 1, '', 'pendente', NULL, NULL),
(50, '', 20, '', 200, 'entrada', NULL, 'admin', 0, '2024-11-23 18:36:22', NULL, 1, '', 'pendente', NULL, NULL),
(51, '', 22, '', 10, 'saida', NULL, 'Array', 0, '2024-11-30 15:24:38', 1, 3, NULL, 'pendente', NULL, NULL),
(52, '', 22, '', 10, 'entrada', NULL, 'Array', 0, '2024-11-30 15:24:47', NULL, 3, NULL, 'pendente', NULL, NULL),
(53, '', 28, '', 50, 'entrada', NULL, 'Array', 0, '2024-11-30 17:45:06', NULL, 1, '', 'pendente', NULL, NULL),
(54, '', 28, '', 50, 'entrada', NULL, 'Array', 0, '2024-11-30 18:04:31', NULL, 1, '', 'pendente', NULL, NULL),
(55, '', 28, '', 50, 'entrada', NULL, 'Array', 0, '2024-11-30 18:14:21', NULL, 1, '', 'pendente', NULL, NULL),
(56, '', 22, '', 63, 'saida', NULL, 'Array', 0, '2024-11-30 18:29:58', 1, 2, NULL, 'pendente', NULL, NULL),
(57, '', 22, '', 63, 'entrada', NULL, 'Array', 0, '2024-11-30 18:30:33', NULL, 2, NULL, 'pendente', NULL, NULL),
(58, '', 20, '', 5, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 14:27:09', 2, NULL, NULL, 'pendente', NULL, NULL),
(59, '', 22, '', 100, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 14:38:53', 2, NULL, NULL, 'pendente', NULL, NULL),
(60, '', 22, '', 100, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 14:39:52', 1, NULL, NULL, 'pendente', NULL, NULL),
(61, '', 22, '', 50, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 15:26:09', 1, NULL, NULL, 'pendente', NULL, NULL),
(62, '', 22, '', 5, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 20:31:35', 1, NULL, NULL, 'pendente', NULL, NULL),
(63, '', 20, '', 10, 'entrada', NULL, '4', 0, '2024-12-06 20:37:09', NULL, 1, '0', 'pendente', 6, '2024-12-07'),
(64, '', 21, '', 50, 'entrada', NULL, '4', 0, '2024-12-06 20:37:38', NULL, 1, '0', 'pendente', 7, '2024-12-02'),
(65, '', 19, '', 0, '', 'Produto inativado', 'Admin', 0, '2024-12-06 20:49:39', NULL, NULL, NULL, 'pendente', NULL, NULL),
(66, '', 20, '', 10, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 21:12:24', 1, NULL, NULL, 'pendente', NULL, NULL),
(67, '', 20, '', 15, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 21:12:37', 1, NULL, NULL, 'pendente', NULL, NULL),
(68, '', 20, '', 10, 'saida', 'Uso Interno', 'Array', 0, '2024-12-06 21:22:35', 1, NULL, NULL, 'pendente', NULL, NULL),
(69, '', 20, '', 5, 'saida', 'Uso Interno', 'Lucas', 0, '2024-12-06 21:28:54', 1, NULL, NULL, 'pendente', NULL, NULL),
(70, '', 21, '', 10, 'saida', 'Uso Interno', 'anice', 0, '2024-12-07 12:28:48', 3, NULL, NULL, 'pendente', NULL, NULL),
(71, '', 22, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 12:56:25', 1, 3, NULL, 'pendente', NULL, NULL),
(72, '', 22, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 12:56:25', 1, 3, NULL, 'pendente', NULL, NULL),
(73, '', 22, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 12:56:28', NULL, 3, NULL, 'pendente', NULL, NULL),
(74, '', 22, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 12:56:28', NULL, 3, NULL, 'pendente', NULL, NULL),
(75, '', 21, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 14:08:27', 3, 1, NULL, 'pendente', NULL, NULL),
(76, '', 22, '', 15, 'saida', NULL, 'Array', 0, '2024-12-07 14:09:07', 3, 1, NULL, 'pendente', NULL, NULL),
(77, '', 21, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 14:09:12', NULL, 1, NULL, 'pendente', NULL, NULL),
(78, '', 22, '', 15, 'entrada', NULL, 'Array', 0, '2024-12-07 14:09:12', NULL, 1, NULL, 'pendente', NULL, NULL),
(79, '', 22, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 14:10:55', 3, 1, NULL, 'pendente', NULL, NULL),
(80, '', 22, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 14:11:46', NULL, 1, NULL, 'pendente', NULL, NULL),
(81, '', 22, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 14:14:08', 1, 3, NULL, 'pendente', NULL, NULL),
(82, '', 22, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 14:14:11', NULL, 3, NULL, 'pendente', NULL, NULL),
(83, '', 22, '', 20, 'saida', NULL, 'Array', 0, '2024-12-07 14:18:04', 3, 1, NULL, 'pendente', NULL, NULL),
(84, '', 22, '', 20, 'entrada', NULL, 'Array', 0, '2024-12-07 14:18:23', NULL, 1, NULL, 'pendente', NULL, NULL),
(85, '', 20, '', 15, 'saida', NULL, 'Array', 0, '2024-12-07 14:22:46', 1, 3, NULL, 'pendente', NULL, NULL),
(86, '', 20, '', 15, 'entrada', NULL, 'Array', 0, '2024-12-07 14:22:59', NULL, 3, NULL, 'pendente', NULL, NULL),
(87, '', 20, '', 15, 'saida', NULL, 'Array', 0, '2024-12-07 14:24:05', 1, 3, NULL, 'pendente', NULL, NULL),
(88, '', 20, '', 15, 'entrada', NULL, 'Lucas', 0, '2024-12-07 14:24:17', NULL, 3, NULL, 'pendente', NULL, NULL),
(89, '', 20, '', 30, 'saida', NULL, 'Array', 0, '2024-12-07 14:25:16', 1, 3, NULL, 'pendente', NULL, NULL),
(90, '', 20, '', 30, 'entrada', NULL, 'Admin', 0, '2024-12-07 14:25:25', NULL, 3, NULL, 'pendente', NULL, NULL),
(91, '', 20, '', 60, 'saida', NULL, 'Array', 0, '2024-12-07 14:29:47', 1, 3, NULL, 'pendente', NULL, NULL),
(92, '', 20, '', 60, 'entrada', NULL, 'Admin', 0, '2024-12-07 14:29:50', 1, 3, NULL, 'pendente', NULL, NULL),
(93, '', 20, '', 20, 'saida', NULL, 'Array', 0, '2024-12-07 14:30:48', 1, 3, NULL, 'pendente', NULL, NULL),
(94, '', 20, '', 20, 'entrada', NULL, 'Admin', 0, '2024-12-07 14:30:51', 1, 3, NULL, 'pendente', NULL, NULL),
(95, '', 20, '', 5, 'saida', NULL, 'Array', 0, '2024-12-07 14:33:33', 1, 3, NULL, 'pendente', NULL, NULL),
(96, '', 20, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 14:35:54', 1, 3, NULL, 'pendente', NULL, NULL),
(97, '', 20, '', 80, 'saida', NULL, 'Array', 0, '2024-12-07 15:07:56', 1, 3, NULL, 'pendente', NULL, NULL),
(98, '', 20, '', 80, 'entrada', NULL, 'Array', 0, '2024-12-07 15:07:59', NULL, 3, NULL, 'pendente', NULL, NULL),
(99, '', 20, '', 10, 'saida', NULL, 'Array', 0, '2024-12-07 15:18:03', 1, 3, NULL, 'pendente', NULL, NULL),
(100, '', 20, '', 10, 'entrada', NULL, 'Array', 0, '2024-12-07 15:18:24', 3, 1, NULL, 'pendente', NULL, NULL),
(101, '', 20, '', 300, 'saida', NULL, 'Array', 0, '2024-12-07 15:19:01', 1, 3, NULL, 'pendente', NULL, NULL),
(102, '', 20, '', 300, 'entrada', NULL, 'Array', 0, '2024-12-07 15:19:04', 3, 1, NULL, 'pendente', NULL, NULL),
(103, '', 20, '', 240, 'saida', NULL, 'Array', 0, '2024-12-07 15:20:05', 1, 3, NULL, 'pendente', NULL, NULL),
(104, '', 20, '', 240, 'entrada', NULL, 'Array', 0, '2024-12-07 15:20:11', 3, 1, NULL, 'pendente', NULL, NULL),
(105, '', 21, '', 20, 'saida', NULL, 'Array', 0, '2024-12-07 15:21:33', 1, 3, NULL, 'pendente', NULL, NULL),
(106, '', 21, '', 20, 'entrada', NULL, 'Array', 0, '2024-12-07 15:21:36', 3, 1, NULL, 'pendente', NULL, NULL),
(107, '', 20, '', 60, 'saida', NULL, 'Array', 0, '2024-12-07 15:23:27', 1, 3, NULL, 'pendente', NULL, NULL),
(108, '', 20, '', 60, 'entrada', NULL, 'Array', 0, '2024-12-07 15:23:29', 1, 3, NULL, 'pendente', NULL, NULL),
(109, '', 20, '', 60, 'saida', NULL, 'Array', 0, '2024-12-07 15:26:32', 1, 3, NULL, 'pendente', NULL, NULL),
(110, '', 20, '', 60, 'entrada', NULL, 'Array', 0, '2024-12-07 15:26:35', NULL, 3, NULL, 'pendente', NULL, NULL),
(111, '', 20, '', 20, 'saida', NULL, 'Array', 0, '2024-12-07 15:27:44', 1, 3, NULL, 'pendente', NULL, NULL),
(112, '', 20, '', 20, 'entrada', NULL, '4', 0, '2024-12-07 15:27:47', 3, 1, NULL, 'pendente', NULL, NULL),
(113, '', 20, '', 350, 'saida', NULL, 'Array', 0, '2024-12-07 15:28:26', 1, 3, NULL, 'pendente', NULL, NULL),
(114, '', 20, '', 350, 'entrada', NULL, '4', 0, '2024-12-07 15:28:30', 3, 1, NULL, 'pendente', NULL, NULL),
(115, '', 21, '', 30, 'saida', NULL, 'Array', 0, '2024-12-07 15:29:18', 1, 3, NULL, 'pendente', NULL, NULL),
(116, '', 21, '', 30, 'entrada', NULL, '4', 0, '2024-12-07 15:29:22', 3, 1, NULL, 'pendente', NULL, NULL),
(117, '', 21, '', 30, 'saida', NULL, 'Array', 0, '2024-12-07 15:30:07', 3, 1, NULL, 'pendente', NULL, NULL),
(118, '', 21, '', 30, 'entrada', NULL, '4', 0, '2024-12-07 15:30:11', 1, 3, NULL, 'pendente', NULL, NULL),
(119, '', 28, '', 50, 'saida', NULL, 'Array', 0, '2024-12-07 15:31:29', 1, 3, NULL, 'pendente', NULL, NULL),
(120, '', 28, '', 50, 'entrada', NULL, '4', 0, '2024-12-07 15:31:32', 3, 1, NULL, 'pendente', NULL, NULL),
(121, '', 22, '', 500, 'entrada', NULL, '4', 0, '2024-12-07 15:43:25', NULL, 1, '0', 'pendente', 8, '2024-12-25'),
(122, '', 20, '', 500, 'entrada', NULL, '4', 0, '2024-12-07 15:43:54', NULL, 1, '0', 'pendente', 9, '2024-12-17'),
(123, '', 22, '', 60, 'saida', NULL, 'Array', 0, '2024-12-07 15:44:42', 1, 3, NULL, 'pendente', NULL, NULL),
(124, '', 22, '', 60, 'entrada', NULL, '4', 0, '2024-12-07 15:44:45', 3, 1, NULL, 'pendente', NULL, NULL),
(125, '', 20, '', 5, 'saida', 'Uso Interno', 'Lucas', 0, '2024-12-07 16:50:06', 1, NULL, NULL, 'pendente', NULL, NULL),
(126, '', 29, '', 200, 'entrada', NULL, '4', 0, '2024-12-07 16:56:05', NULL, 1, '0', 'pendente', 10, '2025-01-07'),
(127, '', 29, '', 20, 'saida', NULL, 'Array', 0, '2024-12-07 16:57:16', 1, 3, NULL, 'pendente', NULL, NULL),
(128, '', 29, '', 20, 'entrada', NULL, '4', 0, '2024-12-07 16:57:19', 3, 1, NULL, 'pendente', NULL, NULL),
(129, '', 29, '', 10, 'saida', NULL, '4', 0, '2024-12-07 17:11:01', 1, NULL, NULL, 'pendente', NULL, NULL),
(130, '', 29, '', 10, 'entrada', NULL, '4', 0, '2024-12-07 17:11:04', 3, 1, NULL, 'pendente', NULL, NULL),
(131, '', 21, '', 10, 'saida', NULL, '4', 0, '2024-12-07 17:20:10', 3, NULL, NULL, 'pendente', NULL, NULL),
(132, '', 21, '', 10, 'entrada', NULL, '4', 0, '2024-12-07 17:20:12', 1, 3, NULL, 'pendente', NULL, NULL),
(133, '', 21, '', 10, 'saida', NULL, '4', 0, '2024-12-07 17:31:24', 1, NULL, NULL, 'pendente', NULL, NULL),
(134, '', 21, '', 10, 'entrada', NULL, '4', 0, '2024-12-07 17:31:27', 1, 3, NULL, 'pendente', NULL, NULL),
(135, '', 20, '', 100, 'saida', NULL, '4', 0, '2024-12-07 17:32:01', 1, NULL, NULL, 'pendente', NULL, NULL),
(136, '', 20, '', 100, 'entrada', NULL, '4', 0, '2024-12-07 17:32:05', 1, 3, NULL, 'pendente', NULL, NULL),
(137, '', 20, '', 50, 'saida', NULL, '4', 0, '2024-12-07 17:35:13', 3, NULL, NULL, 'pendente', NULL, NULL),
(138, '', 20, '', 50, 'entrada', NULL, '4', 0, '2024-12-07 17:35:16', 3, 1, NULL, 'pendente', NULL, NULL),
(139, '', 20, '', 40, 'saida', NULL, '4', 0, '2024-12-07 17:37:50', 1, NULL, NULL, 'pendente', NULL, NULL),
(140, '', 20, '', 10, 'saida', NULL, '4', 0, '2024-12-07 17:41:31', 3, NULL, NULL, 'pendente', NULL, NULL),
(141, '', 20, '', 10, 'entrada', NULL, '4', 0, '2024-12-07 17:41:34', 3, 1, NULL, 'pendente', NULL, NULL),
(142, '', 28, '', 50, 'saida', NULL, '4', 0, '2024-12-07 17:47:57', 1, NULL, NULL, 'pendente', NULL, NULL),
(143, '', 28, '', 50, 'entrada', NULL, '4', 0, '2024-12-07 17:48:00', 1, 3, NULL, 'pendente', NULL, NULL),
(144, '', 20, '', 15, 'saida', NULL, '4', 0, '2024-12-07 17:49:14', 1, NULL, NULL, 'pendente', NULL, NULL),
(145, '', 20, '', 15, 'entrada', NULL, '4', 0, '2024-12-07 17:49:18', 1, 3, NULL, 'pendente', NULL, NULL),
(146, '', 20, '', 45, 'saida', NULL, '4', 0, '2024-12-07 17:51:35', 3, NULL, NULL, 'pendente', NULL, NULL),
(147, '', 20, '', 45, 'entrada', NULL, '4', 0, '2024-12-07 17:51:37', 3, 1, NULL, 'pendente', NULL, NULL),
(148, '', 21, '', 10, 'saida', NULL, '9', 0, '2024-12-07 17:54:08', 1, NULL, NULL, 'pendente', NULL, NULL),
(149, '', 21, '', 10, 'entrada', NULL, '7', 0, '2024-12-07 17:54:33', 1, 3, NULL, 'pendente', NULL, NULL),
(150, '', 28, '', 50, 'saida', NULL, '4', 0, '2024-12-07 18:03:19', 1, NULL, NULL, 'pendente', NULL, NULL),
(151, '', 28, '', 50, 'entrada', NULL, '4', 0, '2024-12-07 18:03:22', 1, 3, NULL, 'pendente', NULL, NULL),
(152, '', 22, '', 65, 'saida', NULL, '4', 0, '2024-12-07 18:09:39', 1, NULL, NULL, 'pendente', NULL, NULL),
(153, '', 22, '', 65, 'entrada', NULL, '4', 0, '2024-12-07 18:09:42', 1, 3, NULL, 'pendente', NULL, NULL),
(154, '', 22, '', 30, 'saida', NULL, '4', 0, '2024-12-07 18:11:23', 1, NULL, NULL, 'pendente', NULL, NULL),
(155, '', 22, '', 30, 'entrada', NULL, '4', 0, '2024-12-07 18:11:25', 1, 3, NULL, 'pendente', NULL, NULL),
(156, '', 22, '', 70, 'saida', NULL, '4', 0, '2024-12-07 18:15:40', 1, NULL, NULL, 'pendente', NULL, NULL),
(157, '', 22, '', 70, 'entrada', NULL, '4', 0, '2024-12-07 18:15:44', 1, 3, NULL, 'pendente', NULL, NULL),
(158, '', 26, '', 24, 'saida', NULL, '4', 0, '2024-12-07 18:16:44', 3, NULL, NULL, 'pendente', NULL, NULL),
(159, '', 26, '', 24, 'entrada', NULL, '4', 0, '2024-12-07 18:16:48', 3, 1, NULL, 'pendente', NULL, NULL),
(160, '', 28, '', 50, 'saida', NULL, '4', 0, '2024-12-07 18:18:13', 3, NULL, NULL, 'pendente', NULL, NULL),
(161, '', 28, '', 50, 'entrada', NULL, '4', 0, '2024-12-07 18:18:16', 3, 1, NULL, 'pendente', NULL, NULL),
(162, '', 21, '', 20, 'saida', NULL, '4', 0, '2024-12-07 18:19:14', 2, NULL, NULL, 'pendente', NULL, NULL),
(163, '', 21, '', 20, 'entrada', NULL, '4', 0, '2024-12-07 18:19:16', 2, 1, NULL, 'pendente', NULL, NULL),
(164, '', 20, '', 45, 'saida', NULL, '4', 0, '2024-12-07 18:19:58', 2, NULL, NULL, 'pendente', NULL, NULL),
(165, '', 20, '', 45, 'entrada', NULL, '4', 0, '2024-12-07 18:20:01', 2, 3, NULL, 'pendente', NULL, NULL),
(166, '', 20, '', 20, 'saida', NULL, '4', 0, '2024-12-07 18:34:20', 1, NULL, NULL, 'pendente', NULL, NULL),
(167, '', 20, '', 20, 'entrada', NULL, '4', 0, '2024-12-07 18:34:23', 1, 3, NULL, 'pendente', NULL, NULL),
(168, '', 20, '', 10, 'saida', NULL, '4', 0, '2024-12-07 18:37:15', 1, NULL, NULL, 'pendente', NULL, NULL),
(169, '', 20, '', 10, 'entrada', NULL, '4', 0, '2024-12-07 18:37:21', 1, 3, NULL, 'pendente', NULL, NULL),
(170, '', 23, '', 0, '', NULL, 'Admin', 0, '2024-12-07 18:54:04', NULL, NULL, NULL, 'pendente', NULL, NULL),
(171, '', 22, '', 20, 'saida', NULL, '9', 0, '2024-12-07 19:03:51', 1, NULL, NULL, 'pendente', NULL, NULL),
(172, '', 22, '', 20, 'entrada', NULL, '7', 0, '2024-12-07 19:04:31', 1, 3, NULL, 'pendente', NULL, NULL),
(173, '', 22, '', 20, 'saida', NULL, '9', 0, '2024-12-07 19:06:29', 1, NULL, NULL, 'pendente', NULL, NULL),
(174, '', 22, '', 20, 'entrada', NULL, '7', 0, '2024-12-07 19:06:47', 1, 3, NULL, 'pendente', NULL, NULL),
(175, '', 22, '', 10, 'saida', 'Uso Interno', 'Lucas', 0, '2024-12-07 19:07:35', 1, NULL, NULL, 'pendente', NULL, NULL),
(176, '', 22, '', 10, 'saida', 'Uso Interno', 'Lucas', 0, '2024-12-07 19:07:48', 1, NULL, NULL, 'pendente', NULL, NULL),
(177, '', 30, '', 300, 'entrada', NULL, '4', 0, '2024-12-07 19:13:34', NULL, 1, '0', 'pendente', 11, '2025-01-22'),
(178, '', 33, '', 450, 'entrada', NULL, '4', 0, '2024-12-07 19:22:28', NULL, 1, '0', 'pendente', 12, '2025-02-13'),
(179, '', 22, '', 40, 'saida', NULL, '9', 0, '2024-12-07 19:27:34', 1, NULL, NULL, 'pendente', NULL, NULL),
(180, '', 20, '', 30, 'entrada', NULL, '7', 0, '2024-12-07 19:28:32', 1, 3, NULL, 'pendente', NULL, NULL),
(181, '', 21, '', 10, 'entrada', NULL, '7', 0, '2024-12-07 19:28:32', 1, 3, NULL, 'pendente', NULL, NULL),
(182, '', 22, '', 40, 'entrada', NULL, '7', 0, '2024-12-07 19:28:32', 1, 3, NULL, 'pendente', NULL, NULL),
(183, '', 33, '', 50, 'saida', 'Uso Interno', 'Admin', 0, '2024-12-07 19:35:24', 1, NULL, NULL, 'pendente', NULL, NULL),
(184, '', 33, '', 3, 'saida', NULL, '4', 0, '2024-12-07 19:36:52', 1, NULL, NULL, 'pendente', NULL, NULL),
(185, '', 33, '', 3, 'entrada', NULL, '4', 0, '2024-12-07 19:36:57', 1, 3, NULL, 'pendente', NULL, NULL),
(186, '', 33, '', 97, 'saida', 'Uso Interno', 'Admin', 0, '2024-12-20 00:28:31', 1, NULL, NULL, 'pendente', NULL, NULL),
(187, '', 20, '', 30, 'saida', NULL, '4', 0, '2025-03-17 03:47:01', 2, NULL, NULL, 'pendente', NULL, NULL),
(188, '', 20, '', 30, 'entrada', NULL, '4', 0, '2025-03-17 03:47:09', 2, 1, NULL, 'pendente', NULL, NULL),
(189, '', 20, '', 15, 'saida', 'Uso Interno', 'Admin', 0, '2025-03-17 03:47:43', 1, NULL, NULL, 'pendente', NULL, NULL),
(190, '', 22, '', 2, 'saida', NULL, '9', 0, '2025-03-17 04:14:44', 1, NULL, NULL, 'pendente', NULL, NULL),
(191, '', 22, '', 2, 'entrada', NULL, '7', 0, '2025-03-17 04:19:11', 1, 3, NULL, 'pendente', NULL, NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notas_fiscais`
--

CREATE TABLE `notas_fiscais` (
  `id` int(11) NOT NULL,
  `numero_nf` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `notas_fiscais`
--

INSERT INTO `notas_fiscais` (`id`, `numero_nf`) VALUES
(1, 1),
(2, 1),
(3, 2),
(4, 3),
(5, 4),
(6, 5),
(7, 6),
(8, 7),
(9, 8),
(10, 9),
(11, 10),
(12, 11),
(13, 12),
(14, 13),
(15, 14),
(16, 15),
(17, 16),
(18, 17);

-- --------------------------------------------------------

--
-- Estrutura para tabela `permissoes_usuarios`
--

CREATE TABLE `permissoes_usuarios` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `funcionalidade` varchar(50) NOT NULL,
  `permitido` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `produtos`
--

CREATE TABLE `produtos` (
  `id` int(11) NOT NULL,
  `estoque_id` int(11) DEFAULT NULL,
  `nome` varchar(100) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `descricao` text DEFAULT NULL,
  `preco` decimal(10,2) DEFAULT NULL,
  `quantidade` int(11) DEFAULT NULL,
  `lote` varchar(50) DEFAULT NULL,
  `data_validade` date DEFAULT NULL,
  `status_demandas` varchar(10) DEFAULT NULL,
  `categorias` varchar(50) DEFAULT NULL,
  `fornecedor` varchar(100) DEFAULT NULL,
  `status` enum('Alta','Baixa','Normal') DEFAULT NULL,
  `estoque_minimo` int(11) DEFAULT NULL,
  `estoque_maximo` int(11) DEFAULT NULL,
  `ponto_de_pedido` int(11) DEFAULT NULL,
  `almoxarifado_id` int(11) DEFAULT NULL,
  `localizacao_id` int(11) DEFAULT NULL,
  `quantidade_estoque_principal` int(11) DEFAULT 0,
  `quantidade_almoxarifado1` int(11) DEFAULT 0,
  `quantidade_almoxarifado2` int(11) DEFAULT 0,
  `ativo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `produtos`
--

INSERT INTO `produtos` (`id`, `estoque_id`, `nome`, `codigo`, `descricao`, `preco`, `quantidade`, `lote`, `data_validade`, `status_demandas`, `categorias`, `fornecedor`, `status`, `estoque_minimo`, `estoque_maximo`, `ponto_de_pedido`, `almoxarifado_id`, `localizacao_id`, `quantidade_estoque_principal`, `quantidade_almoxarifado1`, `quantidade_almoxarifado2`, `ativo`) VALUES
(20, NULL, 'Anador', '', 'Comprimido ', 10.00, NULL, 'Lote001', '2024-12-01', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(21, NULL, 'Naridrin', '', 'Gotas', 20.00, NULL, 'Lote002', '2023-05-20', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(22, NULL, 'Pomada', '', 'Base', 15.00, NULL, 'Lote003', '2024-11-15', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(23, NULL, 'Colírio', '', 'Gotas', 33.00, NULL, 'Lote004', '2025-06-30', NULL, NULL, 'quimica', '', NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(24, NULL, 'Dipirona', '', 'Gotas', 10.00, NULL, 'Lote005', '2024-09-10', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(25, NULL, 'Dor Flex', '', 'Comprimido', 8.00, NULL, 'Lote006', '2023-08-15', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(26, NULL, 'Alginac', '', 'Comprimido', 100.00, NULL, 'Lote007', '2025-01-01', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(27, NULL, 'Aspirina', '', 'Comprimido', 23.00, NULL, 'Lote008', '2024-10-10', NULL, NULL, 'quimica', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(28, NULL, 'buscopan', '', 'Pílula', 19.99, NULL, NULL, NULL, NULL, NULL, 'quimica', NULL, 10, 60, 15, NULL, NULL, 0, 0, 0, 1),
(29, NULL, 'gel capilar', '', 'liquido', 15.00, NULL, NULL, NULL, NULL, NULL, 'quimica', NULL, 130, 600, 110, NULL, NULL, 0, 0, 0, 1),
(30, NULL, 'enxak', '', 'comprimido ', 10.00, NULL, NULL, NULL, NULL, NULL, 'quimica', NULL, 110, 500, 130, NULL, NULL, 0, 0, 0, 1),
(32, NULL, '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'PRATTI', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0, 1),
(33, NULL, 'Nimesulida', '', '10mgc omprimido', 5.99, NULL, NULL, NULL, NULL, NULL, 'PRATTI', NULL, 110, 600, 150, NULL, NULL, 0, 0, 0, 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `solicitacoes`
--

CREATE TABLE `solicitacoes` (
  `id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `almoxarifado_origem` int(11) NOT NULL,
  `almoxarifado_destino` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `quantidade_enviada` int(11) DEFAULT 0,
  `status` enum('pendente','aprovada','confirmada','aguardando_envio','em_transito','aguardando_entrada','concluida') DEFAULT 'aguardando_envio',
  `data_solicitacao` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `solicitacoes`
--

INSERT INTO `solicitacoes` (`id`, `produto_id`, `almoxarifado_origem`, `almoxarifado_destino`, `quantidade`, `quantidade_enviada`, `status`, `data_solicitacao`, `usuario_id`) VALUES
(71, 20, 1, 3, 5, 0, '', '2024-11-23 14:45:38', 0),
(72, 21, 1, 3, 50, 0, '', '2024-11-23 15:08:50', 0),
(73, 20, 1, 3, 6, 0, '', '2024-11-23 15:13:57', 0),
(74, 21, 1, 3, 40, 0, '', '2024-11-23 15:13:57', 0),
(75, 22, 1, 3, 500, 0, '', '2024-11-23 15:13:57', 0),
(76, 23, 1, 3, 7, 0, '', '2024-11-23 15:13:57', 0),
(77, 24, 1, 3, 5, 0, '', '2024-11-23 15:13:57', 0),
(78, 25, 1, 3, 8, 0, '', '2024-11-23 15:13:57', 0),
(79, 26, 1, 3, 10, 0, '', '2024-11-23 15:13:57', 0),
(80, 27, 1, 3, 20, 0, '', '2024-11-23 15:13:57', 0),
(81, 20, 1, 3, 4, 0, '', '2024-11-23 15:38:19', 0),
(82, 21, 1, 3, 10, 0, '', '2024-11-23 15:38:19', 0),
(83, 22, 1, 3, 500, 0, '', '2024-11-23 15:38:19', 0),
(84, 23, 1, 3, 40, 0, '', '2024-11-23 15:38:19', 0),
(85, 24, 1, 3, 40, 0, '', '2024-11-23 15:38:19', 0),
(86, 25, 1, 3, 10, 0, '', '2024-11-23 15:38:19', 0),
(87, 26, 1, 3, 8, 0, '', '2024-11-23 15:38:19', 0),
(88, 27, 1, 3, 27, 0, '', '2024-11-23 15:38:19', 0),
(89, 20, 1, 3, 5, 0, '', '2024-11-23 16:44:44', 0),
(90, 24, 1, 3, 50, 0, '', '2024-11-23 18:23:43', 0),
(91, 20, 1, 3, 10, 0, '', '2024-11-23 21:22:20', 0),
(92, 20, 1, 3, 30, 0, '', '2024-11-23 21:31:13', 0),
(93, 20, 1, 2, 8, 0, '', '2024-11-23 22:23:19', 0),
(94, 21, 1, 2, 8, 0, '', '2024-11-23 22:23:19', 0),
(95, 22, 1, 2, 8, 0, '', '2024-11-23 22:23:19', 0),
(96, 23, 1, 2, 8, 0, '', '2024-11-23 22:23:19', 0),
(97, 24, 1, 2, 5, 0, '', '2024-11-23 22:23:19', 0),
(98, 25, 1, 2, 5, 0, '', '2024-11-23 22:23:19', 0),
(99, 26, 1, 2, 5, 0, '', '2024-11-23 22:23:19', 0),
(100, 27, 1, 2, 10, 0, '', '2024-11-23 22:23:19', 0),
(101, 21, 4, 6, 80, 0, '', '2024-11-25 03:58:29', 0),
(102, 20, 1, 2, 100, 0, 'concluida', '2024-11-25 04:01:15', 0),
(103, 21, 1, 2, 50, 0, 'concluida', '2024-11-25 04:01:15', 0),
(104, 22, 1, 2, 500, 0, 'concluida', '2024-11-25 04:01:15', 0),
(105, 23, 1, 2, 45, 0, 'concluida', '2024-11-25 04:01:15', 0),
(106, 24, 1, 2, 141, 0, 'concluida', '2024-11-25 04:01:15', 0),
(107, 25, 1, 2, 5, 0, '', '2024-11-25 04:01:15', 0),
(108, 26, 1, 2, 8, 0, '', '2024-11-25 04:01:15', 0),
(109, 27, 1, 2, 20, 0, '', '2024-11-25 04:01:15', 0),
(110, 20, 2, 3, 15, 0, 'concluida', '2024-11-25 20:11:48', 0),
(111, 26, 1, 3, 12, 0, 'concluida', '2024-11-25 20:12:03', 0),
(112, 27, 1, 3, 10, 0, 'concluida', '2024-11-25 20:20:40', 0),
(113, 26, 1, 3, 12, 0, 'concluida', '2024-11-25 20:28:18', 0),
(114, 21, 1, 3, 50, 0, 'concluida', '2024-11-25 21:31:05', 0),
(115, 20, 1, 3, 100, 0, 'concluida', '2024-11-25 21:57:35', 0),
(116, 22, 1, 3, 10, 0, 'concluida', '2024-11-30 15:24:29', 0),
(117, 22, 1, 2, 63, 0, 'concluida', '2024-11-30 18:29:37', 0),
(118, 22, 1, 3, 10, 0, 'concluida', '2024-12-06 15:28:24', 0),
(119, 22, 1, 3, 10, 0, 'concluida', '2024-12-06 16:01:46', 0),
(120, 21, 3, 1, 10, 0, 'concluida', '2024-12-07 13:08:24', 0),
(121, 22, 3, 1, 15, 0, 'concluida', '2024-12-07 13:32:12', 9),
(122, 22, 3, 1, 10, 0, 'concluida', '2024-12-07 14:10:35', 9),
(123, 22, 1, 3, 10, 0, 'concluida', '2024-12-07 14:14:00', 4),
(124, 22, 3, 1, 20, 0, 'concluida', '2024-12-07 14:17:45', 9),
(125, 20, 1, 3, 15, 0, 'concluida', '2024-12-07 14:22:32', 7),
(126, 20, 1, 3, 15, 0, 'concluida', '2024-12-07 14:23:51', 7),
(127, 20, 1, 3, 30, 0, 'concluida', '2024-12-07 14:25:09', 4),
(128, 20, 1, 3, 60, 0, 'concluida', '2024-12-07 14:29:34', 4),
(129, 20, 1, 3, 20, 0, 'concluida', '2024-12-07 14:30:41', 4),
(130, 20, 1, 3, 5, 0, 'concluida', '2024-12-07 14:33:25', 4),
(131, 20, 1, 3, 10, 0, 'concluida', '2024-12-07 14:35:46', 4),
(132, 20, 1, 3, 80, 0, 'concluida', '2024-12-07 14:50:34', 4),
(133, 20, 1, 3, 10, 0, 'concluida', '2024-12-07 15:17:40', 4),
(134, 20, 1, 3, 300, 0, 'concluida', '2024-12-07 15:18:53', 4),
(135, 20, 1, 3, 240, 0, 'concluida', '2024-12-07 15:19:58', 4),
(136, 21, 1, 3, 20, 0, 'concluida', '2024-12-07 15:21:26', 4),
(137, 20, 1, 3, 60, 0, 'concluida', '2024-12-07 15:23:19', 4),
(138, 20, 1, 3, 60, 0, 'concluida', '2024-12-07 15:26:21', 4),
(139, 20, 1, 3, 20, 0, 'concluida', '2024-12-07 15:27:37', 4),
(140, 20, 1, 3, 350, 0, 'concluida', '2024-12-07 15:28:19', 4),
(141, 21, 1, 3, 30, 0, 'concluida', '2024-12-07 15:29:12', 4),
(142, 21, 3, 1, 30, 0, 'concluida', '2024-12-07 15:29:59', 4),
(143, 28, 1, 3, 50, 0, 'concluida', '2024-12-07 15:31:21', 4),
(144, 22, 1, 3, 60, 0, 'concluida', '2024-12-07 15:44:35', 4),
(145, 29, 1, 3, 20, 0, 'concluida', '2024-12-07 16:57:07', 4),
(146, 29, 1, 3, 10, 0, 'concluida', '2024-12-07 17:10:54', 4),
(147, 21, 3, 1, 10, 0, 'concluida', '2024-12-07 17:20:02', 4),
(148, 21, 1, 3, 10, 0, 'concluida', '2024-12-07 17:31:19', 4),
(149, 20, 1, 3, 100, 0, 'concluida', '2024-12-07 17:31:55', 4),
(150, 20, 3, 1, 50, 0, 'concluida', '2024-12-07 17:35:04', 4),
(151, 20, 1, 3, 40, 0, 'concluida', '2024-12-07 17:37:44', 4),
(152, 20, 3, 1, 10, 0, 'concluida', '2024-12-07 17:41:24', 4),
(153, 28, 1, 3, 50, 0, 'concluida', '2024-12-07 17:47:48', 4),
(154, 20, 1, 3, 15, 0, 'concluida', '2024-12-07 17:49:06', 4),
(155, 20, 3, 1, 45, 0, 'concluida', '2024-12-07 17:51:27', 4),
(156, 21, 1, 3, 10, 0, 'concluida', '2024-12-07 17:53:39', 7),
(157, 28, 1, 3, 50, 0, 'concluida', '2024-12-07 18:03:09', 4),
(158, 22, 1, 3, 65, 0, 'concluida', '2024-12-07 18:09:27', 4),
(159, 22, 1, 3, 30, 0, 'concluida', '2024-12-07 18:10:28', 4),
(160, 22, 1, 3, 70, 0, 'concluida', '2024-12-07 18:15:34', 4),
(161, 26, 3, 1, 24, 0, 'concluida', '2024-12-07 18:16:38', 4),
(162, 28, 3, 1, 50, 0, 'concluida', '2024-12-07 18:18:04', 4),
(163, 21, 2, 1, 20, 0, 'concluida', '2024-12-07 18:19:05', 4),
(164, 20, 2, 3, 45, 0, 'concluida', '2024-12-07 18:19:53', 4),
(165, 20, 1, 3, 20, 0, 'concluida', '2024-12-07 18:34:13', 4),
(166, 20, 1, 3, 10, 0, 'concluida', '2024-12-07 18:37:03', 4),
(167, 22, 1, 3, 20, 0, 'concluida', '2024-12-07 19:03:12', 7),
(168, 22, 1, 3, 20, 0, 'concluida', '2024-12-07 19:05:32', 7),
(169, 20, 1, 3, 30, 0, 'concluida', '2024-12-07 19:25:38', 7),
(170, 21, 1, 3, 10, 0, 'concluida', '2024-12-07 19:25:38', 7),
(171, 22, 1, 3, 40, 0, 'concluida', '2024-12-07 19:25:38', 7),
(172, 33, 1, 3, 3, 0, 'concluida', '2024-12-07 19:36:37', 4),
(173, 20, 2, 1, 30, 0, 'concluida', '2025-03-17 03:37:24', 4),
(174, 22, 1, 3, 2, 0, 'concluida', '2025-03-17 04:00:24', 7);

-- --------------------------------------------------------

--
-- Estrutura para tabela `transferencias`
--

CREATE TABLE `transferencias` (
  `id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `tipo` enum('entrada','saida') NOT NULL,
  `data_transferencia` datetime DEFAULT current_timestamp(),
  `almoxarifado_origem` int(11) NOT NULL,
  `almoxarifado_destino` int(11) NOT NULL,
  `status` enum('Pendente','Em trânsito','Concluída','Rejeitada') DEFAULT 'Pendente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo` enum('admin','usuario') DEFAULT 'usuario',
  `estoque_id` int(11) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `permissoes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `tipo`, `estoque_id`, `criado_em`, `permissoes`) VALUES
(4, 'Admin', 'admin@example.com', '$2y$10$LSLaUzElDSPZOXjXkgTCwuevmUR7FPOQUJf/PNerkBZzxEvTvObCW', 'admin', NULL, '2024-11-29 20:58:30', '{\"cadastrar_usuario\": true, \"cadastrar_produto\": true, \"cadastrar_fornecedor\": true, \"entrada_produtos\": true, \"relatorios\": true}'),
(7, 'Lucas', 'lucasmartinsfranca@gmail.com', '$2y$10$htZdFS9XfexmMiF3vm.h6.d9RUVoewD7gUp3jR/ZHh3pYGBgW9jRS', 'usuario', 1, '2024-11-30 03:25:43', '0'),
(9, 'Wagner', 'wagner@example.com', '$2y$10$MxOTBHP4tohQsXpkCuaTE.zCWn/9Kj8u/.Kwq3oI7NcOWnPHvIify', 'usuario', 3, '2024-12-06 15:38:40', '{\"relatorios\":\"1\"}'),
(10, 'anice', 'anice@example.com', '$2y$10$SHYf.rnMSRiDQX/8WW7.7uykawvTbEb3xR6um..8ad4EbbptHhdN6', 'usuario', 2, '2024-12-07 12:27:47', '0'),
(11, 'jullia', 'julia@example.com', '$2y$10$Ut2ydhBisTkAQHXujaSrk.TpLVp.FGPszJAnXCOGsDyM1K7NH42Fq', 'usuario', 1, '2024-12-07 13:46:38', '[]'),
(12, 'gustavo', 'gustavowaltrick@gmail.com', '$2y$10$o5GB2ULFDFFKAWKeByWOCOlTeTsORYLaW7IuGcRl1vJnKlxgbCdZm', 'usuario', 1, '2024-12-07 19:09:04', '{\"cadastrar_produto\":\"1\",\"cadastrar_fornecedor\":\"1\",\"relatorios\":\"1\"}'),
(13, 'FELIPE', 'FELIPE@example.com', '$2y$10$yAd9mNeH87ARHWZeaEKbeuyOhIn8TmieFqynlWURz.KEyF9dSnen2', 'usuario', 2, '2024-12-07 19:31:15', '[]');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `almoxarifados`
--
ALTER TABLE `almoxarifados`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `estoque`
--
ALTER TABLE `estoque`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_produto_localizacao` (`produto_id`,`localizacao_id`),
  ADD KEY `localizacao_id` (`localizacao_id`),
  ADD KEY `fk_produto_id` (`produto_id`);

--
-- Índices de tabela `itens_solicitados`
--
ALTER TABLE `itens_solicitados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `solicitacao_id` (`solicitacao_id`),
  ADD KEY `produto_id` (`produto_id`);

--
-- Índices de tabela `localizacao`
--
ALTER TABLE `localizacao`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `lotes`
--
ALTER TABLE `lotes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produto_id` (`produto_id`);

--
-- Índices de tabela `movimentacoes`
--
ALTER TABLE `movimentacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produto_id` (`produto_id`),
  ADD KEY `estoque_origem_id` (`estoque_origem_id`),
  ADD KEY `estoque_destino_id` (`estoque_destino_id`);

--
-- Índices de tabela `notas_fiscais`
--
ALTER TABLE `notas_fiscais`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `permissoes_usuarios`
--
ALTER TABLE `permissoes_usuarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `produtos`
--
ALTER TABLE `produtos`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `solicitacoes`
--
ALTER TABLE `solicitacoes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produto_id` (`produto_id`),
  ADD KEY `almoxarifado_origem` (`almoxarifado_origem`),
  ADD KEY `almoxarifado_destino` (`almoxarifado_destino`);

--
-- Índices de tabela `transferencias`
--
ALTER TABLE `transferencias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `produto_id` (`produto_id`),
  ADD KEY `almoxarifado_origem` (`almoxarifado_origem`),
  ADD KEY `almoxarifado_destino` (`almoxarifado_destino`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_localizacao` (`estoque_id`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `almoxarifados`
--
ALTER TABLE `almoxarifados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `estoque`
--
ALTER TABLE `estoque`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=143;

--
-- AUTO_INCREMENT de tabela `itens_solicitados`
--
ALTER TABLE `itens_solicitados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `localizacao`
--
ALTER TABLE `localizacao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de tabela `movimentacoes`
--
ALTER TABLE `movimentacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=192;

--
-- AUTO_INCREMENT de tabela `notas_fiscais`
--
ALTER TABLE `notas_fiscais`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de tabela `permissoes_usuarios`
--
ALTER TABLE `permissoes_usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `produtos`
--
ALTER TABLE `produtos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de tabela `solicitacoes`
--
ALTER TABLE `solicitacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT de tabela `transferencias`
--
ALTER TABLE `transferencias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `estoque`
--
ALTER TABLE `estoque`
  ADD CONSTRAINT `estoque_ibfk_1` FOREIGN KEY (`localizacao_id`) REFERENCES `localizacao` (`id`),
  ADD CONSTRAINT `fk_localizacao_id` FOREIGN KEY (`localizacao_id`) REFERENCES `localizacao` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_produto_id` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `itens_solicitados`
--
ALTER TABLE `itens_solicitados`
  ADD CONSTRAINT `itens_solicitados_ibfk_1` FOREIGN KEY (`solicitacao_id`) REFERENCES `solicitacoes` (`id`),
  ADD CONSTRAINT `itens_solicitados_ibfk_2` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`);

--
-- Restrições para tabelas `lotes`
--
ALTER TABLE `lotes`
  ADD CONSTRAINT `lotes_ibfk_1` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`);

--
-- Restrições para tabelas `permissoes_usuarios`
--
ALTER TABLE `permissoes_usuarios`
  ADD CONSTRAINT `permissoes_usuarios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
