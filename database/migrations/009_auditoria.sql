-- Tarefa 6.1 do plano de trabalho: log de auditoria (RF020, RN030, RN034,
-- RNF008). antes/depois guardam o estado relevante do registro como JSON,
-- para reconstituir o que mudou (ex.: multiplicador antigo e novo, RN023).

CREATE TABLE auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  acao VARCHAR(20) NOT NULL,
  entidade VARCHAR(40) NOT NULL,
  entidade_id INT NULL,
  antes JSON NULL,
  depois JSON NULL,
  ip VARCHAR(45) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  INDEX idx_auditoria_usuario (usuario_id),
  INDEX idx_auditoria_entidade (entidade),
  INDEX idx_auditoria_acao (acao),
  INDEX idx_auditoria_criado_em (criado_em)
) ENGINE=InnoDB;
