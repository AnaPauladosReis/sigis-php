<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('itens');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('estoque.php');
}
csrf_check();

$itemId = (int)$_POST['item_id'];
$delta = (float)$_POST['delta'];
$motivo = trim($_POST['motivo']);

if (!existe_id($pdo, 'itens', $itemId)) {
    flash_set('Item inválido.', 'danger');
    redirect('estoque.php');
}
if ($delta == 0) {
    flash_set('Informe uma quantidade diferente de zero.', 'danger');
    redirect('estoque.php');
}
if ($motivo === '') {
    flash_set('Informe o motivo do ajuste.', 'danger');
    redirect('estoque.php');
}

$pdo->beginTransaction();
try {
    estoque_movimentar($pdo, $itemId, $delta, 'ajuste', null, null, $motivo);
    $pdo->commit();
    flash_set('Estoque ajustado com sucesso.');
} catch (RuntimeException $ex) {
    $pdo->rollBack();
    flash_set('Esse ajuste deixaria o saldo negativo.', 'danger');
} catch (Exception $ex) {
    $pdo->rollBack();
    error_log($ex->getMessage());
    flash_set('Não foi possível ajustar o estoque. Tente novamente.', 'danger');
}

redirect('estoque.php');
