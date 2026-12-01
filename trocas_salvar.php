<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('operacoes');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('trocas.php');
}
csrf_check();

$data = $_POST['data_troca'];
$parceiro = trim($_POST['parceiro']);
$itemEntregueId = (int)$_POST['item_entregue_id'];
$qtdEntregue = (float)$_POST['qtd_entregue'];
$itemRecebidoId = (int)$_POST['item_recebido_id'];
$qtdRecebida = (float)$_POST['qtd_recebida'];
$observacao = trim($_POST['observacao'] ?? '') !== '' ? trim($_POST['observacao']) : null;

if (!validar_data($data)) {
    flash_set('Informe uma data válida (não futura).', 'danger');
    redirect('trocas.php');
}
if ($parceiro === '') {
    flash_set('Informe o parceiro da troca.', 'danger');
    redirect('trocas.php');
}
if (!existe_id($pdo, 'itens', $itemEntregueId)) {
    flash_set('Material entregue inválido.', 'danger');
    redirect('trocas.php');
}
if (!existe_id($pdo, 'itens', $itemRecebidoId)) {
    flash_set('Material recebido inválido.', 'danger');
    redirect('trocas.php');
}
if (!validar_numero_positivo($qtdEntregue) || !validar_numero_positivo($qtdRecebida)) {
    flash_set('Informe quantidades válidas para os dois materiais.', 'danger');
    redirect('trocas.php');
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO trocas (data_troca, parceiro, item_entregue_id, qtd_entregue, item_recebido_id, qtd_recebida, observacao, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($data, $parceiro, $itemEntregueId, $qtdEntregue, $itemRecebidoId, $qtdRecebida, $observacao, $_SESSION['user_id']));
    $trocaId = (int)$pdo->lastInsertId();

    estoque_movimentar($pdo, $itemEntregueId, -$qtdEntregue, 'troca', 'troca', $trocaId);
    estoque_movimentar($pdo, $itemRecebidoId, $qtdRecebida, 'troca', 'troca', $trocaId);
    auditar($pdo, 'criar', 'trocas', $trocaId, null, array(
        'data_troca' => $data, 'parceiro' => $parceiro,
        'item_entregue_id' => $itemEntregueId, 'qtd_entregue' => $qtdEntregue,
        'item_recebido_id' => $itemRecebidoId, 'qtd_recebida' => $qtdRecebida,
    ));

    $pdo->commit();
    flash_set('Troca registrada e estoque atualizado.');
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    flash_set('Saldo insuficiente em estoque para entregar essa quantidade.', 'danger');
} catch (Exception $ex) {
    $pdo->rollBack();
    error_log($ex->getMessage());
    flash_set('Não foi possível registrar a troca. Tente novamente.', 'danger');
}

redirect('trocas.php');
