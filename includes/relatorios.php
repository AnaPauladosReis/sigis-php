<?php
/**
 * Relatorios gerenciais compartilhados entre a exportacao CSV
 * (relatorios_exportar.php) e a visualizacao para impressao
 * (relatorios_visualizar.php).
 */

function relatorio_titulos() {
    return array(
        'projetos' => 'Projetos Sociais',
        'instituicoes' => 'Instituições Atendidas',
        'entradas' => 'Entradas de Materiais',
        'producao' => 'Produção Social',
        'doacoes' => 'Doações Realizadas',
        'vidas' => 'Vidas Impactadas',
        'movimentacoes' => 'Movimentações de Estoque',
        'residuos_projeto' => 'Resíduos Reaproveitados por Projeto',
    );
}

/** Monta a condicao de periodo para uma coluna de data, se houver filtro ($prefixo 'WHERE' ou 'AND' para entrar num JOIN). */
function relatorio_periodo_condicao($coluna, $dataInicio, $dataFim, $prefixo = 'WHERE') {
    $condicoes = array();
    $params = array();
    if ($dataInicio) { $condicoes[] = "$coluna >= ?"; $params[] = $dataInicio; }
    if ($dataFim) { $condicoes[] = "$coluna <= ?"; $params[] = $dataFim; }
    if (!count($condicoes)) {
        return array('', array());
    }
    return array($prefixo . ' ' . implode(' AND ', $condicoes), $params);
}

/** Busca as linhas de um relatorio, aplicando o filtro de periodo quando o relatorio tiver uma data (RF018, RF023, RN025). */
function relatorio_buscar(PDO $pdo, $tipo, $dataInicio, $dataFim) {
    switch ($tipo) {
        case 'projetos':
            $sql = "SELECT p.nome AS Projeto, g.nome AS Grupo, p.status AS Status, p.descricao AS Descricao
                    FROM projetos p LEFT JOIN grupos_impacto g ON g.id = p.grupo_id ORDER BY p.nome";
            $params = array();
            break;

        case 'instituicoes':
            $sql = "SELECT nome AS Instituicao, razao_social AS Razao_Social, cnpj AS CNPJ, bairro AS Bairro, responsavel AS Responsavel, tipo AS Tipo, IF(acolhimento,'Sim','Nao') AS Acolhimento
                    FROM instituicoes ORDER BY nome";
            $params = array();
            break;

        case 'entradas':
            list($where, $params) = relatorio_periodo_condicao('e.data_entrada', $dataInicio, $dataFim);
            $sql = "SELECT e.data_entrada AS Data, COALESCE(o.nome, e.origem) AS Origem, o.categoria AS Categoria_Origem, p.nome AS Projeto, i.nome AS Item, e.quantidade AS Quantidade, i.unidade AS Unidade, e.peso AS Peso_kg
                    FROM entradas e LEFT JOIN origens o ON o.id = e.origem_id LEFT JOIN projetos p ON p.id = e.projeto_id JOIN itens i ON i.id = e.item_id
                    $where ORDER BY e.data_entrada DESC";
            break;

        case 'producao':
            list($where, $params) = relatorio_periodo_condicao('pr.data_producao', $dataInicio, $dataFim);
            $sql = "SELECT pr.data_producao AS Data, p.nome AS Projeto, i.nome AS Material_Consumido, pr.qtd_consumida AS Qtd_Consumida_kg, pr.produto_gerado AS Produto_Gerado, pr.quantidade_gerada AS Quantidade_Gerada, pr.unidade_gerada AS Unidade, pr.residuo_kg AS Residuo_kg
                    FROM producoes pr LEFT JOIN projetos p ON p.id = pr.projeto_id LEFT JOIN itens i ON i.id = pr.item_consumido_id
                    $where ORDER BY pr.data_producao DESC";
            break;

        case 'doacoes':
            list($where, $params) = relatorio_periodo_condicao('d.data_doacao', $dataInicio, $dataFim);
            $sql = "SELECT d.data_doacao AS Data, i.nome AS Instituicao, p.nome AS Projeto, d.vidas_impactadas AS Vidas_Impactadas, t.numero AS Termo
                    FROM doacoes d JOIN instituicoes i ON i.id = d.instituicao_id LEFT JOIN projetos p ON p.id = d.projeto_id LEFT JOIN termos t ON t.doacao_id = d.id
                    $where ORDER BY d.data_doacao DESC";
            break;

        case 'vidas':
            // o filtro de periodo entra na condicao do LEFT JOIN, nao no WHERE, para
            // que instituicoes sem doacao no periodo continuem aparecendo com total 0.
            list($juncao, $params) = relatorio_periodo_condicao('d.data_doacao', $dataInicio, $dataFim, 'AND');
            $sql = "SELECT i.nome AS Instituicao, COUNT(d.id) AS Qtd_Doacoes, COALESCE(SUM(d.vidas_impactadas),0) AS Total_Vidas_Impactadas
                    FROM instituicoes i LEFT JOIN doacoes d ON d.instituicao_id = i.id $juncao
                    GROUP BY i.id, i.nome ORDER BY Total_Vidas_Impactadas DESC";
            break;

        case 'movimentacoes':
            list($where, $params) = relatorio_periodo_condicao('DATE(m.criado_em)', $dataInicio, $dataFim);
            $sql = "SELECT m.criado_em AS Data, i.nome AS Item, m.tipo AS Tipo, m.quantidade AS Quantidade, i.unidade AS Unidade, m.saldo_apos AS Saldo_Apos, m.motivo AS Motivo, COALESCE(u.nome,'—') AS Usuario
                    FROM movimentacoes m JOIN itens i ON i.id = m.item_id LEFT JOIN usuarios u ON u.id = m.usuario_id
                    $where ORDER BY m.criado_em DESC";
            break;

        case 'residuos_projeto':
            list($where, $params) = relatorio_periodo_condicao('pr.data_producao', $dataInicio, $dataFim);
            $sql = "SELECT COALESCE(p.nome, 'Sem projeto') AS Projeto, COUNT(pr.id) AS Qtd_Producoes, COALESCE(SUM(pr.residuo_kg),0) AS Total_Residuo_kg
                    FROM producoes pr LEFT JOIN projetos p ON p.id = pr.projeto_id
                    $where GROUP BY p.id, p.nome ORDER BY Total_Residuo_kg DESC";
            break;

        default:
            return null;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
