-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 30/11/2026 às 01:50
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
-- Banco de dados: `studio_tatuagem_db`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamento`
--

CREATE TABLE `agendamento` (
  `id_agendamento` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_profissional` int(11) NOT NULL,
  `id_pagamento` int(11) DEFAULT NULL,
  `data_hora` datetime NOT NULL,
  `sala_atendimento` varchar(50) NOT NULL,
  `procedimento` varchar(150) NOT NULL,
  `valor_sessao` decimal(10,2) NOT NULL,
  `status_agendamento` enum('Agendado','Concluído','Cancelado','Não Compareceu') NOT NULL DEFAULT 'Agendado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `agendamento`
--

INSERT INTO `agendamento` (`id_agendamento`, `id_cliente`, `id_profissional`, `id_pagamento`, `data_hora`, `sala_atendimento`, `procedimento`, `valor_sessao`, `status_agendamento`) VALUES
(1, 1, 1, 1, '2026-11-20 14:00:00', 'Sala 1', 'Tatuagem braço 15cm', 350.00, 'Concluído'),
(2, 2, 2, 2, '2026-11-21 10:00:00', 'Sala Piercing', 'Perfuração Septo', 120.00, 'Concluído'),
(3, 3, 3, 1, '2026-11-22 15:30:00', 'Sala 2', 'Fine Line Costela', 250.00, 'Agendado'),
(4, 4, 4, 3, '2026-11-23 11:00:00', 'Sala 3', 'Tatuagem Aquarela Perna', 450.00, 'Concluído'),
(5, 5, 5, 2, '2026-11-24 13:00:00', 'Sala 4', 'Realismo Antebraço (Sessão 1)', 600.00, 'Agendado'),
(6, 6, 6, 1, '2026-11-25 09:00:00', 'Sala 5', 'Micropigmentação Sobrancelha', 300.00, 'Cancelado'),
(7, 7, 7, 4, '2026-11-26 14:00:00', 'Sala 6', 'Fechamento Braço Oriental', 800.00, 'Agendado'),
(8, 8, 8, 1, '2026-11-27 16:00:00', 'Sala Piercing', 'Microdermal Maçã do rosto', 180.00, 'Concluído'),
(9, 9, 9, 2, '2026-11-28 10:30:00', 'Sala 1', 'Mandala Pontilhismo', 400.00, 'Agendado'),
(10, 10, 10, 1, '2026-11-29 11:00:00', 'Sala Laser', 'Remoção a laser (Sessão 2)', 200.00, 'Agendado'),
(11, 11, 3, 2, '2026-11-05 21:35:00', 'Sala 1', 'adadadada', 150.00, 'Agendado');

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamento_produto`
--

CREATE TABLE `agendamento_produto` (
  `id_agendamento_produto` int(11) NOT NULL,
  `id_agendamento` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `quantidade_utilizada` int(11) NOT NULL DEFAULT 1,
  `valor_cobrado` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `agendamento_produto`
--

INSERT INTO `agendamento_produto` (`id_agendamento_produto`, `id_agendamento`, `id_produto`, `quantidade_utilizada`, `valor_cobrado`) VALUES
(1, 1, 1, 1, 0.00),
(2, 1, 4, 2, 0.00),
(3, 1, 9, 2, 0.00),
(4, 2, 2, 1, 85.00),
(5, 2, 8, 1, 0.00),
(6, 2, 9, 2, 0.00),
(7, 3, 1, 1, 0.00),
(8, 3, 4, 1, 0.00),
(9, 4, 3, 1, 0.00),
(10, 4, 7, 1, 0.00),
(11, 4, 5, 3, 0.00),
(12, 5, 1, 2, 0.00),
(13, 5, 5, 5, 0.00),
(14, 8, 8, 1, 0.00),
(15, 8, 9, 2, 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `nome_cliente` varchar(100) NOT NULL,
  `cpf_cliente` char(11) NOT NULL,
  `email_cliente` varchar(150) DEFAULT NULL,
  `telefone_cliente` varchar(20) NOT NULL,
  `data_nascimento` date NOT NULL,
  `alergias` varchar(255) NOT NULL DEFAULT 'Nenhuma',
  `observacoes_medicas` varchar(255) NOT NULL DEFAULT 'Sem observações',
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp(),
  `instagram_cliente` varchar(80) DEFAULT 'Não informado',
  `contato_emergencia` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nome_cliente`, `cpf_cliente`, `email_cliente`, `telefone_cliente`, `data_nascimento`, `alergias`, `observacoes_medicas`, `data_cadastro`, `instagram_cliente`, `contato_emergencia`) VALUES
