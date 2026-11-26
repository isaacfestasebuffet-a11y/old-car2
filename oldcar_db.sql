-- ============================================================
-- OLD CAR - Carros antigos e clássicos
-- Banco de dados: `old-car`  (MySQL/MariaDB - XAMPP / phpMyAdmin)
--
-- Como importar: abra o phpMyAdmin > Importar > escolha este arquivo > Executar.
-- O script cria o banco `old-car` do zero (apaga as tabelas antigas, se existirem).
--
-- Conteúdo:
--   * 4 categorias (Coupés, Sedãs, Caminhonetes, Furgões)
--   * 40 veículos (10 por categoria), cada um com 3 fotos
--     (fotos livres da Wikimedia Commons, com autor e licença gravados em `carro_fotos`)
--   * administrador: oldcaradmin@gmail.com  (senha guardada só como hash bcrypt)
--   * um cliente de demonstração com um interesse e uma conversa de exemplo
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-03:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `old-car` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `old-car`;

DROP TABLE IF EXISTS `mensagens`, `alertas`, `vendas`, `interesses`, `clientes`, `estoque`,
  `carro_fotos`, `carros`, `categoria`, `usuario`,
  `itens_nota_fiscal`, `nota_fiscal`, `pagamentos`, `cartoes`;

SET FOREIGN_KEY_CHECKS = 1;
START TRANSACTION;

-- ------------------------------------------------------------
-- Usuários do sistema (clientes do site e administradores)
-- ------------------------------------------------------------
CREATE TABLE `usuario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `perfil` enum('admin','usuario') NOT NULL DEFAULT 'usuario',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Categorias de veículos
-- ------------------------------------------------------------
CREATE TABLE `categoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `slug` varchar(40) DEFAULT NULL,
  `descricao` varchar(160) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Veículos (`imagem` guarda a foto de capa; as 3 fotos ficam em `carro_fotos`)
