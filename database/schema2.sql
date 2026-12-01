-- ============================================
-- BANCO DE DADOS: nokomputer_pro
-- SGBD: MariaDB 11.4 (compatível com MySQL 8.0)
-- ============================================

CREATE DATABASE IF NOT EXISTS nokomputer_pro
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE nokomputer_pro;

CREATE TABLE setores (
   id INT PRIMARY KEY AUTO_INCREMENT,
   nome VARCHAR(100) UNIQUE NOT NULL,
   descricao TEXT,
   responsavel_id INT NULL
);

CREATE TABLE usuarios (
   id INT PRIMARY KEY AUTO_INCREMENT,
   nome VARCHAR(100) NOT NULL,
   email VARCHAR(150) UNIQUE NOT NULL,
   senha_hash VARCHAR(255) NOT NULL,
   tipo ENUM('admin','tecnico','usuario') NOT NULL DEFAULT 'usuario',
   setor_id INT,
   ativo BOOLEAN DEFAULT TRUE,
   data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY (setor_id) REFERENCES setores(id) ON DELETE SET NULL
);

ALTER TABLE setores
   ADD CONSTRAINT fk_setores_responsavel
   FOREIGN KEY (responsavel_id) REFERENCES usuarios(id) ON DELETE SET NULL;

CREATE TABLE equipamentos (
   id INT PRIMARY KEY AUTO_INCREMENT,
   patrimonio VARCHAR(50) UNIQUE NOT NULL,
   tipo ENUM('desktop','notebook','impressora','monitor','outro') NOT NULL,
   marca VARCHAR(50),
   modelo VARCHAR(50),
   setor_id INT NOT NULL,
   status ENUM('ativo','manutencao','inativo') DEFAULT 'ativo',
   data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY (setor_id) REFERENCES setores(id)
);

CREATE TABLE pecas (
   id INT PRIMARY KEY AUTO_INCREMENT,
   nome VARCHAR(100) NOT NULL,
   tipo ENUM('memoria','ssd','hd','fonte','periferico','outro') NOT NULL,
   quantidade INT NOT NULL DEFAULT 0,
   estoque_minimo INT DEFAULT 0
);

-- Tabela SLA definida antes de chamados para permitir a chave estrangeira
CREATE TABLE sla (
   id INT PRIMARY KEY AUTO_INCREMENT,
   prioridade ENUM('baixa','media','alta','critica') UNIQUE NOT NULL,
   tempo_maximo_h INT NOT NULL,
   descricao TEXT
);

CREATE TABLE chamados (
   id INT PRIMARY KEY AUTO_INCREMENT,
   usuario_id INT NOT NULL,
   equipamento_id INT,
   tecnico_id INT,
   descricao TEXT NOT NULL,
   sla_id INT NOT NULL, -- Coluna alterada de 'prioridade ENUM' para 'sla_id INT'
   status ENUM('aberto','em_andamento','resolvido','fechado') DEFAULT 'aberto',
   data_abertura DATETIME DEFAULT CURRENT_TIMESTAMP,
   data_fechamento DATETIME,
   FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
   FOREIGN KEY (equipamento_id) REFERENCES equipamentos(id) ON DELETE SET NULL,
   FOREIGN KEY (tecnico_id) REFERENCES usuarios(id) ON DELETE SET NULL,
   FOREIGN KEY (sla_id) REFERENCES sla(id) -- Chave estrangeira ligando com a tabela SLA
);

CREATE TABLE manutencoes (
   id INT PRIMARY KEY AUTO_INCREMENT,
   chamado_id INT NOT NULL,
   descricao TEXT NOT NULL,
   tempo_gasto INT,
   data_manutencao DATETIME DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY (chamado_id) REFERENCES chamados(id) ON DELETE CASCADE
);

CREATE TABLE pecas_utilizadas (
   id INT PRIMARY KEY AUTO_INCREMENT,
   manutencao_id INT NOT NULL,
   peca_id INT NOT NULL,
   quantidade INT NOT NULL,
   FOREIGN KEY (manutencao_id) REFERENCES manutencoes(id) ON DELETE CASCADE,
   FOREIGN KEY (peca_id) REFERENCES pecas(id)
);

CREATE TABLE base_conhecimento (
   id INT PRIMARY KEY AUTO_INCREMENT,
   titulo VARCHAR(200) NOT NULL,
   problema TEXT NOT NULL,
   solucao TEXT NOT NULL,
   autor_id INT,
   visualizacoes INT DEFAULT 0,
   data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
   FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- Índices
CREATE INDEX idx_chamados_status ON chamados(status);
CREATE INDEX idx_chamados_sla ON chamados(sla_id);
CREATE INDEX idx_chamados_abertura ON chamados(data_abertura);
CREATE INDEX idx_equipamentos_setor ON equipamentos(setor_id);
CREATE INDEX idx_pecas_quantidade ON pecas(quantidade);