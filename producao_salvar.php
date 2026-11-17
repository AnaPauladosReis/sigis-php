<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('operacoes');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('producao.php');
}
csrf_check();

$data = $_POST['data_producao'];
$projetoId = !empty($_POST['projeto_id']) ? (int)$_POST['projeto_id'] : null;
$itemId = (int)$_POST['item_consumido_id'];
$qtdConsumida = (float)$_POST['qtd_consumida'];
$itemGeradoId = (int)$_POST['item_gerado_id'];
$qtdGerada = (float)$_POST['quantidade_gerada'];
$residuo = ($_POST['residuo_kg'] !== '') ? (float)$_POST['residuo_kg'] : 0;

if (!validar_data($data)) {
    flash_set('Informe uma data válida (não futura).', 'danger');
    redirect('producao.php');
}
if (!existe_id($pdo, 'itens', $itemId)) {
    flash_set('Item consumido inválido.', 'danger');
    redirect('producao.php');
}
if (!validar_numero_positivo($qtdConsumida)) {
    flash_set('Informe uma quantidade consumida válida.', 'danger');
    redirect('producao.php');
}
if (!validar_numero_positivo($qtdGerada)) {
    flash_set('Informe uma quantidade gerada válida.', 'danger');
    redirect('producao.php');
}
if (!existe_id($pdo, 'itens', $itemGeradoId)) {
    flash_set('Produto gerado inválido.', 'danger');
    redirect('producao.php');
}
if ($projetoId !== null && !existe_id($pdo, 'projetos', $projetoId)) {
    flash_set('Projeto inválido.', 'danger');
    redirect('producao.php');
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT nome, unidade FROM itens WHERE id = ?');
    $stmt->execute(array($itemGeradoId));
    $itemGerado = $stmt->fetch();

    $stmt = $pdo->prepare('INSERT INTO producoes (data_producao, projeto_id, item_consumido_id, qtd_consumida, produto_gerado, item_gerado_id, quantidade_gerada, unidade_gerada, residuo_kg, criado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($data, $projetoId, $itemId, $qtdConsumida, $itemGerado['nome'], $itemGeradoId, $qtdGerada, $itemGerado['unidade'], $residuo, $_SESSION['user_id']));
    $producaoId = (int)$pdo->lastInsertId();

    estoque_movimentar($pdo, $itemId, -$qtdConsumida, 'producao_consumo', 'producao', $producaoId);
    estoque_movimentar($pdo, $itemGeradoId, $qtdGerada, 'producao_gerado', 'producao', $producaoId);
    auditar($pdo, 'criar', 'producoes', $producaoId, null, array(
        'data_producao' => $data, 'projeto_id' => $projetoId, 'item_consumido_id' => $itemId,
        'qtd_consumida' => $qtdConsumida, 'item_gerado_id' => $itemGeradoId,
        'quantidade_gerada' => $qtdGerada, 'residuo_kg' => $residuo,
    ));

    $pdo->commit();
    flash_set('Produção registrada e estoque atualizado.');
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    flash_set('Saldo insuficiente em estoque para essa produção.', 'danger');
} catch (Exception $ex) {
    $pdo->rollBack();
    error_log($ex->getMessage());
    flash_set('Não foi possível registrar a produção. Tente novamente.', 'danger');
}

redirect('producao.php');
