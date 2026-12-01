-- ============================================================
--  NOKomputer Pro - Seeds SQL (PHP Edition)
--  Senhas: password (hash bcrypt compatível com PHP password_hash)
-- ============================================================

USE nokomputer_php;

-- Setores
INSERT INTO setores (nome, descricao) VALUES
('TI',          'Setor de Tecnologia da Informação'),
('Financeiro',  'Setor Financeiro'),
('RH',          'Recursos Humanos'),
('Pedagógico',  'Coordenação Pedagógica'),
('Operacional', 'Setor Operacional');

-- Usuários (senha: password — gerada com PHP password_hash)
INSERT INTO usuarios (nome, email, senha_hash, tipo, setor_id) VALUES
('Admin Sistema',  'admin@nokomputer.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   1),
('Carlos Técnico', 'carlos@nokomputer.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tecnico', 1),
('Maria Usuária',  'maria@nokomputer.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 2);

UPDATE setores SET responsavel_id = 1 WHERE nome = 'TI';

-- Equipamentos
INSERT INTO equipamentos (patrimonio, tipo, marca, modelo, setor_id, status) VALUES
('PAT-001', 'desktop',    'Dell',    'OptiPlex 3080',   1, 'ativo'),
('PAT-002', 'notebook',   'Lenovo',  'ThinkPad E14',    2, 'ativo'),
('PAT-003', 'impressora', 'HP',      'LaserJet Pro',    3, 'manutencao'),
('PAT-004', 'monitor',    'Samsung', '24 FHD',          4, 'ativo'),
('PAT-005', 'desktop',    'HP',      'ProDesk 400 G7',  2, 'ativo');

-- Peças de estoque
INSERT INTO pecas (nome, tipo, quantidade, estoque_minimo) VALUES
('Memória RAM 8GB DDR4',  'memoria',    10, 3),
('SSD 240GB SATA',        'ssd',         5, 2),
('Fonte ATX 500W',        'fonte',       2, 1),
('Mouse USB Óptico',      'periferico', 20, 5),
('HD 1TB SATA',           'hd',          3, 2),
('Memória RAM 16GB DDR4', 'memoria',     4, 2);

-- SLA
INSERT INTO sla (prioridade, tempo_maximo_h, descricao) VALUES
('critica', 4,  'Resolução em até 4 horas - Sistema inoperante'),
('alta',    8,  'Resolução em até 8 horas - Impacto significativo'),
('media',   24, 'Resolução em até 24 horas - Impacto moderado'),
('baixa',   72, 'Resolução em até 72 horas - Impacto mínimo');

-- Chamados de exemplo
INSERT INTO chamados (usuario_id, equipamento_id, tecnico_id, descricao, prioridade, status, data_abertura) VALUES
(3, 1, 2, 'Computador não liga. Nenhum sinal de energia ao pressionar o botão power.',       'alta',  'em_andamento', NOW() - INTERVAL 2  HOUR),
(2, 3, 2, 'Impressora não imprime. Fila de impressão acumula mas nada sai.',                 'media', 'aberto',       NOW() - INTERVAL 1  DAY),
(3, 2, NULL,'Notebook com tela piscando intermitentemente.',                                 'media', 'aberto',       NOW() - INTERVAL 3  HOUR),
(2, 1, 2, 'Computador reiniciando sozinho a cada hora.',                                     'alta',  'resolvido',    NOW() - INTERVAL 5  DAY),
(3, 5, 2, 'Teclado com algumas teclas sem resposta.',                                        'baixa', 'fechado',      NOW() - INTERVAL 10 DAY);

UPDATE chamados SET data_fechamento = NOW() - INTERVAL 4  DAY WHERE id = 4;
UPDATE chamados SET data_fechamento = NOW() - INTERVAL 9  DAY WHERE id = 5;

-- Manutenções
INSERT INTO manutencoes (chamado_id, descricao, tempo_gasto, data_manutencao) VALUES
(1, 'Verificado: fonte ATX queimada. Substituída por nova. Equipamento voltou a funcionar normalmente.', 45, NOW() - INTERVAL 1 HOUR),
(4, 'Identificado superaquecimento. Limpeza interna, troca de pasta térmica e atualização de BIOS.',     90, NOW() - INTERVAL 4 DAY),
(5, 'Teclado substituído por novo periférico USB. Problema resolvido.',                                  20, NOW() - INTERVAL 9 DAY);

-- Peças utilizadas
INSERT INTO pecas_utilizadas (manutencao_id, peca_id, quantidade) VALUES
(1, 3, 1),
(3, 4, 1);

-- Atualiza estoque real (descontando o que foi usado acima)
UPDATE pecas SET quantidade = quantidade - 1 WHERE id = 3;
UPDATE pecas SET quantidade = quantidade - 1 WHERE id = 4;

-- Base de conhecimento
INSERT INTO base_conhecimento (titulo, problema, solucao, autor_id, visualizacoes) VALUES
('Computador não liga - Verificação de fonte',
 'Desktop não liga, sem sinal de energia ao pressionar o botão power. LED da placa não acende.',
 'Verificar: 1) Cabo de energia na tomada e na fonte; 2) Testar em outra tomada; 3) Verificar fusível; 4) Testar fonte com voltímetro; 5) Substituir fonte se confirmar defeito. Tempo médio: 45 min.',
 2, 47),

('Impressora HP não imprime - Solução completa',
 'Impressora HP LaserJet não imprime mesmo com papel e toner. Fila de impressão acumula trabalhos pendentes.',
 'Passos: 1) Reiniciar impressora e PC; 2) Limpar fila via services.msc > Print Spooler > Stop > Limpar spool > Start; 3) Verificar cabo USB/rede; 4) Reinstalar driver do site HP; 5) Verificar nível do toner.',
 2, 35),

('Notebook com tela piscando - Diagnóstico',
 'Tela do notebook pisca/flicker intermitentemente. Problema pode ser na tela, cabo ou placa.',
 'Verificar: 1) Conectar monitor externo - se OK, problema é na tela/cabo; 2) Verificar taxa de atualização (60Hz mín.); 3) Atualizar driver de vídeo; 4) Se piorar ao mover tampa, substituir cabo; 5) Orçar tela nova se cabo OK.',
 2, 22),

('Superaquecimento de desktop - Manutenção preventiva',
 'Computador desliga sozinho após uso prolongado ou durante processos pesados. Temperatura elevada.',
 'Procedimento: 1) Remover tampa lateral; 2) Limpar com ar comprimido; 3) Remover cooler; 4) Limpar pasta térmica; 5) Aplicar pasta nova; 6) Reinstalar cooler; 7) Verificar todas as ventoinhas.',
 2, 58);
