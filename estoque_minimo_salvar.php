<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('itens');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('estoque.php');
}
csrf_check();

$itemId = (int)$_POST['item_id'];
$minimo = (float)$_POST['minimo'];

if ($minimo < 0) {
    flash_set('Informe um estoque mínimo válido.', 'danger');
    redirect('estoque.php');
}

$stmt = $pdo->prepare('SELECT minimo FROM estoque WHERE item_id = ?');
$stmt->execute(array($itemId));
$minimoAnterior = $stmt->fetchColumn();

$stmt = $pdo->prepare('UPDATE estoque SET minimo = ? WHERE item_id = ?');
$stmt->execute(array($minimo, $itemId));
auditar($pdo, 'atualizar', 'estoque', $itemId, array('minimo' => $minimoAnterior), array('minimo' => $minimo));

flash_set('Estoque mínimo atualizado.');
redirect('estoque.php');
