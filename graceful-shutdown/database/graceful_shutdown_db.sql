-- =====================================================================
-- SISTEMA AUTOMATIZADO DE DESLIGAMENTO SEGURO (GRACEFUL SHUTDOWN)
-- Script de criacao do banco de dados
-- Compativel com MySQL 5.7+ / MariaDB 10.x (XAMPP)
-- =====================================================================

-- Cria o banco. "IF NOT EXISTS" evita erro se ja existir.
-- utf8mb4 = charset completo (suporta acentos, emojis e caracteres asiaticos)
-- collate _unicode_ci = ordenacao alfabetica respeitando idioma, case-insensitive
CREATE DATABASE IF NOT EXISTS `graceful_shutdown_db`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

-- Seleciona o banco para os comandos seguintes
USE `graceful_shutdown_db`;

-- =====================================================================
-- TABELA: usuarios
-- Armazena credenciais com senha em hash bcrypt (password_hash do PHP)
-- =====================================================================
-- Apaga as tabelas se existirem (ordem inversa por causa das foreign keys)
DROP TABLE IF EXISTS `log_eventos`;
DROP TABLE IF EXISTS `servidores`;
DROP TABLE IF EXISTS `usuarios`;

-- Tabela de usuarios do sistema (login)
CREATE TABLE `usuarios` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,                    -- ID interno
    `nome`       VARCHAR(100) NOT NULL,                              -- Nome completo
    `email`      VARCHAR(120) NOT NULL UNIQUE,                       -- Email unico
    `usuario`    VARCHAR(50)  NOT NULL UNIQUE,                       -- Login unico
    `senha`      VARCHAR(255) NOT NULL,                              -- Hash bcrypt (60 chars + folga)
    `perfil`     ENUM('admin','operador') NOT NULL DEFAULT 'operador', -- Nivel de acesso
    `criado_em`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP          -- Data de cadastro automatica
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABELA: servidores  (CRUD principal do sistema)
-- =====================================================================
-- Tabela principal do CRUD: cada linha eh um servidor monitorado
CREATE TABLE `servidores` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,                                    -- ID unico
    `nome_servidor`       VARCHAR(80)  NOT NULL,                                              -- Ex.: SRV-WEB-01
    `ip_servidor`         VARCHAR(45)  NOT NULL,                                              -- IPv4 ou IPv6
    `sistema_operacional` VARCHAR(60)  NOT NULL,                                              -- Ex.: Ubuntu 22.04
    `status_energia`      ENUM('NORMAL','QUEDA','RESTABELECIDO') NOT NULL DEFAULT 'NORMAL',   -- Estado da energia
    `status_servidor`     ENUM('ONLINE','EM BACKUP','DESLIGANDO','OFFLINE') NOT NULL DEFAULT 'ONLINE', -- Estado da maquina
    `prioridade_shutdown` TINYINT UNSIGNED NOT NULL DEFAULT 3,                                -- 1 = critico ... 5 = baixo
    `tempo_backup`        INT UNSIGNED NOT NULL DEFAULT 5,                                    -- Segundos para o backup
    `data_registro`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,                        -- Auto-preenchido no insert
    INDEX `idx_status` (`status_servidor`),      -- Acelera filtros por status
    INDEX `idx_energia` (`status_energia`)       -- Acelera filtros por energia
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABELA: log_eventos  (historico de transicoes de estado)
-- =====================================================================
-- Auditoria: registra cada mudanca de estado, login, exclusao, etc.
CREATE TABLE `log_eventos` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,                          -- ID do evento
    `servidor_id`  INT NULL,                                                 -- Pode ser NULL (LOGIN/LOGOUT nao tem servidor)
    `evento`       VARCHAR(60)  NOT NULL,                                    -- Tipo: QUEDA, BACKUP, LOGIN...
    `descricao`    VARCHAR(255) NOT NULL,                                    -- Descricao livre
    `criado_em`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,              -- Auto-preenchido
    -- FK preserva o historico mesmo se o servidor for excluido (SET NULL)
    CONSTRAINT `fk_log_servidor`
        FOREIGN KEY (`servidor_id`) REFERENCES `servidores`(`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_data` (`criado_em`)              -- Acelera os ORDER BY criado_em DESC
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- SEED: servidores de exemplo (8 maquinas variadas)
-- =====================================================================
INSERT INTO `servidores`
    (`nome_servidor`, `ip_servidor`, `sistema_operacional`, `status_energia`, `status_servidor`, `prioridade_shutdown`, `tempo_backup`)
VALUES
    ('SRV-WEB-01',     '192.168.10.11', 'Ubuntu Server 22.04 LTS',  'NORMAL', 'ONLINE',  2, 6),
    ('SRV-DB-MASTER',  '192.168.10.20', 'Debian 12',                'NORMAL', 'ONLINE',  1, 8),
    ('SRV-DB-SLAVE',   '192.168.10.21', 'Debian 12',                'NORMAL', 'ONLINE',  1, 7),
    ('SRV-BACKUP-01',  '192.168.10.30', 'AlmaLinux 9',              'NORMAL', 'ONLINE',  3, 4),
    ('SRV-FILE-01',    '192.168.10.40', 'Windows Server 2022',      'NORMAL', 'ONLINE',  4, 5),
    ('SRV-FW-EDGE',    '192.168.10.1',  'pfSense 2.7',              'NORMAL', 'ONLINE',  5, 3),
    ('SRV-MON-ZBX',    '192.168.10.50', 'Ubuntu Server 22.04 LTS',  'NORMAL', 'ONLINE',  4, 4),
    ('SRV-APP-NODE',   '192.168.10.60', 'Rocky Linux 9',            'NORMAL', 'ONLINE',  3, 5);

-- =====================================================================
-- SEED: eventos iniciais (registro de inicializacao)
-- =====================================================================
INSERT INTO `log_eventos` (`servidor_id`, `evento`, `descricao`) VALUES
    (1, 'INICIALIZACAO', 'Servidor SRV-WEB-01 entrou em operacao normal.'),
    (2, 'INICIALIZACAO', 'Servidor SRV-DB-MASTER entrou em operacao normal.'),
    (3, 'INICIALIZACAO', 'Servidor SRV-DB-SLAVE entrou em operacao normal.'),
    (4, 'INICIALIZACAO', 'Servidor SRV-BACKUP-01 entrou em operacao normal.');

-- =====================================================================
-- IMPORTANTE - Usuario administrador:
-- O hash bcrypt e gerado pelo PHP em tempo de execucao para garantir
-- compatibilidade entre versoes. Apos importar este SQL, acesse:
--     http://localhost/graceful-shutdown/instalar.php
-- Esse script criara o usuario "admin" com a senha "admin123".
-- =====================================================================