-- ------------------------------------------------------------
CREATE TABLE `carros` (
  `id_carro` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `sku` varchar(30) NOT NULL,
  `marca` varchar(30) NOT NULL,
  `modelo` varchar(40) NOT NULL,
  `ano` smallint(4) NOT NULL,
  `cor` varchar(30) DEFAULT NULL,
  `combustivel` varchar(20) DEFAULT NULL,
  `cambio` varchar(20) DEFAULT NULL,
  `km` int(11) DEFAULT NULL,
  `motor` varchar(60) DEFAULT NULL,
  `potencia_cv` smallint(6) DEFAULT NULL,
  `portas` tinyint(4) DEFAULT NULL,
  `origem` enum('Nacional','Importado') DEFAULT NULL,
  `n_chassi` varchar(17) DEFAULT NULL,
  `preco` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descricao` text DEFAULT NULL,
  `imagem` varchar(500) DEFAULT NULL,
  `destaque` tinyint(1) NOT NULL DEFAULT 0,
  `id_categoria` int(11) DEFAULT NULL,
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_carro`),
  UNIQUE KEY `sku` (`sku`),
  UNIQUE KEY `n_chassi` (`n_chassi`),
  KEY `id_categoria` (`id_categoria`),
  KEY `idx_carros_marca` (`marca`),
  KEY `idx_carros_preco` (`preco`),
  CONSTRAINT `carros_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Fotos dos veículos (até 3 por carro, em ordem). `credito` e `fonte_url`
-- registram autor e licença de cada foto, como as licenças livres exigem.
-- ------------------------------------------------------------
CREATE TABLE `carro_fotos` (
  `id_foto` int(11) NOT NULL AUTO_INCREMENT,
  `id_carro` int(11) NOT NULL,
  `url` varchar(500) NOT NULL,
  `credito` varchar(160) DEFAULT NULL,
  `fonte_url` varchar(500) DEFAULT NULL,
  `ordem` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_foto`),
  KEY `idx_fotos_carro` (`id_carro`,`ordem`),
  CONSTRAINT `carro_fotos_ibfk_1` FOREIGN KEY (`id_carro`) REFERENCES `carros` (`id_carro`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Estoque: entrada (compra) e saída (venda) de cada veículo
-- ------------------------------------------------------------
CREATE TABLE `estoque` (
  `id_estoque` int(11) NOT NULL AUTO_INCREMENT,
  `id_carro` int(11) NOT NULL,
  `status_veiculo` enum('disponivel','vendido','reservado') NOT NULL DEFAULT 'disponivel',
  `preco_compra` decimal(12,2) DEFAULT NULL,
  `preco_venda` decimal(12,2) DEFAULT NULL,
  `data_entrada` date DEFAULT NULL,
  `data_saida` date DEFAULT NULL,
  PRIMARY KEY (`id_estoque`),
  KEY `id_carro` (`id_carro`),
  KEY `idx_estoque_status` (`status_veiculo`),
  CONSTRAINT `estoque_ibfk_1` FOREIGN KEY (`id_carro`) REFERENCES `carros` (`id_carro`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Clientes (cadastro da equipe; atualizado sozinho quando alguém clica em "Tenho interesse")
-- ------------------------------------------------------------
CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `endereco` varchar(150) DEFAULT NULL,
  `celular` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `id_carro_interesse` int(11) DEFAULT NULL,
  `status` enum('novo','em_negociacao','comprou','perdido') NOT NULL DEFAULT 'novo',
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_cliente`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `idx_clientes_email` (`email`),
  KEY `id_carro_interesse` (`id_carro_interesse`),
  KEY `idx_clientes_status` (`status`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`id_carro_interesse`) REFERENCES `carros` (`id_carro`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Interesses: o cliente clica em "Tenho interesse" e a negociação começa por aqui
-- ------------------------------------------------------------
CREATE TABLE `interesses` (
  `id_interesse` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_carro` int(11) NOT NULL,
  `data_interesse` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('interesse','negociacao','vendido','cancelado') NOT NULL DEFAULT 'interesse',
  PRIMARY KEY (`id_interesse`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_carro` (`id_carro`),
  KEY `idx_interesses_status` (`status`),
  CONSTRAINT `interesses_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`) ON DELETE CASCADE,
  CONSTRAINT `interesses_ibfk_2` FOREIGN KEY (`id_carro`) REFERENCES `carros` (`id_carro`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Bate-papo entre cliente e vendedor (uma conversa por interesse)
-- ------------------------------------------------------------
CREATE TABLE `mensagens` (
  `id_mensagem` int(11) NOT NULL AUTO_INCREMENT,
  `id_interesse` int(11) NOT NULL,
  `remetente` enum('usuario','admin') NOT NULL,
  `id_autor` int(11) NOT NULL,
  `texto` text NOT NULL,
  `data_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_mensagem`),
  KEY `idx_msg_interesse` (`id_interesse`,`id_mensagem`),
  KEY `idx_msg_lida` (`remetente`,`lida`),
  CONSTRAINT `mensagens_ibfk_1` FOREIGN KEY (`id_interesse`) REFERENCES `interesses` (`id_interesse`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Vendas
-- ------------------------------------------------------------
CREATE TABLE `vendas` (
  `id_venda` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_carro` int(11) NOT NULL,
  `valor` decimal(12,2) DEFAULT NULL,
  `data_venda` date DEFAULT NULL,
  `status` enum('concluida','cancelada') NOT NULL DEFAULT 'concluida',
  PRIMARY KEY (`id_venda`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_carro` (`id_carro`),
  KEY `idx_vendas_data` (`data_venda`),
  CONSTRAINT `vendas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id`),
  CONSTRAINT `vendas_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  CONSTRAINT `vendas_ibfk_3` FOREIGN KEY (`id_carro`) REFERENCES `carros` (`id_carro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Alertas: "me avise quando chegar um clássico desta categoria"
-- ------------------------------------------------------------
CREATE TABLE `alertas` (
  `id_alerta` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(120) NOT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_alerta`),
  KEY `idx_alertas_email` (`email`),
  KEY `id_categoria` (`id_categoria`),
  CONSTRAINT `alertas_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Dados
-- ------------------------------------------------------------

INSERT INTO `usuario` (`id`, `nome`, `email`, `senha`, `perfil`, `ativo`, `data_cadastro`) VALUES
(1, 'Administrador OLD CAR', 'oldcaradmin@gmail.com', '$2y$12$hL4OM011pj0rPbW8qZSoVOF46OCYa.4s7ZCQO6fE/ngQVA7GSlneC', 'admin', 1, '2026-07-01 09:00:00'),
(2, 'Cliente Demonstração', 'cliente.demo@oldcar.com.br', '$2y$12$iUCzwvntRvglegsf.qH8.ug/qaBuL8Q919kfDx7mODek8cVOyuFZm', 'usuario', 1, '2026-11-07 18:20:00');

INSERT INTO `categoria` (`id`, `nome`, `slug`, `descricao`, `ativo`) VALUES
(1, 'Coupés', 'coupe', 'Duas portas, linhas baixas e esportividade de época.', 1),
(2, 'Sedãs', 'seda', 'Conforto e espaço para a família rodar no fim de semana.', 1),
(3, 'Caminhonetes', 'caminhonete', 'Picapes de trabalho que viraram peças de coleção.', 1),
(4, 'Furgões', 'furgao', 'Kombis e vans clássicas para o negócio ou para a estrada.', 1);

INSERT INTO `carros` (`id_carro`, `nome`, `sku`, `marca`, `modelo`, `ano`, `cor`, `combustivel`, `cambio`, `km`, `motor`, `potencia_cv`, `portas`, `origem`, `n_chassi`, `preco`, `descricao`, `imagem`, `destaque`, `id_categoria`, `data_cadastro`) VALUES
(1, 'Ford Mustang GT Fastback', 'OC-0001', 'Ford', 'Mustang GT Fastback', 1967, 'Grafite', 'Gasolina', 'Manual', 86400, 'V8 4.7 (289)', 225, 2, 'Importado', NULL, 520000.00, 'Em 1967 o Mustang ganhou carroceria mais larga para receber motores maiores, e a versão Fastback, com o teto descendo direto até a traseira, virou a mais desejada da primeira geração. O pacote GT trazia faróis de neblina na grade, freios a disco na frente e escapamento duplo.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/44/1967_Ford_Mustang_GT_Fastback_%2823158324064%29.jpg/1280px-1967_Ford_Mustang_GT_Fastback_%2823158324064%29.jpg', 1, 1, '2026-10-06 10:00:00'),
(2, 'Chevrolet Camaro SS', 'OC-0002', 'Chevrolet', 'Camaro SS', 1969, 'Preto', 'Gasolina', 'Manual', 58200, 'V8 5.7 (350)', 300, 2, 'Importado', NULL, 610000.00, 'O ano de 1969 fechou a primeira geração do Camaro com o desenho mais marcante dela: laterais mais retas, grade funda e faróis embutidos. O pacote SS reunia o V8 350, capô com tomadas de ar e suspensão reforçada.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e2/1969_Chevrolet_Camaro_SS_%2824539036841%29.jpg/1280px-1969_Chevrolet_Camaro_SS_%2824539036841%29.jpg', 1, 1, '2026-08-29 10:00:00'),
(3, 'Dodge Charger Daytona', 'OC-0003', 'Dodge', 'Charger Daytona', 1969, 'Verde', 'Gasolina', 'Automático', 41300, 'V8 7.2 (440 Magnum)', 375, 2, 'Importado', NULL, 1890000.00, 'Feito para vencer nas pistas ovais da NASCAR, o Daytona tem bico aerodinâmico de chapa e uma asa traseira altíssima. Foram cerca de 500 unidades em 1969, o que faz dele um dos muscle cars mais raros e valiosos do mundo.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a1/1969_Dodge_Charger_Daytona_%2817007862511%29.jpg/1280px-1969_Dodge_Charger_Daytona_%2817007862511%29.jpg', 1, 1, '2026-07-18 10:00:00'),
(4, 'Ford Maverick GT', 'OC-0004', 'Ford', 'Maverick GT', 1974, 'Azul', 'Gasolina', 'Manual', 79500, 'V8 4.9 (302)', 197, 2, 'Nacional', NULL, 210000.00, 'Fabricado em São Bernardo do Campo a partir de 1973, o Maverick GT foi a resposta da Ford aos esportivos nacionais da época. Traz o V8 302, câmbio de quatro marchas no assoalho, faixas pretas no capô e conta-giros no painel.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%281%29.jpg/1280px-AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%281%29.jpg', 1, 1, '2026-10-20 10:00:00'),
(5, 'Chevrolet Corvette Sting Ray Split-Window', 'OC-0005', 'Chevrolet', 'Corvette Sting Ray', 1963, 'Vermelho', 'Gasolina', 'Manual', 52800, 'V8 5.4 (327)', 300, 2, 'Importado', NULL, 1450000.00, 'O ano de 1963 é o único com o vidro traseiro dividido ao meio, detalhe que a Chevrolet tirou no ano seguinte por atrapalhar a visibilidade. É a estreia da segunda geração do Corvette, a primeira com faróis escamoteáveis e suspensão traseira independente.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_001.jpg/1280px-Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_001.jpg', 1, 1, '2026-09-10 10:00:00'),
(6, 'Volkswagen Karmann-Ghia 1200', 'OC-0006', 'Volkswagen', 'Karmann-Ghia 1200', 1962, 'Vermelho', 'Gasolina', 'Manual', 98100, 'Boxer 1.2 a ar', 34, 2, 'Importado', NULL, 165000.00, 'Desenhado pelo estúdio Ghia e carrocerado quase à mão pela Karmann, o cupê usa a mecânica do Fusca embaixo de uma carroceria baixa e elegante. O 1200 é a versão mais pura do modelo, que também foi fabricado no Brasil de 1962 a 1975.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/38/Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513030%29.jpg/1280px-Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513030%29.jpg', 0, 1, '2026-08-02 10:00:00'),
(7, 'Porsche 911 Carrera RS 2.7', 'OC-0007', 'Porsche', '911 Carrera RS', 1973, 'Azul', 'Gasolina', 'Manual', 61200, 'Boxer 6 cilindros 2.7', 210, 2, 'Importado', NULL, 2950000.00, 'Criado para homologar o 911 nas corridas, o Carrera RS é mais leve que os outros 911, com chapas mais finas e o aerofólio traseiro em formato de rabo de pato. O seis cilindros de 2.7 litros rende 210 cv, e o RS é hoje um dos Porsche clássicos mais procurados.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7f/1973_Porsche_911_Carrera_RS_%2820188%29.jpg/1280px-1973_Porsche_911_Carrera_RS_%2820188%29.jpg', 1, 1, '2026-11-03 10:00:00'),
(8, 'Alfa Romeo Giulia Sprint GT', 'OC-0008', 'Alfa Romeo', 'Giulia Sprint GT 1600', 1965, 'Azul-escuro', 'Gasolina', 'Manual', 88700, '4 cilindros 1.6 duplo comando', 106, 2, 'Importado', NULL, 420000.00, 'Desenhado por Giorgetto Giugiaro na Bertone, o Sprint GT é o cupê 2+2 da família Giulia, apelidado de "scalino" pelo degrau na ponta do capô. O motor de 1.6 litro com duplo comando e o câmbio de cinco marchas eram raros para a época.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f9/1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_01.jpg/1280px-1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_01.jpg', 0, 1, '2026-09-24 10:00:00'),
(9, 'Jaguar E-Type V12 Coupé', 'OC-0009', 'Jaguar', 'E-Type Série 3', 1971, 'Cinza', 'Gasolina', 'Manual', 73400, 'V12 5.3', 272, 2, 'Importado', NULL, 1250000.00, 'A Série 3 do E-Type estreou o V12 de 5.3 litros da Jaguar, com grade cromada maior e para-lamas alargados. O capô comprido e as linhas fluidas continuam as mesmas que fizeram do E-Type um dos carros mais bonitos já feitos.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4c/Jaguar_E_Type_V12_%281971%29_%2817415619693%29.jpg/1280px-Jaguar_E_Type_V12_%281971%29_%2817415619693%29.jpg', 0, 1, '2026-08-15 10:00:00'),
(10, 'Volkswagen SP2', 'OC-0010', 'Volkswagen', 'SP2', 1973, 'Amarelo', 'Gasolina', 'Manual', 67400, 'Boxer 1.7 a ar', 75, 2, 'Nacional', NULL, 185000.00, 'Projetado e fabricado no Brasil pela Volkswagen entre 1972 e 1976, o SP2 é lembrado como um dos carros nacionais mais bonitos. Usa um motor boxer 1.7 refrigerado a ar e teve pouco mais de 10 mil unidades produzidas.', 'https://upload.wikimedia.org/wikipedia/commons/9/98/VW-SP2_rechts_vorn_Brunswyk_%282012%29.JPG', 1, 1, '2026-07-04 10:00:00'),
(11, 'Volkswagen Fusca 1300', 'OC-0011', 'Volkswagen', 'Fusca 1300', 1970, 'Vermelho', 'Gasolina', 'Manual', 112600, 'Boxer 1.3 a ar', 46, 2, 'Nacional', NULL, 65000.00, 'O Fusca foi o carro mais vendido do Brasil por décadas e é a porta de entrada mais comum para quem começa uma coleção. O motor boxer refrigerado a ar é simples de manter e as peças são fáceis de encontrar.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/46/Red_Volkswagen_Beetle_three-quarter_front_view.jpg/1280px-Red_Volkswagen_Beetle_three-quarter_front_view.jpg', 1, 2, '2026-10-06 10:00:00'),
(12, 'Chevrolet Opala Comodoro SL', 'OC-0012', 'Chevrolet', 'Opala Comodoro SL', 1987, 'Prata', 'Gasolina', 'Manual', 94800, '6 cilindros 4.1', 121, 4, 'Nacional', NULL, 92000.00, 'O Opala foi o primeiro carro de passeio fabricado pela Chevrolet no Brasil e ficou em produção de 1968 a 1992. O Comodoro SL é a versão de acabamento intermediário da linha 1988, com o seis cilindros de 4.1 litros, muito torque e rodar macio.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Chevrolet_Opala_Comodoro_SL_1987_01.jpg/1280px-Chevrolet_Opala_Comodoro_SL_1987_01.jpg', 0, 2, '2026-08-29 10:00:00'),
(13, 'Ford Galaxie LTD', 'OC-0013', 'Ford', 'Galaxie LTD', 1967, 'Cinza', 'Gasolina', 'Automático', 88700, 'V8 6.4 (390)', 275, 4, 'Importado', NULL, 260000.00, 'O LTD era o Galaxie mais luxuoso da Ford americana, com bancos melhores, isolamento acústico extra e detalhes de madeira no painel. O mesmo modelo deu origem ao Galaxie nacional, o primeiro carro de luxo fabricado no Brasil, a partir de 1967.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/1967_Ford_Galaxie_LTD_%286049035330%29.jpg/1280px-1967_Ford_Galaxie_LTD_%286049035330%29.jpg', 0, 2, '2026-07-18 10:00:00'),
(14, 'Mercedes-Benz 280 S', 'OC-0014', 'Mercedes-Benz', '280 S (W108)', 1970, 'Azul-claro', 'Gasolina', 'Automático', 121000, '6 cilindros 2.8', 140, 4, 'Importado', NULL, 245000.00, 'O W108 foi o sedã de topo da Mercedes entre 1965 e 1972 e é considerado o antecessor direto da Classe S. O 280 S usa o seis cilindros de 2.8 litros e mantém a construção robusta que fez a fama da marca.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d5/Mercedes-Benz_W108_280S_Light_Blue_%281%29.jpg/1280px-Mercedes-Benz_W108_280S_Light_Blue_%281%29.jpg', 0, 2, '2026-10-20 10:00:00'),
(15, 'Chevrolet Bel Air', 'OC-0015', 'Chevrolet', 'Bel Air', 1957, 'Turquesa', 'Gasolina', 'Automático', 68500, 'V8 4.6 (283)', 185, NULL, 'Importado', NULL, 380000.00, 'O Bel Air 1957 virou o símbolo dos anos dourados americanos, com rabo de peixe, muito cromo e o V8 283. Foi também um dos primeiros carros de série a oferecer injeção de combustível como opcional.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/52/1957_Chevrolet_Bel_Air_%2820117194871%29.jpg/1280px-1957_Chevrolet_Bel_Air_%2820117194871%29.jpg', 1, 2, '2026-09-10 10:00:00'),
(16, 'Mercedes-Benz 220 SE Ponton', 'OC-0016', 'Mercedes-Benz', '220 SE (W128)', 1959, 'Azul', 'Gasolina', 'Manual', 97300, '6 cilindros 2.2 com injeção', 115, 4, 'Importado', NULL, 230000.00, 'Chamado de Ponton pela carroceria arredondada que incorpora os para-lamas, o 220 SE foi um dos primeiros sedãs de série com injeção de combustível. Monobloco, seis cilindros e câmbio de quatro marchas na coluna.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/45/Blue_Mercedes-Benz_220S_three-quarter_front_view.jpg/1280px-Blue_Mercedes-Benz_220S_three-quarter_front_view.jpg', 0, 2, '2026-08-02 10:00:00'),
(17, 'Chevrolet Impala Hardtop Sedan', 'OC-0017', 'Chevrolet', 'Impala', 1960, 'Azul', 'Gasolina', 'Automático', 77100, 'V8 4.6 (283)', 170, 4, 'Importado', NULL, 290000.00, 'O Impala 1960 tem as lanternas triplas redondas e as barbatanas horizontais que marcaram a virada da década. A carroceria hardtop sedan tem quatro portas sem coluna central, e o conjunto vem com o V8 283 e câmbio automático Powerglide.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0d/1960_Chevrolet_Impala_hardtop_sedan_%287026249193%29.jpg/1280px-1960_Chevrolet_Impala_hardtop_sedan_%287026249193%29.jpg', 0, 2, '2026-11-03 10:00:00'),
(18, 'Volvo Amazon 122S', 'OC-0018', 'Volvo', 'Amazon 122S', 1966, 'Azul-claro', 'Gasolina', 'Manual', 104200, '4 cilindros 1.8 (B18)', 95, NULL, 'Importado', NULL, 135000.00, 'O Amazon foi o carro que levou a Volvo para fora da Suécia, com linhas inspiradas nos carros americanos dos anos 50. Também foi um dos primeiros carros de série com cinto de segurança de três pontos nos bancos dianteiros, uma invenção da própria Volvo.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/Blue_Volvo_Amazon_three-quarter_front_view.jpg/1280px-Blue_Volvo_Amazon_three-quarter_front_view.jpg', 0, 2, '2026-09-24 10:00:00'),
(19, 'Cadillac Sedan de Ville', 'OC-0019', 'Cadillac', 'Sedan de Ville', 1959, 'Preto', 'Gasolina', 'Automático', 82600, 'V8 6.4 (390)', 325, 4, 'Importado', NULL, 690000.00, 'O Cadillac 1959 tem as barbatanas traseiras mais altas já feitas, com lanternas duplas em formato de bala. O Sedan de Ville é a versão de quatro portas, com o V8 390, câmbio automático Hydra-Matic e direção e freios assistidos.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0c/Cadillac_de_Ville_Sedan%2C_1959_%286980067262%29.jpg/1280px-Cadillac_de_Ville_Sedan%2C_1959_%286980067262%29.jpg', 1, 2, '2026-08-15 10:00:00'),
(20, 'Simca Vedette Chambord', 'OC-0020', 'Simca', 'Vedette Chambord', 1959, 'Dois tons', 'Gasolina', 'Manual', 83100, 'V8 2.4 (Aquilon)', 84, 4, 'Importado', NULL, 98000.00, 'Herdeiro do projeto Ford Vedette, o Chambord tem um V8 de 2.4 litros, coisa rara num carro francês dos anos 50. O mesmo modelo foi fabricado no Brasil pela Simca entre 1959 e 1967, com pintura em dois tons e muito cromo.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Simca_Vedette_Chambord_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg/1280px-Simca_Vedette_Chambord_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg', 0, 2, '2026-07-04 10:00:00'),
(21, 'Chevrolet Apache 31', 'OC-0021', 'Chevrolet', 'Apache 31', 1959, 'Amarelo', 'Gasolina', 'Manual', 118300, '6 cilindros 3.9 (235)', 135, 2, 'Importado', NULL, 195000.00, 'A linha Apache estreou em 1958 com faróis duplos, capô largo e para-brisa envolvente. O modelo 31 é a picape de meia tonelada, com o seis cilindros 235 e caçamba de aço.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/90/Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up.jpg/1280px-Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up.jpg', 1, 3, '2026-10-06 10:00:00'),
(22, 'Ford F-100 Custom', 'OC-0022', 'Ford', 'F-100', 1956, 'Vermelho', 'Gasolina', 'Manual', 89600, 'V8 4.5 (272 Y-block)', 167, 2, 'Importado', NULL, 240000.00, 'O ano de 1956 é o preferido da segunda geração da F-100, pelo para-brisa envolvente e pela grade simples. Este exemplar recebeu acabamento custom, com pintura vermelha brilhante, e é tratado como peça de coleção.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/fa/1956_Ford_F-100_Pickup_Truck_Custom_%2851838643573%29.jpg/1280px-1956_Ford_F-100_Pickup_Truck_Custom_%2851838643573%29.jpg', 1, 3, '2026-08-29 10:00:00'),
(23, 'Chevrolet 3100', 'OC-0023', 'Chevrolet', '3100', 1954, 'Turquesa', 'Gasolina', 'Manual', 97200, '6 cilindros 3.9 (235)', 112, 2, 'Importado', NULL, 175000.00, 'Da linha Advance Design, a 3100 foi a picape mais vendida dos Estados Unidos no pós-guerra. O ano de 1954 trouxe para-brisa inteiriço, grade nova e o seis cilindros 235 com mais potência.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/37/Chevrolet_3100_Pickup_Truck_1954_%2801%29.jpg/1280px-Chevrolet_3100_Pickup_Truck_1954_%2801%29.jpg', 0, 3, '2026-07-18 10:00:00'),
(24, 'Dodge Power Wagon', 'OC-0024', 'Dodge', 'Power Wagon', 1946, 'Vermelho', 'Gasolina', 'Manual', 64100, '6 cilindros 3.8 (230)', 94, 2, 'Importado', NULL, 320000.00, 'Derivado dos caminhões militares da Segunda Guerra, o Power Wagon foi a primeira picape 4x4 de série vendida a civis nos Estados Unidos, a partir de 1946. Chassi pesado, tração integral e câmbio com reduzida.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Dodge_Power_Wagon_%40_Kenly_95-2.jpg/1280px-Dodge_Power_Wagon_%40_Kenly_95-2.jpg', 1, 3, '2026-10-20 10:00:00'),
(25, 'Volkswagen Kombi Pick-up', 'OC-0025', 'Volkswagen', 'Kombi Pick-up (T1)', 1962, 'Cinza', 'Gasolina', 'Manual', 91500, 'Boxer 1.2 a ar', 34, 2, 'Importado', NULL, 165000.00, 'A versão picape da Kombi de primeira geração tem caçamba plana com laterais que abaixam e um compartimento fechado sob a caçamba, entre os eixos. Mecânica do Fusca, motor atrás e muita personalidade.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/1962_Volkswagen_Type_2_2-door_utility_%2827439442182%29.jpg/1280px-1962_Volkswagen_Type_2_2-door_utility_%2827439442182%29.jpg', 0, 3, '2026-09-10 10:00:00'),
(26, 'Datsun 620', 'OC-0026', 'Datsun', '620', 1978, 'Vermelho', 'Gasolina', 'Manual', 126900, '4 cilindros 1.6', 85, 2, 'Importado', NULL, 78000.00, 'A linha 620, lançada em 1972, consolidou a fama das picapes japonesas pela mecânica simples e muito durável. Cabine compacta, caçamba de aço e consumo baixo para a época.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/06/Datsun_620_in_Thailand_01.jpg/1280px-Datsun_620_in_Thailand_01.jpg', 0, 3, '2026-08-02 10:00:00'),
(27, 'Willys Jeep Pick-up', 'OC-0027', 'Willys', 'Jeep Pick-up', 1960, 'Vermelho', 'Gasolina', 'Manual', 108300, '4 cilindros 2.2 (Hurricane)', 75, 2, 'Importado', NULL, 145000.00, 'Derivada do Jeep, a picape Willys foi feita de 1947 a 1965, com tração 4x4 opcional e carroceria toda de aço. No Brasil ela ganhou produção própria e, mais tarde, virou a Ford F-75.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c0/Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up.jpg/1280px-Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up.jpg', 0, 3, '2026-11-03 10:00:00'),
(28, 'Chevrolet El Camino', 'OC-0028', 'Chevrolet', 'El Camino', 1959, 'Turquesa', 'Gasolina', 'Automático', 73800, 'V8 4.6 (283)', 185, 2, 'Importado', NULL, 330000.00, 'A Chevrolet lançou o El Camino em 1959 para enfrentar o Ford Ranchero, usando a carroceria do Bel Air com uma caçamba no lugar do porta-malas. A primeira geração durou só dois anos e tem as barbatanas horizontais típicas da época.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/55/Chevrolet_El_Camino_%281959%29_%2832899517922%29.jpg/1280px-Chevrolet_El_Camino_%281959%29_%2832899517922%29.jpg', 1, 3, '2026-09-24 10:00:00'),
(29, 'Ford Ranchero', 'OC-0029', 'Ford', 'Custom Ranchero', 1957, 'Azul', 'Gasolina', 'Manual', 82400, 'V8 4.8 (292)', 212, 2, 'Importado', NULL, 210000.00, 'O Ranchero de 1957 foi o primeiro carro de passeio americano do pós-guerra transformado de fábrica em picape: a frente e a cabine vêm do Ford Ranch Wagon, com a caçamba integrada no lugar do porta-malas.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9c/Ford_Custom_Ranchero-1957.jpg/1280px-Ford_Custom_Ranchero-1957.jpg', 0, 3, '2026-08-15 10:00:00'),
(30, 'Studebaker M5', 'OC-0030', 'Studebaker', 'M5', 1946, 'Laranja', 'Gasolina', 'Manual', 99800, '6 cilindros 2.8 (Champion)', 80, 2, 'Importado', NULL, 125000.00, 'A série M foi a picape da Studebaker do fim da guerra até 1948, com cabine arredondada, para-lamas separados e o motor seis cilindros Champion. A M5 é a versão de meia tonelada, a mais leve da linha.', 'https://upload.wikimedia.org/wikipedia/commons/a/a6/Studebaker_M-5_1946_Pickup_LSideFront_Lake_Mirror_Cassic_16Oct2010_%2814897024053%29.jpg', 0, 3, '2026-07-04 10:00:00'),
(31, 'Volkswagen Kombi T1', 'OC-0031', 'Volkswagen', 'Kombi (T1)', 1964, 'Cinza', 'Gasolina', 'Manual', 107800, 'Boxer 1.5 a ar', 42, 3, 'Importado', NULL, 260000.00, 'A Kombi de primeira geração, com o para-brisa dividido ao meio, é um dos utilitários mais queridos do mundo e foi o primeiro modelo fabricado pela Volkswagen no Brasil, em 1957. Esta versão tem janelas laterais e bancos removíveis, para carga ou passageiros.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/1964_Volkswagen_T1_Transporter_Kombi_bus_%286105785703%29.jpg/1280px-1964_Volkswagen_T1_Transporter_Kombi_bus_%286105785703%29.jpg', 1, 4, '2026-10-06 10:00:00'),
(32, 'Volkswagen Kombi T2 Campmobile', 'OC-0032', 'Volkswagen', 'Kombi T2 Campmobile', 1976, 'Vermelho e branco', 'Gasolina', 'Manual', 138400, 'Boxer 2.0 a ar', 67, 3, 'Importado', NULL, 230000.00, 'A segunda geração da Kombi trouxe para-brisa inteiriço, mais espaço e suspensão melhor. O Campmobile é a versão camper vendida nos Estados Unidos, com cama e armários para viajar e dormir no carro.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6f/1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-01.jpg/1280px-1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-01.jpg', 1, 4, '2026-08-29 10:00:00'),
(33, 'Ford Econoline', 'OC-0033', 'Ford', 'Econoline (Falcon Van)', 1963, 'Branco', 'Gasolina', 'Manual', 99100, '6 cilindros 2.8 (170)', 101, 3, 'Importado', NULL, 115000.00, 'Lançado em 1961, o Econoline foi o primeiro furgão compacto da Ford americana, com o motor entre os bancos dianteiros e a mecânica do Falcon. A cabine avançada deixa quase todo o comprimento livre para a carga.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f4/1960%27s_Ford_Econoline_Falcon_For_Sale-1.JPG/1280px-1960%27s_Ford_Econoline_Falcon_For_Sale-1.JPG', 0, 4, '2026-07-18 10:00:00'),
(34, 'Chevrolet Corvair Greenbrier', 'OC-0034', 'Chevrolet', 'Corvair Greenbrier', 1964, 'Laranja', 'Gasolina', 'Manual', 94300, 'Boxer 6 cilindros 2.7 a ar', 95, 4, 'Importado', NULL, 150000.00, 'Baseado no Corvair, o Greenbrier tem motor seis cilindros boxer refrigerado a ar instalado na traseira, como a Kombi. Esta é a versão de passageiros, com portas laterais duplas e lugar para até nove pessoas.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a2/1964_Chevrolet_Corvair_Greenbrier_%282532919454%29.jpg/1280px-1964_Chevrolet_Corvair_Greenbrier_%282532919454%29.jpg', 0, 4, '2026-10-20 10:00:00'),
(35, 'Citroën Type H', 'OC-0035', 'Citroën', 'Type H', 1965, 'Cassis e baunilha', 'Gasolina', 'Manual', 117600, '4 cilindros 1.9', 58, 3, 'Importado', NULL, 260000.00, 'Inconfundível pela lataria ondulada, o Type H foi fabricado de 1947 a 1981 e virou símbolo das feiras e padarias francesas. Tração dianteira e piso baixo facilitam a carga; este exemplar tem pintura em dois tons, cassis e baunilha.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6a/Citro%C3%ABn_Type_H_van%2C_France_%284016065457%29.jpg/1280px-Citro%C3%ABn_Type_H_van%2C_France_%284016065457%29.jpg', 1, 4, '2026-09-10 10:00:00'),
(36, 'Fiat 600 Multipla', 'OC-0036', 'Fiat', '600 Multipla', 1960, 'Verde-acinzentado', 'Gasolina', 'Manual', 86200, '4 cilindros 0.6', 21, 4, 'Importado', NULL, 140000.00, 'Com pouco mais de 3,5 metros, o 600 Multipla leva até seis pessoas em três fileiras de bancos, com o motor atrás e a cabine bem à frente. É um dos primeiros monovolumes da história e foi muito usado como táxi na Itália.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/23/Classic_Days_Berlin_2015_Fiat_600_Multipla.jpg/1280px-Classic_Days_Berlin_2015_Fiat_600_Multipla.jpg', 0, 4, '2026-08-02 10:00:00'),
(37, 'DKW Schnellaster', 'OC-0037', 'DKW', 'Schnellaster 3=6', 1959, 'Prata', 'Gasolina', 'Manual', 103400, '3 cilindros 0.9 dois tempos', 32, 3, 'Importado', NULL, 155000.00, 'O Schnellaster foi um dos primeiros furgões com tração dianteira e piso baixo, ideia que depois seria copiada por quase todos os utilitários. O motor de três cilindros dois tempos é da mesma família do que equipou os DKW-Vemag fabricados no Brasil.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_01.jpg/1280px-2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_01.jpg', 0, 4, '2026-11-03 10:00:00'),
(38, 'Mercedes-Benz L 408', 'OC-0038', 'Mercedes-Benz', 'L 408', 1966, 'Vermelho', 'Diesel', 'Manual', 142300, '4 cilindros 2.0 diesel', 55, 3, 'Importado', NULL, 145000.00, 'Utilitário médio da Mercedes com cabine avançada e chassi reforçado, muito usado como furgão de entregas e de serviços nas cidades europeias. Motor a diesel econômico e pintura vermelha de época.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/42/1966_Mercedes-Benz_L408slash28_pic-001.JPG/1280px-1966_Mercedes-Benz_L408slash28_pic-001.JPG', 0, 4, '2026-09-24 10:00:00'),
(39, 'Dodge A108', 'OC-0039', 'Dodge', 'A108', 1970, 'Turquesa e branco', 'Gasolina', 'Automático', 95800, 'V8 5.2 (318)', 210, 3, 'Importado', NULL, 175000.00, 'A linha A100 da Dodge tem cabine avançada e o motor entre os bancos dianteiros. O A108 é a versão de entre-eixos longo, com 108 polegadas (cerca de 2,74 m), muito procurada para virar camper.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/69/1970_Dodge_A108_photo-7.JPG/1280px-1970_Dodge_A108_photo-7.JPG', 0, 4, '2026-08-15 10:00:00'),
(40, 'Divco Model 11', 'OC-0040', 'Divco', 'Model 11', 1950, 'Azul', 'Gasolina', 'Manual', 91700, '4 cilindros 3.3', 62, 3, 'Importado', NULL, 165000.00, 'O Divco foi feito para entregar leite de porta em porta: dá para dirigir em pé, com volante e pedais pensados para quem sobe e desce o tempo todo. O desenho de focinho arredondado mudou muito pouco entre 1937 e 1986.', 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/1950_Divco_11_Milk_Truck_front.jpg/1280px-1950_Divco_11_Milk_Truck_front.jpg', 1, 4, '2026-07-04 10:00:00');

INSERT INTO `carro_fotos` (`id_foto`, `id_carro`, `url`, `credito`, `fonte_url`, `ordem`) VALUES
(1, 1, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/44/1967_Ford_Mustang_GT_Fastback_%2823158324064%29.jpg/1280px-1967_Ford_Mustang_GT_Fastback_%2823158324064%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Mustang_GT_Fastback_%2823158324064%29.jpg', 1),
(2, 1, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8f/1967_Ford_Mustang_GT_Fastback_%2823677998312%29.jpg/1280px-1967_Ford_Mustang_GT_Fastback_%2823677998312%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Mustang_GT_Fastback_%2823677998312%29.jpg', 2),
(3, 1, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/03/1967_Ford_Mustang_GT_Fastback_%2823158340514%29.jpg/1280px-1967_Ford_Mustang_GT_Fastback_%2823158340514%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Mustang_GT_Fastback_%2823158340514%29.jpg', 3),
(4, 2, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e2/1969_Chevrolet_Camaro_SS_%2824539036841%29.jpg/1280px-1969_Chevrolet_Camaro_SS_%2824539036841%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Chevrolet_Camaro_SS_%2824539036841%29.jpg', 1),
(5, 2, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/64/1969_Chevrolet_Camaro_SS_%2823994413783%29.jpg/1280px-1969_Chevrolet_Camaro_SS_%2823994413783%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Chevrolet_Camaro_SS_%2823994413783%29.jpg', 2),
(6, 2, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b6/1969_Chevrolet_Camaro_SS_%2824595108556%29.jpg/1280px-1969_Chevrolet_Camaro_SS_%2824595108556%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Chevrolet_Camaro_SS_%2824595108556%29.jpg', 3),
(7, 3, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a1/1969_Dodge_Charger_Daytona_%2817007862511%29.jpg/1280px-1969_Dodge_Charger_Daytona_%2817007862511%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Dodge_Charger_Daytona_%2817007862511%29.jpg', 1),
(8, 3, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/1969_Dodge_Charger_Daytona_%2816801306867%29.jpg/1280px-1969_Dodge_Charger_Daytona_%2816801306867%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Dodge_Charger_Daytona_%2816801306867%29.jpg', 2),
(9, 3, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/53/1969_Dodge_Charger_Daytona_%2816386309144%29.jpg/1280px-1969_Dodge_Charger_Daytona_%2816386309144%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1969_Dodge_Charger_Daytona_%2816386309144%29.jpg', 3),
(10, 4, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%281%29.jpg/1280px-AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%281%29.jpg', 'Foto: Just a Man / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%281%29.jpg', 1),
(11, 4, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8a/AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%283%29.jpg/1280px-AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%283%29.jpg', 'Foto: Just a Man / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%283%29.jpg', 2),
(12, 4, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8a/AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%282%29.jpg/1280px-AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%282%29.jpg', 'Foto: Just a Man / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:AutoCl%C3%A1sica_2026._Ford_Maverick_GT_1974_-_%282%29.jpg', 3),
(13, 5, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_001.jpg/1280px-Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_001.jpg', 'Foto: Thesupermat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_001.jpg', 1),
(14, 5, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/00/Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_003.jpg/1280px-Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_003.jpg', 'Foto: Thesupermat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_003.jpg', 2),
(15, 5, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/93/Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_004.jpg/1280px-Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_004.jpg', 'Foto: Thesupermat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Paris_-_RM_Sotheby%E2%80%99s_2018_-_Chevrolet_Corvette_sting_ray_split_window_coup%C3%A9_-_1963_-_004.jpg', 3),
(16, 6, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/38/Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513030%29.jpg/1280px-Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513030%29.jpg', 'Foto: 先従隗始 / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513030%29.jpg', 1),
(17, 6, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/ca/Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513025%29.jpg/1280px-Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513025%29.jpg', 'Foto: 先従隗始 / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101513025%29.jpg', 2),
(18, 6, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ae/Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101512065%29.jpg/1280px-Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101512065%29.jpg', 'Foto: 先従隗始 / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:Volkswagen_14_Karmann_Ghia_1200_Coupe_%2823101512065%29.jpg', 3),
(19, 7, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7f/1973_Porsche_911_Carrera_RS_%2820188%29.jpg/1280px-1973_Porsche_911_Carrera_RS_%2820188%29.jpg', 'Foto: Calreyn88 / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1973_Porsche_911_Carrera_RS_%2820188%29.jpg', 1),
(20, 7, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/88/1973_Porsche_911_Carrera_RS_%2863900%29.jpg/1280px-1973_Porsche_911_Carrera_RS_%2863900%29.jpg', 'Foto: Calreyn88 / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1973_Porsche_911_Carrera_RS_%2863900%29.jpg', 2),
(21, 7, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b4/1973_Porsche_911_Carrera_RS_%2863888%29.jpg/1280px-1973_Porsche_911_Carrera_RS_%2863888%29.jpg', 'Foto: Calreyn88 / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1973_Porsche_911_Carrera_RS_%2863888%29.jpg', 3),
(22, 8, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f9/1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_01.jpg/1280px-1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_01.jpg', 'Foto: Rutger van der Maar / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_01.jpg', 1),
(23, 8, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3e/1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_02.jpg/1280px-1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_02.jpg', 'Foto: Rutger van der Maar / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_02.jpg', 2),
(24, 8, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/aa/1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_03.jpg/1280px-1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_03.jpg', 'Foto: Rutger van der Maar / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1965_Alfa_Romeo_Giulia_Sprint_GT_1600_NL_03.jpg', 3),
(25, 9, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4c/Jaguar_E_Type_V12_%281971%29_%2817415619693%29.jpg/1280px-Jaguar_E_Type_V12_%281971%29_%2817415619693%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Jaguar_E_Type_V12_%281971%29_%2817415619693%29.jpg', 1),
(26, 9, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b9/Jaguar_E_Type_V12_%281971%29_%2817413477314%29.jpg/1280px-Jaguar_E_Type_V12_%281971%29_%2817413477314%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Jaguar_E_Type_V12_%281971%29_%2817413477314%29.jpg', 2),
(27, 9, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c4/Jaguar_E_Type_V12_%281971%29_%2817415601203%29.jpg/1280px-Jaguar_E_Type_V12_%281971%29_%2817415601203%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Jaguar_E_Type_V12_%281971%29_%2817415601203%29.jpg', 3),
(28, 10, 'https://upload.wikimedia.org/wikipedia/commons/9/98/VW-SP2_rechts_vorn_Brunswyk_%282012%29.JPG', 'Foto: Brunswyk / Wikimedia Commons (CC BY-SA 3.0 de)', 'https://commons.wikimedia.org/wiki/File:VW-SP2_rechts_vorn_Brunswyk_%282012%29.JPG', 1),
(29, 10, 'https://upload.wikimedia.org/wikipedia/commons/5/50/VW-SP2_Frontansicht_Brunswyk_%282012%29.JPG', 'Foto: Brunswyk / Wikimedia Commons (CC BY-SA 3.0 de)', 'https://commons.wikimedia.org/wiki/File:VW-SP2_Frontansicht_Brunswyk_%282012%29.JPG', 2),
(30, 10, 'https://upload.wikimedia.org/wikipedia/commons/9/9e/VW-SP2_rechte_Heckpartie_Brunswyk_%282012%29.JPG', 'Foto: Brunswyk / Wikimedia Commons (CC BY-SA 3.0 de)', 'https://commons.wikimedia.org/wiki/File:VW-SP2_rechte_Heckpartie_Brunswyk_%282012%29.JPG', 3),
(31, 11, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/46/Red_Volkswagen_Beetle_three-quarter_front_view.jpg/1280px-Red_Volkswagen_Beetle_three-quarter_front_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Red_Volkswagen_Beetle_three-quarter_front_view.jpg', 1),
(32, 11, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c5/Red_Volkswagen_Beetle_side_view.jpg/1280px-Red_Volkswagen_Beetle_side_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Red_Volkswagen_Beetle_side_view.jpg', 2),
(33, 11, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b8/Red_Volkswagen_Beetle_three-quarter_back_view.jpg/1280px-Red_Volkswagen_Beetle_three-quarter_back_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Red_Volkswagen_Beetle_three-quarter_back_view.jpg', 3),
(34, 12, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Chevrolet_Opala_Comodoro_SL_1987_01.jpg/1280px-Chevrolet_Opala_Comodoro_SL_1987_01.jpg', 'Foto: Túllio F / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_Opala_Comodoro_SL_1987_01.jpg', 1),
(35, 12, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/75/Chevrolet_Opala_Comodoro_SL_1987_02.jpg/1280px-Chevrolet_Opala_Comodoro_SL_1987_02.jpg', 'Foto: Túllio F / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_Opala_Comodoro_SL_1987_02.jpg', 2),
(36, 12, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/61/Chevrolet_Opala_Comodoro_SL_1987_03.jpg/1280px-Chevrolet_Opala_Comodoro_SL_1987_03.jpg', 'Foto: Túllio F / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_Opala_Comodoro_SL_1987_03.jpg', 3),
(37, 13, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/1967_Ford_Galaxie_LTD_%286049035330%29.jpg/1280px-1967_Ford_Galaxie_LTD_%286049035330%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Galaxie_LTD_%286049035330%29.jpg', 1),
(38, 13, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1e/1967_Ford_Galaxie_LTD_%286049040218%29.jpg/1280px-1967_Ford_Galaxie_LTD_%286049040218%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Galaxie_LTD_%286049040218%29.jpg', 2),
(39, 13, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/51/1967_Ford_Galaxie_LTD_%286049044794%29.jpg/1280px-1967_Ford_Galaxie_LTD_%286049044794%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1967_Ford_Galaxie_LTD_%286049044794%29.jpg', 3),
(40, 14, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d5/Mercedes-Benz_W108_280S_Light_Blue_%281%29.jpg/1280px-Mercedes-Benz_W108_280S_Light_Blue_%281%29.jpg', 'Foto: Damian B Oh / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Mercedes-Benz_W108_280S_Light_Blue_%281%29.jpg', 1),
(41, 14, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/36/Mercedes-Benz_W108_280S_Light_Blue_%282%29.jpg/1280px-Mercedes-Benz_W108_280S_Light_Blue_%282%29.jpg', 'Foto: Damian B Oh / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Mercedes-Benz_W108_280S_Light_Blue_%282%29.jpg', 2),
(42, 14, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ad/Mercedes-Benz_W108_280S_Light_Blue_%283%29.jpg/1280px-Mercedes-Benz_W108_280S_Light_Blue_%283%29.jpg', 'Foto: Damian B Oh / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Mercedes-Benz_W108_280S_Light_Blue_%283%29.jpg', 3),
(43, 15, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/52/1957_Chevrolet_Bel_Air_%2820117194871%29.jpg/1280px-1957_Chevrolet_Bel_Air_%2820117194871%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1957_Chevrolet_Bel_Air_%2820117194871%29.jpg', 1),
(44, 15, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b3/1957_Chevrolet_Bel_Air_%2819924997339%29.jpg/1280px-1957_Chevrolet_Bel_Air_%2819924997339%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1957_Chevrolet_Bel_Air_%2819924997339%29.jpg', 2),
(45, 15, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7b/1957_Chevrolet_Bel_Air_%2820111702885%29.jpg/1280px-1957_Chevrolet_Bel_Air_%2820111702885%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1957_Chevrolet_Bel_Air_%2820111702885%29.jpg', 3),
(46, 16, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/45/Blue_Mercedes-Benz_220S_three-quarter_front_view.jpg/1280px-Blue_Mercedes-Benz_220S_three-quarter_front_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Mercedes-Benz_220S_three-quarter_front_view.jpg', 1),
(47, 16, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/dc/Blue_Mercedes-Benz_220S_side_view.jpg/1280px-Blue_Mercedes-Benz_220S_side_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Mercedes-Benz_220S_side_view.jpg', 2),
(48, 16, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c7/Blue_Mercedes-Benz_220S_three-quarter_back_view.jpg/1280px-Blue_Mercedes-Benz_220S_three-quarter_back_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Mercedes-Benz_220S_three-quarter_back_view.jpg', 3),
(49, 17, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0d/1960_Chevrolet_Impala_hardtop_sedan_%287026249193%29.jpg/1280px-1960_Chevrolet_Impala_hardtop_sedan_%287026249193%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1960_Chevrolet_Impala_hardtop_sedan_%287026249193%29.jpg', 1),
(50, 17, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9b/1960_Chevrolet_Impala_hardtop_sedan_%286880146260%29.jpg/1280px-1960_Chevrolet_Impala_hardtop_sedan_%286880146260%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1960_Chevrolet_Impala_hardtop_sedan_%286880146260%29.jpg', 2),
(51, 17, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7b/1960_Chevrolet_Impala_hardtop_sedan_%287026251365%29.jpg/1280px-1960_Chevrolet_Impala_hardtop_sedan_%287026251365%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1960_Chevrolet_Impala_hardtop_sedan_%287026251365%29.jpg', 3),
(52, 18, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/Blue_Volvo_Amazon_three-quarter_front_view.jpg/1280px-Blue_Volvo_Amazon_three-quarter_front_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Volvo_Amazon_three-quarter_front_view.jpg', 1),
(53, 18, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e6/Blue_Volvo_Amazon_side_view.jpg/1280px-Blue_Volvo_Amazon_side_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Volvo_Amazon_side_view.jpg', 2),
(54, 18, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6e/Blue_Volvo_Amazon_three-quarter_back_view.jpg/1280px-Blue_Volvo_Amazon_three-quarter_back_view.jpg', 'Foto: Renée Kools / Wikimedia Commons (CC BY 4.0)', 'https://commons.wikimedia.org/wiki/File:Blue_Volvo_Amazon_three-quarter_back_view.jpg', 3),
(55, 19, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0c/Cadillac_de_Ville_Sedan%2C_1959_%286980067262%29.jpg/1280px-Cadillac_de_Ville_Sedan%2C_1959_%286980067262%29.jpg', 'Foto: granada_turnier / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Cadillac_de_Ville_Sedan%2C_1959_%286980067262%29.jpg', 1),
(56, 19, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/77/Cadillac_de_Ville_Sedan%2C_1959_%286980068592%29.jpg/1280px-Cadillac_de_Ville_Sedan%2C_1959_%286980068592%29.jpg', 'Foto: granada_turnier / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Cadillac_de_Ville_Sedan%2C_1959_%286980068592%29.jpg', 2),
(57, 19, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/37/Cadillac_de_Ville_Sedan%2C_1959_%287126156343%29.jpg/1280px-Cadillac_de_Ville_Sedan%2C_1959_%287126156343%29.jpg', 'Foto: granada_turnier / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Cadillac_de_Ville_Sedan%2C_1959_%287126156343%29.jpg', 3),
(58, 20, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Simca_Vedette_Chambord_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg/1280px-Simca_Vedette_Chambord_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg', 'Foto: kitmasterbloke / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Simca_Vedette_Chambord_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg', 1),
(59, 20, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e8/Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg/1280px-Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg', 'Foto: kitmasterbloke / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015.jpg', 2),
(60, 20, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015_-_16463623164.jpg/1280px-Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015_-_16463623164.jpg', 'Foto: kitmasterbloke / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Simca_Chambord_Vedette_-Cazals_Vintage_Vehicle_Festival_-_Easter_Sunday_2015_-_16463623164.jpg', 3),
(61, 21, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/90/Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up.jpg/1280px-Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up.jpg', 1),
(62, 21, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/96/Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%281%29.jpg/1280px-Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%281%29.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%281%29.jpg', 2),
(63, 21, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1d/Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%282%29.jpg/1280px-Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%282%29.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_59_Chevrolet_Apache_31_Pick-Up_%282%29.jpg', 3),
(64, 22, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/fa/1956_Ford_F-100_Pickup_Truck_Custom_%2851838643573%29.jpg/1280px-1956_Ford_F-100_Pickup_Truck_Custom_%2851838643573%29.jpg', 'Foto: Eric Friedebach / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1956_Ford_F-100_Pickup_Truck_Custom_%2851838643573%29.jpg', 1),
(65, 22, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/1956_Ford_F-100_Pickup_Truck_Custom_%2851837677002%29.jpg/1280px-1956_Ford_F-100_Pickup_Truck_Custom_%2851837677002%29.jpg', 'Foto: Eric Friedebach / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1956_Ford_F-100_Pickup_Truck_Custom_%2851837677002%29.jpg', 2),
(66, 22, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a8/1956_Ford_F-100_Pickup_Truck_Custom_%2851838740038%29.jpg/1280px-1956_Ford_F-100_Pickup_Truck_Custom_%2851838740038%29.jpg', 'Foto: Eric Friedebach / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1956_Ford_F-100_Pickup_Truck_Custom_%2851838740038%29.jpg', 3),
(67, 23, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/37/Chevrolet_3100_Pickup_Truck_1954_%2801%29.jpg/1280px-Chevrolet_3100_Pickup_Truck_1954_%2801%29.jpg', 'Foto: Finoskov / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_3100_Pickup_Truck_1954_%2801%29.jpg', 1),
(68, 23, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b4/Chevrolet_3100_Pickup_Truck_1954_%2802%29.jpg/1280px-Chevrolet_3100_Pickup_Truck_1954_%2802%29.jpg', 'Foto: Finoskov / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_3100_Pickup_Truck_1954_%2802%29.jpg', 2),
(69, 23, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/76/Chevrolet_3100_Pickup_Truck_1954_%2803%29.jpg/1280px-Chevrolet_3100_Pickup_Truck_1954_%2803%29.jpg', 'Foto: Finoskov / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_3100_Pickup_Truck_1954_%2803%29.jpg', 3),
(70, 24, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ee/Dodge_Power_Wagon_%40_Kenly_95-2.jpg/1280px-Dodge_Power_Wagon_%40_Kenly_95-2.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Dodge_Power_Wagon_%40_Kenly_95-2.jpg', 1),
(71, 24, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Dodge_Power_Wagon_%40_Kenly_95-4.jpg/1280px-Dodge_Power_Wagon_%40_Kenly_95-4.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Dodge_Power_Wagon_%40_Kenly_95-4.jpg', 2),
(72, 24, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8e/Dodge_Power_Wagon_%40_Kenly_95-9.jpg/1280px-Dodge_Power_Wagon_%40_Kenly_95-9.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Dodge_Power_Wagon_%40_Kenly_95-9.jpg', 3),
(73, 25, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/1962_Volkswagen_Type_2_2-door_utility_%2827439442182%29.jpg/1280px-1962_Volkswagen_Type_2_2-door_utility_%2827439442182%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1962_Volkswagen_Type_2_2-door_utility_%2827439442182%29.jpg', 1),
(74, 25, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1b/1962_Volkswagen_Type_2_2-door_utility_%2827439428212%29.jpg/1280px-1962_Volkswagen_Type_2_2-door_utility_%2827439428212%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1962_Volkswagen_Type_2_2-door_utility_%2827439428212%29.jpg', 2),
(75, 25, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/74/1962_Volkswagen_Type_2_2-door_utility_%2826928884264%29.jpg/1280px-1962_Volkswagen_Type_2_2-door_utility_%2826928884264%29.jpg', 'Foto: Jeremy / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1962_Volkswagen_Type_2_2-door_utility_%2826928884264%29.jpg', 3),
(76, 26, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/06/Datsun_620_in_Thailand_01.jpg/1280px-Datsun_620_in_Thailand_01.jpg', 'Foto: M.rJirapat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Datsun_620_in_Thailand_01.jpg', 1),
(77, 26, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2f/Datsun_620_in_Thailand_04.jpg/1280px-Datsun_620_in_Thailand_04.jpg', 'Foto: M.rJirapat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Datsun_620_in_Thailand_04.jpg', 2),
(78, 26, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d9/Datsun_620_in_Thailand_07.jpg/1280px-Datsun_620_in_Thailand_07.jpg', 'Foto: M.rJirapat / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Datsun_620_in_Thailand_07.jpg', 3),
(79, 27, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c0/Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up.jpg/1280px-Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up.jpg', 1),
(80, 27, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ea/Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%283%29.jpg/1280px-Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%283%29.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%283%29.jpg', 2),
(81, 27, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ec/Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%284%29.jpg/1280px-Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%284%29.jpg', 'Foto: Greg Gjerdingen / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Flickr_-_DVS1mn_-_Willys_Jeep_Pick-Up_%284%29.jpg', 3),
(82, 28, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/55/Chevrolet_El_Camino_%281959%29_%2832899517922%29.jpg/1280px-Chevrolet_El_Camino_%281959%29_%2832899517922%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_El_Camino_%281959%29_%2832899517922%29.jpg', 1),
(83, 28, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/51/Chevrolet_El_Camino_%281959%29_%2832929134461%29.jpg/1280px-Chevrolet_El_Camino_%281959%29_%2832929134461%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_El_Camino_%281959%29_%2832929134461%29.jpg', 2),
(84, 28, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c5/Chevrolet_El_Camino_%281959%29_%2832673465390%29.jpg/1280px-Chevrolet_El_Camino_%281959%29_%2832673465390%29.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Chevrolet_El_Camino_%281959%29_%2832673465390%29.jpg', 3),
(85, 29, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9c/Ford_Custom_Ranchero-1957.jpg/1280px-Ford_Custom_Ranchero-1957.jpg', 'Foto: nickmix01 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:Ford_Custom_Ranchero-1957.jpg', 1),
(86, 29, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f4/Ford_Custom_Ranchero_1957_back.jpg/1280px-Ford_Custom_Ranchero_1957_back.jpg', 'Foto: nickmix01 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:Ford_Custom_Ranchero_1957_back.jpg', 2),
(87, 29, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/25/Ford_Custom_Ranchero_1957.jpg/1280px-Ford_Custom_Ranchero_1957.jpg', 'Foto: nickmix01 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:Ford_Custom_Ranchero_1957.jpg', 3),
(88, 30, 'https://upload.wikimedia.org/wikipedia/commons/a/a6/Studebaker_M-5_1946_Pickup_LSideFront_Lake_Mirror_Cassic_16Oct2010_%2814897024053%29.jpg', 'Foto: Valder137 / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Studebaker_M-5_1946_Pickup_LSideFront_Lake_Mirror_Cassic_16Oct2010_%2814897024053%29.jpg', 1),
(89, 30, 'https://upload.wikimedia.org/wikipedia/commons/e/ef/Studebaker_M-5_1946_Pickup_LSideRear_Lake_Mirror_Cassic_16Oct2010_%2814690600267%29.jpg', 'Foto: Valder137 / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Studebaker_M-5_1946_Pickup_LSideRear_Lake_Mirror_Cassic_16Oct2010_%2814690600267%29.jpg', 2),
(90, 30, 'https://upload.wikimedia.org/wikipedia/commons/7/78/Studebaker_M-5_1946_Pickup_LRear_Lake_Mirror_Cassic_16Oct2010_%2814876820032%29.jpg', 'Foto: Valder137 / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Studebaker_M-5_1946_Pickup_LRear_Lake_Mirror_Cassic_16Oct2010_%2814876820032%29.jpg', 3),
(91, 31, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/1964_Volkswagen_T1_Transporter_Kombi_bus_%286105785703%29.jpg/1280px-1964_Volkswagen_T1_Transporter_Kombi_bus_%286105785703%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Volkswagen_T1_Transporter_Kombi_bus_%286105785703%29.jpg', 1),
(92, 31, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/43/1964_Volkswagen_T1_Transporter_Kombi_bus_%286105917315%29.jpg/1280px-1964_Volkswagen_T1_Transporter_Kombi_bus_%286105917315%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Volkswagen_T1_Transporter_Kombi_bus_%286105917315%29.jpg', 2),
(93, 31, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/dc/1964_Volkswagen_T1_Transporter_Kombi_bus_%286106456722%29.jpg/1280px-1964_Volkswagen_T1_Transporter_Kombi_bus_%286106456722%29.jpg', 'Foto: sv1ambo / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Volkswagen_T1_Transporter_Kombi_bus_%286106456722%29.jpg', 3),
(94, 32, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6f/1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-01.jpg/1280px-1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-01.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-01.jpg', 1),
(95, 32, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2c/1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-03.jpg/1280px-1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-03.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-03.jpg', 2),
(96, 32, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/fd/1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-05.jpg/1280px-1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-05.jpg', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:1976_Red_%26_White_VW_Campmobile_%40_DC_Bug_Jam-05.jpg', 3),
(97, 33, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f4/1960%27s_Ford_Econoline_Falcon_For_Sale-1.JPG/1280px-1960%27s_Ford_Econoline_Falcon_For_Sale-1.JPG', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 3.0)', 'https://commons.wikimedia.org/wiki/File:1960%27s_Ford_Econoline_Falcon_For_Sale-1.JPG', 1),
(98, 33, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ec/1960%27s_Ford_Econoline_Falcon_For_Sale-3.JPG/1280px-1960%27s_Ford_Econoline_Falcon_For_Sale-3.JPG', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 3.0)', 'https://commons.wikimedia.org/wiki/File:1960%27s_Ford_Econoline_Falcon_For_Sale-3.JPG', 2),
(99, 33, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4d/1960%27s_Ford_Econoline_Falcon_For_Sale-5.JPG/1280px-1960%27s_Ford_Econoline_Falcon_For_Sale-5.JPG', 'Foto: DanTD / Wikimedia Commons (CC BY-SA 3.0)', 'https://commons.wikimedia.org/wiki/File:1960%27s_Ford_Econoline_Falcon_For_Sale-5.JPG', 3),
(100, 34, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a2/1964_Chevrolet_Corvair_Greenbrier_%282532919454%29.jpg/1280px-1964_Chevrolet_Corvair_Greenbrier_%282532919454%29.jpg', 'Foto: dave_7 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Chevrolet_Corvair_Greenbrier_%282532919454%29.jpg', 1),
(101, 34, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/47/1964_Chevrolet_Corvair_Greenbrier_%282532919456%29.jpg/1280px-1964_Chevrolet_Corvair_Greenbrier_%282532919456%29.jpg', 'Foto: dave_7 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Chevrolet_Corvair_Greenbrier_%282532919456%29.jpg', 2),
(102, 34, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8f/1964_Chevrolet_Corvair_Greenbrier_%282532919460%29.jpg/1280px-1964_Chevrolet_Corvair_Greenbrier_%282532919460%29.jpg', 'Foto: dave_7 / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1964_Chevrolet_Corvair_Greenbrier_%282532919460%29.jpg', 3),
(103, 35, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6a/Citro%C3%ABn_Type_H_van%2C_France_%284016065457%29.jpg/1280px-Citro%C3%ABn_Type_H_van%2C_France_%284016065457%29.jpg', 'Foto: Mic / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Citro%C3%ABn_Type_H_van%2C_France_%284016065457%29.jpg', 1),
(104, 35, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/20/Citro%C3%ABn_Type_H_van%2C_France_%284016065947%29.jpg/1280px-Citro%C3%ABn_Type_H_van%2C_France_%284016065947%29.jpg', 'Foto: Mic / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Citro%C3%ABn_Type_H_van%2C_France_%284016065947%29.jpg', 2),
(105, 35, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/Citro%C3%ABn_Type_H_van%2C_France_%284016066535%29.jpg/1280px-Citro%C3%ABn_Type_H_van%2C_France_%284016066535%29.jpg', 'Foto: Mic / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:Citro%C3%ABn_Type_H_van%2C_France_%284016066535%29.jpg', 3),
(106, 36, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/23/Classic_Days_Berlin_2015_Fiat_600_Multipla.jpg/1280px-Classic_Days_Berlin_2015_Fiat_600_Multipla.jpg', 'Foto: Fridolin freudenfett / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Classic_Days_Berlin_2015_Fiat_600_Multipla.jpg', 1),
(107, 36, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7f/Classic_Days_Berlin_2015_Fiat_600_Multipla-002.jpg/1280px-Classic_Days_Berlin_2015_Fiat_600_Multipla-002.jpg', 'Foto: Fridolin freudenfett / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Classic_Days_Berlin_2015_Fiat_600_Multipla-002.jpg', 2),
(108, 36, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a8/Classic_Days_Berlin_2015_Fiat_600_Multipla-004.jpg/1280px-Classic_Days_Berlin_2015_Fiat_600_Multipla-004.jpg', 'Foto: Fridolin freudenfett / Wikimedia Commons (CC BY-SA 4.0)', 'https://commons.wikimedia.org/wiki/File:Classic_Days_Berlin_2015_Fiat_600_Multipla-004.jpg', 3),
(109, 37, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/95/2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_01.jpg/1280px-2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_01.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_01.jpg', 1),
(110, 37, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/dd/2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_04.jpg/1280px-2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_04.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_04.jpg', 2),
(111, 37, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a2/2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_05.jpg/1280px-2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_05.jpg', 'Foto: Andrew Bone / Wikimedia Commons (CC BY 2.0)', 'https://commons.wikimedia.org/wiki/File:2019-11-08_DKW_3%3D6_Schnellaster_%28For_Sale%29_05.jpg', 3),
(112, 38, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/42/1966_Mercedes-Benz_L408slash28_pic-001.JPG/1280px-1966_Mercedes-Benz_L408slash28_pic-001.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1966_Mercedes-Benz_L408slash28_pic-001.JPG', 1),
(113, 38, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9e/1966_Mercedes-Benz_L408slash28_pic-002.JPG/1280px-1966_Mercedes-Benz_L408slash28_pic-002.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1966_Mercedes-Benz_L408slash28_pic-002.JPG', 2),
(114, 38, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d5/1966_Mercedes-Benz_L408slash28_pic-005.JPG/1280px-1966_Mercedes-Benz_L408slash28_pic-005.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1966_Mercedes-Benz_L408slash28_pic-005.JPG', 3),
(115, 39, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/69/1970_Dodge_A108_photo-7.JPG/1280px-1970_Dodge_A108_photo-7.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1970_Dodge_A108_photo-7.JPG', 1),
(116, 39, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/94/1970_Dodge_A108_photo-1.JPG/1280px-1970_Dodge_A108_photo-1.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1970_Dodge_A108_photo-1.JPG', 2),
(117, 39, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/73/1970_Dodge_A108_photo-5.JPG/1280px-1970_Dodge_A108_photo-5.JPG', 'Foto: Alf van Beem / Wikimedia Commons (CC0)', 'https://commons.wikimedia.org/wiki/File:1970_Dodge_A108_photo-5.JPG', 3),
(118, 40, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/1950_Divco_11_Milk_Truck_front.jpg/1280px-1950_Divco_11_Milk_Truck_front.jpg', 'Foto: F. D. Richards / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1950_Divco_11_Milk_Truck_front.jpg', 1),
(119, 40, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/88/1950_Divco_11_Milk_Truck.jpg/1280px-1950_Divco_11_Milk_Truck.jpg', 'Foto: F. D. Richards / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1950_Divco_11_Milk_Truck.jpg', 2),
(120, 40, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5a/1950_Divco_11_Milk_Truck_rear.jpg/1280px-1950_Divco_11_Milk_Truck_rear.jpg', 'Foto: F. D. Richards / Wikimedia Commons (CC BY-SA 2.0)', 'https://commons.wikimedia.org/wiki/File:1950_Divco_11_Milk_Truck_rear.jpg', 3);

INSERT INTO `estoque` (`id_estoque`, `id_carro`, `status_veiculo`, `preco_compra`, `preco_venda`, `data_entrada`, `data_saida`) VALUES
(1, 1, 'disponivel', 405500.00, NULL, '2026-10-06', NULL),
(2, 2, 'reservado', 476000.00, NULL, '2026-08-29', NULL),
(3, 3, 'disponivel', 1474000.00, NULL, '2026-07-18', NULL),
(4, 4, 'disponivel', 164000.00, NULL, '2026-10-20', NULL),
(5, 5, 'disponivel', 1131000.00, NULL, '2026-09-10', NULL),
(6, 6, 'disponivel', 128500.00, NULL, '2026-08-02', NULL),
(7, 7, 'disponivel', 2301000.00, NULL, '2026-11-03', NULL),
(8, 8, 'disponivel', 327500.00, NULL, '2026-09-24', NULL),
(9, 9, 'disponivel', 975000.00, NULL, '2026-08-15', NULL),
(10, 10, 'disponivel', 144500.00, NULL, '2026-07-04', NULL),
(11, 11, 'disponivel', 50500.00, NULL, '2026-10-06', NULL),
(12, 12, 'disponivel', 72000.00, NULL, '2026-08-29', NULL),
(13, 13, 'disponivel', 203000.00, NULL, '2026-07-18', NULL),
(14, 14, 'disponivel', 191000.00, NULL, '2026-10-20', NULL),
(15, 15, 'disponivel', 296500.00, NULL, '2026-09-10', NULL),
(16, 16, 'disponivel', 179500.00, NULL, '2026-08-02', NULL),
(17, 17, 'disponivel', 226000.00, NULL, '2026-11-03', NULL),
(18, 18, 'disponivel', 105500.00, NULL, '2026-09-24', NULL),
(19, 19, 'reservado', 538000.00, NULL, '2026-08-15', NULL),
(20, 20, 'disponivel', 76500.00, NULL, '2026-07-04', NULL),
(21, 21, 'disponivel', 152000.00, NULL, '2026-10-06', NULL),
(22, 22, 'disponivel', 187000.00, NULL, '2026-08-29', NULL),
(23, 23, 'disponivel', 136500.00, NULL, '2026-07-18', NULL),
(24, 24, 'disponivel', 249500.00, NULL, '2026-10-20', NULL),
(25, 25, 'disponivel', 128500.00, NULL, '2026-09-10', NULL),
(26, 26, 'disponivel', 61000.00, NULL, '2026-08-02', NULL),
(27, 27, 'disponivel', 113000.00, NULL, '2026-11-03', NULL),
(28, 28, 'disponivel', 257500.00, NULL, '2026-09-24', NULL),
(29, 29, 'disponivel', 164000.00, NULL, '2026-08-15', NULL),
(30, 30, 'disponivel', 97500.00, NULL, '2026-07-04', NULL),
(31, 31, 'disponivel', 203000.00, NULL, '2026-10-06', NULL),
(32, 32, 'disponivel', 179500.00, NULL, '2026-08-29', NULL),
(33, 33, 'disponivel', 89500.00, NULL, '2026-07-18', NULL),
(34, 34, 'disponivel', 117000.00, NULL, '2026-10-20', NULL),
(35, 35, 'disponivel', 203000.00, NULL, '2026-09-10', NULL),
(36, 36, 'disponivel', 109000.00, NULL, '2026-08-02', NULL),
(37, 37, 'disponivel', 121000.00, NULL, '2026-11-03', NULL),
(38, 38, 'disponivel', 113000.00, NULL, '2026-09-24', NULL),
(39, 39, 'disponivel', 136500.00, NULL, '2026-08-15', NULL),
(40, 40, 'disponivel', 128500.00, NULL, '2026-07-04', NULL);

-- Cliente de demonstração: interesse no Dodge Charger Daytona (id 3) e uma conversa de exemplo
INSERT INTO `clientes` (`id_cliente`, `nome`, `cpf`, `endereco`, `celular`, `email`, `id_carro_interesse`, `status`, `data_cadastro`) VALUES
(1, 'Cliente Demonstração', NULL, NULL, NULL, 'cliente.demo@oldcar.com.br', 3, 'em_negociacao', '2026-11-08 10:12:00');

INSERT INTO `interesses` (`id_interesse`, `id_usuario`, `id_carro`, `data_interesse`, `status`) VALUES
(1, 2, 3, '2026-11-08 10:12:00', 'negociacao');

INSERT INTO `mensagens` (`id_mensagem`, `id_interesse`, `remetente`, `id_autor`, `texto`, `data_envio`, `lida`) VALUES
(1, 1, 'usuario', 2, 'Olá! O Charger Daytona ainda está disponível? Vocês aceitam um carro na troca?', '2026-11-08 10:14:00', 1),
(2, 1, 'admin', 1, 'Olá! Está disponível, sim. Avaliamos troca: me conte o modelo, o ano e o estado do seu carro.', '2026-11-08 10:31:00', 0);

COMMIT;
