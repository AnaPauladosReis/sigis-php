-- Tarefa 5.3 do plano de trabalho: evidencias ganham vinculo com a doacao,
-- descricao, tipo (foto/documento) e quem enviou.
ALTER TABLE evidencias
  ADD COLUMN doacao_id INT NULL,
  ADD COLUMN descricao VARCHAR(255) NULL,
  ADD COLUMN tipo VARCHAR(20) NOT NULL DEFAULT 'foto',
  ADD COLUMN enviado_por INT NULL,
  ADD COLUMN criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE evidencias
  ADD CONSTRAINT evidencias_doacao_fk FOREIGN KEY (doacao_id) REFERENCES doacoes(id),
  ADD CONSTRAINT evidencias_enviado_por_fk FOREIGN KEY (enviado_por) REFERENCES usuarios(id);
