-- Tarefa 5.1 do plano de trabalho: produto gerado na producao social passa
-- a ser sempre um item ja cadastrado (decisao da Ana), para entrar no
-- estoque e poder ser doado depois. Mantem produto_gerado/unidade_gerada
-- por enquanto, preenchidas a partir do item selecionado.
ALTER TABLE producoes ADD COLUMN item_gerado_id INT NULL;

UPDATE producoes p
JOIN itens i ON LOWER(TRIM(i.nome)) = LOWER(TRIM(p.produto_gerado))
SET p.item_gerado_id = i.id
WHERE p.produto_gerado IS NOT NULL AND p.produto_gerado <> '';

ALTER TABLE producoes ADD CONSTRAINT producoes_item_gerado_fk FOREIGN KEY (item_gerado_id) REFERENCES itens(id);
