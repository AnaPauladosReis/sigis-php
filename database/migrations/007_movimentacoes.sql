-- Tarefa 5.4 do plano de trabalho: historico unificado de movimentacoes de
-- estoque. quantidade e sempre assinada (positiva = entrada no saldo,
-- negativa = saida), para que SUM(quantidade) por item bata com
-- estoque.saldo.

CREATE TABLE movimentacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  quantidade DECIMAL(12,3) NOT NULL,
  saldo_apos DECIMAL(12,3) NOT NULL,
  ref_tipo VARCHAR(30) NULL,
  ref_id INT NULL,
  motivo VARCHAR(255) NULL,
  usuario_id INT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES itens(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  INDEX idx_movimentacoes_item (item_id),
  INDEX idx_movimentacoes_tipo (tipo),
  INDEX idx_movimentacoes_criado_em (criado_em)
) ENGINE=InnoDB;

-- Backfill a partir das entradas ja gravadas.
INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, ref_id, usuario_id, criado_em)
SELECT item_id, 'entrada', quantidade, 0, 'entrada', id, criado_por, criado_em
FROM entradas;

-- Backfill do consumo e da geracao de cada producao.
INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, ref_id, usuario_id, criado_em)
SELECT item_consumido_id, 'producao_consumo', -qtd_consumida, 0, 'producao', id, criado_por, criado_em
FROM producoes WHERE item_consumido_id IS NOT NULL AND qtd_consumida IS NOT NULL;

INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, ref_id, usuario_id, criado_em)
SELECT item_gerado_id, 'producao_gerado', quantidade_gerada, 0, 'producao', id, criado_por, criado_em
FROM producoes WHERE item_gerado_id IS NOT NULL AND quantidade_gerada IS NOT NULL;

-- Backfill das doacoes ja confirmadas (uma linha por item da doacao).
INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, ref_id, usuario_id, criado_em)
SELECT di.item_id, 'doacao', -di.quantidade, 0, 'doacao', di.doacao_id, d.criado_por, d.criado_em
FROM doacao_itens di JOIN doacoes d ON d.id = di.doacao_id;

-- Concilia qualquer diferenca residual (ex.: estoque ajustado fora desse
-- historico) com um unico ajuste por item, datado antes de tudo o mais,
-- para que a soma das movimentacoes bata exatamente com estoque.saldo.
INSERT INTO movimentacoes (item_id, tipo, quantidade, saldo_apos, ref_tipo, motivo, criado_em)
SELECT es.item_id, 'ajuste', es.saldo - COALESCE(mv.soma, 0), 0, 'conciliacao_inicial', 'Conciliação inicial do histórico de movimentações', '2000-01-01 00:00:00'
FROM estoque es
LEFT JOIN (SELECT item_id, SUM(quantidade) AS soma FROM movimentacoes GROUP BY item_id) mv ON mv.item_id = es.item_id
WHERE ROUND(es.saldo - COALESCE(mv.soma, 0), 3) <> 0;

-- Recalcula saldo_apos em ordem cronologica por item.
UPDATE movimentacoes m
JOIN (
  SELECT id, SUM(quantidade) OVER (PARTITION BY item_id ORDER BY criado_em, id) AS saldo_calc
  FROM movimentacoes
) c ON c.id = m.id
SET m.saldo_apos = c.saldo_calc;