(1, 'Lucas Andrade', '12345678901', 'lucas.andrade@email.com', '(11) 98765-4321', '1999-05-14', 'Nenhuma', 'Sem observações', '2026-11-17 08:32:40', 'Não informado', NULL),
(2, 'Mariana Costa', '23456789012', 'mariana.costa@email.com', '(11) 97654-3210', '1994-08-22', 'Látex', 'Utilizar luvas nitrílicas', '2026-11-17 08:32:40', 'Não informado', NULL),
(3, 'Rafael Oliveira', '34567890123', 'rafael.oliveira@email.com', '(21) 96543-2109', '2003-01-30', 'Pigmento vermelho', 'Pele sensível', '2026-11-17 08:32:40', 'Não informado', NULL),
(4, 'Amanda Silva', '45678901234', 'amanda.silva@email.com', '(11) 91234-5678', '1995-12-10', 'Nenhuma', 'Sem observações', '2026-11-17 08:32:40', 'Não informado', NULL),
(5, 'Diego Martins', '56789012345', 'diego.martins@email.com', '(11) 92345-6789', '1988-07-05', 'Iodo', 'Não usar produtos com iodo', '2026-11-17 08:32:40', 'Não informado', NULL),
(6, 'Fernanda Lima', '67890123456', 'fernanda.lima@email.com', '(21) 93456-7890', '2000-03-15', 'Nenhuma', 'Propensão a queloide', '2026-11-17 08:32:40', 'Não informado', NULL),
(7, 'Carlos Eduardo', '78901234567', 'carlos.eduardo@email.com', '(11) 94567-8901', '1992-11-20', 'Nenhuma', 'Sem observações', '2026-11-17 08:32:40', 'Não informado', NULL),
(8, 'Beatriz Souza', '89012345678', 'beatriz.souza@email.com', '(11) 95678-9012', '1998-09-25', 'Nenhuma', 'Baixa pressão, oferecer bala', '2026-11-17 08:32:40', 'Não informado', NULL),
(9, 'Juliana Alves', '90123456789', 'juliana.alves@email.com', '(31) 96789-0123', '1991-04-18', 'Níquel', 'Usar apenas titânio em piercing', '2026-11-17 08:32:40', 'Não informado', NULL),
(10, 'Roberto Nunes', '01234567890', 'roberto.nunes@email.com', '(11) 97890-1234', '1985-02-28', 'Nenhuma', 'Sem observações', '2026-11-17 08:32:40', 'Não informado', NULL),
(11, 'arthur pamplona', '10093631901', 'arthurpamplonaa995@gmail.com', '(47) 99742-1332', '2009-07-15', 'Nenhuma', '[MENOR DE IDADE - 17 anos: exigir presença dos pais e documento]', '2026-11-29 21:35:22', '@turifpss', '(47) 99742-1332');

-- --------------------------------------------------------

--
-- Estrutura para tabela `estoque`
--

