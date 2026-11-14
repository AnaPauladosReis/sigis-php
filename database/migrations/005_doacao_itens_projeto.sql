-- Tarefa 5.2 do plano de trabalho: projeto e vidas impactadas por item da
-- doacao (opcao A), para doacoes com itens de projetos diferentes aparecerem
-- corretamente em todas as fatias do grafico de distribuicao.
ALTER TABLE doacao_itens ADD COLUMN projeto_id INT NULL;
ALTER TABLE doacao_itens ADD COLUMN vidas_impactadas DECIMAL(10,1) NOT NULL DEFAULT 0;

UPDATE doacao_itens di
JOIN itens i ON i.id = di.item_id
SET di.projeto_id = i.projeto_id,
    di.vidas_impactadas = ROUND(di.quantidade * i.multiplicador, 1);

ALTER TABLE doacao_itens ADD CONSTRAINT doacao_itens_projeto_fk FOREIGN KEY (projeto_id) REFERENCES projetos(id);
