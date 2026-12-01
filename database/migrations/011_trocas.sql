-- Tarefa 8.2 do plano de trabalho: trocas solidarias (RF027). As duas
-- pontas (item entregue/recebido) movimentam o estoque via
-- estoque_movimentar(), tipo 'troca'.
CREATE TABLE trocas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  data_troca DATE NOT NULL,
  parceiro VARCHAR(150) NOT NULL,
  item_entregue_id INT NOT NULL,
  qtd_entregue DECIMAL(12,3) NOT NULL,
  item_recebido_id INT NOT NULL,
  qtd_recebida DECIMAL(12,3) NOT NULL,
  observacao VARCHAR(255) NULL,
  usuario_id INT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_entregue_id) REFERENCES itens(id),
  FOREIGN KEY (item_recebido_id) REFERENCES itens(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
