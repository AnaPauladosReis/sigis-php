<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/relatorios.php';
require_login();

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$arquivos = array(
    'projetos' => 'projetos_sociais.csv',
    'instituicoes' => 'instituicoes_atendidas.csv',
    'entradas' => 'entradas_materiais.csv',
    'producao' => 'producao_social.csv',
    'doacoes' => 'doacoes_realizadas.csv',
    'vidas' => 'vidas_impactadas.csv',
    'movimentacoes' => 'movimentacoes_estoque.csv',
    'residuos_projeto' => 'residuos_por_projeto.csv',
);

if (!isset($arquivos[$tipo])) {
    flash_set('Relatório inválido.', 'danger');
    redirect('evidencias.php');
}

$rows = relatorio_buscar($pdo, $tipo, $dataInicio, $dataFim);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $arquivos[$tipo] . '"');

// Evita injecao de formulas: um valor cadastrado como "=1+1" nao pode ser
// interpretado como formula ao abrir o CSV no Excel/Sheets.
function csv_valor_seguro($valor) {
    $valor = (string)$valor;
    if ($valor !== '' && strpbrk($valor[0], "=+-@\t\r") !== false) {
        return "'" . $valor;
    }
    return $valor;
}

$out = fopen('php://output', 'w');
fputs($out, "\xEF\xBB\xBF"); // BOM para abrir corretamente no Excel
if (count($rows)) {
    fputcsv($out, array_keys($rows[0]), ';');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_valor_seguro', $row), ';');
    }
} else {
    fputcsv($out, array('Sem dados para este relatório'), ';');
}
fclose($out);
exit;
