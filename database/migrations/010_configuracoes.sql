-- Tarefa 8.1 do plano de trabalho: configuracoes do sistema (RF022). Os
-- dados do termo (regional, cidade, signatario) e o numero inicial do termo
-- deixam de ser fixos em termo.php/doacoes.php e passam a ser editaveis
-- pela tela configuracoes.php (Administrador).
CREATE TABLE configuracoes (
  chave VARCHAR(50) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO configuracoes (chave, valor) VALUES
('termo_regional', 'Regional Norte Nordeste'),
('termo_cidade', 'Joinville'),
('termo_signatario_nome', 'Simone Brandão'),
('termo_signatario_cargo', 'Interlocutora da Responsabilidade Social e Cultura SESI'),
('termo_numero_inicial', '1');
