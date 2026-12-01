-- ============================================================
--  NOKomputer Pro - Schema SQL (PHP Edition)
--  Compatível com: MariaDB 11.4 / MySQL 8.0 (XAMPP)
--  Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================

CREATE DATABASE IF NOT EXISTS nokomputer_php
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nokomputer_php;

-- ------------------------------------------------------------
-- Tabela: setores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS setores (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(100) NOT NULL UNIQUE,
  descricao     TEXT,
  responsavel_id INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: usuarios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nome         VARCHAR(100) NOT NULL,
  email        VARCHAR(150) NOT NULL UNIQUE,
  senha_hash   VARCHAR(255) NOT NULL,
  tipo         ENUM('admin','tecnico','usuario') NOT NULL DEFAULT 'usuario',
  setor_id     INT NULL,
  ativo        TINYINT(1) NOT NULL DEFAULT 1,
  data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (setor_id) REFERENCES setores(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE setores
  ADD CONSTRAINT fk_setores_responsavel
  FOREIGN KEY (responsavel_id) REFERENCES usuarios(id) ON DELETE SET NULL;

-- ------------------------------------------------------------
-- Tabela: equipamentos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS equipamentos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  patrimonio    VARCHAR(50)  NOT NULL UNIQUE,
  tipo          ENUM('desktop','notebook','impressora','monitor','outro') NOT NULL,
  marca         VARCHAR(50),
  modelo        VARCHAR(100),
  setor_id      INT NOT NULL,
  status        ENUM('ativo','manutencao','inativo') NOT NULL DEFAULT 'ativo',
  data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (setor_id) REFERENCES setores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: pecas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pecas (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  nome            VARCHAR(100) NOT NULL,
  tipo            ENUM('memoria','ssd','hd','fonte','periferico','outro') NOT NULL,
  quantidade      INT NOT NULL DEFAULT 0,
  estoque_minimo  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: sla
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sla (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  prioridade      ENUM('baixa','media','alta','critica') NOT NULL UNIQUE,
  tempo_maximo_h  INT NOT NULL,
  descricao       TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: chamados
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chamados (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id      INT NOT NULL,
  equipamento_id  INT NULL,
  tecnico_id      INT NULL,
  descricao       TEXT NOT NULL,
  prioridade      ENUM('baixa','media','alta','critica') NOT NULL DEFAULT 'media',
  status          ENUM('aberto','em_andamento','resolvido','fechado') NOT NULL DEFAULT 'aberto',
  data_abertura   DATETIME DEFAULT CURRENT_TIMESTAMP,
  data_fechamento DATETIME NULL,
  FOREIGN KEY (usuario_id)     REFERENCES usuarios(id),
  FOREIGN KEY (equipamento_id) REFERENCES equipamentos(id) ON DELETE SET NULL,
  FOREIGN KEY (tecnico_id)     REFERENCES usuarios(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: manutencoes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS manutencoes (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  chamado_id       INT NOT NULL,
  descricao        TEXT NOT NULL,
  tempo_gasto      INT NULL COMMENT 'em minutos',
  data_manutencao  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (chamado_id) REFERENCES chamados(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: pecas_utilizadas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pecas_utilizadas (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  manutencao_id  INT NOT NULL,
  peca_id        INT NOT NULL,
  quantidade     INT NOT NULL,
  FOREIGN KEY (manutencao_id) REFERENCES manutencoes(id) ON DELETE CASCADE,
  FOREIGN KEY (peca_id)       REFERENCES pecas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: base_conhecimento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS base_conhecimento (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  titulo         VARCHAR(200) NOT NULL,
  problema       TEXT NOT NULL,
  solucao        TEXT NOT NULL,
  autor_id       INT NULL,
  visualizacoes  INT NOT NULL DEFAULT 0,
  data_criacao   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Índices de performance
-- ------------------------------------------------------------
CREATE INDEX idx_chamados_status     ON chamados(status);
CREATE INDEX idx_chamados_prioridade ON chamados(prioridade);
CREATE INDEX idx_chamados_abertura   ON chamados(data_abertura);
CREATE INDEX idx_chamados_tecnico    ON chamados(tecnico_id);
CREATE INDEX idx_equip_setor         ON equipamentos(setor_id);
CREATE INDEX idx_pecas_qtd           ON pecas(quantidade);