CREATE TABLE `estoque` (
  `id_movimentacao` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `tipo_movimentacao` enum('ENTRADA','SAIDA') NOT NULL,
  `quantidade` int(11) NOT NULL,
  `data_hora` datetime NOT NULL DEFAULT current_timestamp(),
  `observacao` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `estoque`
--

INSERT INTO `estoque` (`id_movimentacao`, `id_produto`, `tipo_movimentacao`, `quantidade`, `data_hora`, `observacao`) VALUES
(1, 1, 'ENTRADA', 10, '2026-11-17 08:32:40', 'Compra fornecedor mensal'),
(2, 2, 'ENTRADA', 15, '2026-11-17 08:32:40', 'Reposição de joias'),
(3, 3, 'ENTRADA', 12, '2026-11-17 08:32:40', 'Compra fornecedor mensal'),
(4, 4, 'ENTRADA', 150, '2026-11-17 08:32:40', 'Caixa com 150 agulhas'),
(5, 9, 'ENTRADA', 20, '2026-11-17 08:32:40', 'Caixas de luvas'),
(6, 1, 'SAIDA', 1, '2026-11-17 08:32:40', 'Uso em sessão'),
(7, 4, 'SAIDA', 2, '2026-11-17 08:32:40', 'Uso em sessão'),
(8, 2, 'SAIDA', 1, '2026-11-17 08:32:40', 'Venda e aplicação de piercing'),
(9, 8, 'SAIDA', 1, '2026-11-17 08:32:40', 'Uso em sessão de piercing'),
(10, 9, 'SAIDA', 4, '2026-11-17 08:32:40', 'Uso diário estúdio');

-- --------------------------------------------------------

--
-- Estrutura para tabela `pagamento`
--

CREATE TABLE `pagamento` (
  `id_pagamento` int(11) NOT NULL,
  `forma_pagamento` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `pagamento`
--

INSERT INTO `pagamento` (`id_pagamento`, `forma_pagamento`) VALUES
(2, 'Cartão de Crédito'),
(3, 'Cartão de Débito'),
(4, 'Dinheiro'),
(1, 'PIX'),
(5, 'Transferência Bancária');

-- --------------------------------------------------------

--
-- Estrutura para tabela `produto`
--

CREATE TABLE `produto` (
  `id_produto` int(11) NOT NULL,
  `nome_produto` varchar(100) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `categoria` enum('Tinta','Joia/Piercing','Descartável','Pós-Tattoo') NOT NULL,
  `preco_unitario` decimal(10,2) NOT NULL,
  `quantidade_estoque` int(11) NOT NULL DEFAULT 0,
  `estoque_minimo` int(11) NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `produto`
--

INSERT INTO `produto` (`id_produto`, `nome_produto`, `marca`, `categoria`, `preco_unitario`, `quantidade_estoque`, `estoque_minimo`) VALUES
(1, 'Tinta Preto Tribal 30ml', 'Electric Ink', 'Tinta', 65.00, 10, 3),
(2, 'Brinco Argola Segmentada Titânio 8mm', 'Titanium Joias', 'Joia/Piercing', 85.00, 15, 5),
(3, 'Tinta Azul Royal 30ml', 'Easy Glow', 'Tinta', 68.50, 12, 3),
(4, 'Agulha Traço 07RL', 'White Head', 'Descartável', 2.50, 150, 50),
(5, 'Agulha Pintura 11MG', 'White Head', 'Descartável', 3.00, 100, 30),
(6, 'Pomada Cicatrizante 20g', 'Mboah', 'Pós-Tattoo', 25.00, 30, 10),
(7, 'Tinta Vermelho Bombeiro 30ml', 'Viper Ink', 'Tinta', 60.00, 8, 3),
(8, 'Cateter 16G', 'Descarpack', 'Descartável', 1.50, 200, 50),
(9, 'Luva Nitrílica Preta M', 'Supermax', 'Descartável', 45.00, 20, 5),
(10, 'Sabão Antisséptico 1L', 'Amazon', 'Descartável', 35.00, 5, 2);

-- --------------------------------------------------------

--
-- Estrutura para tabela `profissional`
--

CREATE TABLE `profissional` (
  `id_profissional` int(11) NOT NULL,
  `nome_profissional` varchar(100) NOT NULL,
  `especialidade` varchar(100) NOT NULL,
  `sala_padrao` varchar(50) NOT NULL DEFAULT 'Sala 1',
  `telefone_profissional` varchar(20) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `profissional`
--

INSERT INTO `profissional` (`id_profissional`, `nome_profissional`, `especialidade`, `sala_padrao`, `telefone_profissional`, `ativo`) VALUES
(1, 'Thiago Mendes', 'Tatuagem Blackwork e Old School', 'Sala 1', '(11) 99111-2233', 1),
(2, 'Carla Nogueira', 'Body Piercing', 'Sala Piercing', '(11) 99222-3344', 1),
(3, 'Bruno Rocha', 'Tatuagem Fine Line', 'Sala 2', '(11) 99333-4455', 1),
(4, 'Aline Farias', 'Tatuagem Aquarela', 'Sala 3', '(11) 99444-5566', 1),
(5, 'Marcos Silva', 'Tatuagem Realismo', 'Sala 4', '(11) 99555-6677', 1),
(6, 'Daniela Paz', 'Micropigmentação', 'Sala 5', '(11) 99666-7788', 1),
(7, 'Ricardo Gomes', 'Tatuagem Oriental', 'Sala 6', '(21) 99777-8899', 1),
(8, 'Sofia Mendes', 'Body Piercing e Microdermal', 'Sala Piercing', '(11) 99888-9900', 1),
(9, 'Igor Santos', 'Tatuagem Pontilhismo', 'Sala 1', '(11) 99999-0011', 1),
(10, 'Letícia Braga', 'Remoção a Laser', 'Sala Laser', '(11) 90000-1122', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nivel` enum('Admin','Recepcao','Profissional','Cliente') NOT NULL DEFAULT 'Cliente',
  `id_cliente` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nome`, `email`, `senha`, `nivel`, `id_cliente`) VALUES
(2, 'Admin Estúdio', 'admin@studio.com', '$2y$10$vBPlTFS91Ed2K9LV13O99OP42YPe8//rD82iUt4MOzwyAVvngi3ta', 'Admin', NULL),
(3, 'arthur pamplona', 'arthurpamplonaa995@gmail.com', '$2y$10$7/XkEiRV94WHHWYWjedptuenSi.Ac1eQwMmwwbW.5oKCTqzJuo.uO', 'Cliente', 11),
(4, 'Administrador', 'admin@versosobrepele.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', NULL);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agendamento`
--
ALTER TABLE `agendamento`
  ADD PRIMARY KEY (`id_agendamento`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_profissional` (`id_profissional`),
  ADD KEY `id_pagamento` (`id_pagamento`);

--
-- Índices de tabela `agendamento_produto`
--
ALTER TABLE `agendamento_produto`
  ADD PRIMARY KEY (`id_agendamento_produto`),
  ADD KEY `id_agendamento` (`id_agendamento`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `cpf_cliente` (`cpf_cliente`),
  ADD UNIQUE KEY `email_cliente` (`email_cliente`);

--
-- Índices de tabela `estoque`
--
ALTER TABLE `estoque`
  ADD PRIMARY KEY (`id_movimentacao`),
  ADD KEY `id_produto` (`id_produto`);

--
-- Índices de tabela `pagamento`
--
ALTER TABLE `pagamento`
  ADD PRIMARY KEY (`id_pagamento`),
  ADD UNIQUE KEY `forma_pagamento` (`forma_pagamento`);

--
-- Índices de tabela `produto`
--
ALTER TABLE `produto`
  ADD PRIMARY KEY (`id_produto`);

--
-- Índices de tabela `profissional`
--
ALTER TABLE `profissional`
  ADD PRIMARY KEY (`id_profissional`);

--
-- Índices de tabela `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_usuario_cliente` (`id_cliente`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamento`
--
ALTER TABLE `agendamento`
  MODIFY `id_agendamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `agendamento_produto`
--
ALTER TABLE `agendamento_produto`
  MODIFY `id_agendamento_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de tabela `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `estoque`
--
ALTER TABLE `estoque`
  MODIFY `id_movimentacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `pagamento`
--
ALTER TABLE `pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `produto`
--
ALTER TABLE `produto`
  MODIFY `id_produto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `profissional`
--
ALTER TABLE `profissional`
  MODIFY `id_profissional` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agendamento`
--
ALTER TABLE `agendamento`
  ADD CONSTRAINT `agendamento_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `agendamento_ibfk_2` FOREIGN KEY (`id_profissional`) REFERENCES `profissional` (`id_profissional`),
  ADD CONSTRAINT `agendamento_ibfk_3` FOREIGN KEY (`id_pagamento`) REFERENCES `pagamento` (`id_pagamento`);

--
-- Restrições para tabelas `agendamento_produto`
--
ALTER TABLE `agendamento_produto`
  ADD CONSTRAINT `agendamento_produto_ibfk_1` FOREIGN KEY (`id_agendamento`) REFERENCES `agendamento` (`id_agendamento`) ON DELETE CASCADE,
  ADD CONSTRAINT `agendamento_produto_ibfk_2` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);

--
-- Restrições para tabelas `estoque`
--
ALTER TABLE `estoque`
  ADD CONSTRAINT `estoque_ibfk_1` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`);

--
-- Restrições para tabelas `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
