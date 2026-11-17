<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('itens');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('grupos.php');
}
csrf_check();

$grupoId = (int)$_POST['grupo_id'];
$nome = trim($_POST['nome']);
$unidade = trim($_POST['unidade']);
$peso = (float)$_POST['peso_unitario'];
$mult = (float)$_POST['multiplicador'];
$projetoId = !empty($_POST['projeto_id']) ? (int)$_POST['projeto_id'] : null;

if ($nome === '' || $unidade === '') {
    flash_set('Preencha nome e unidade do item.', 'danger');
    redirect('grupos.php');
}
if (!existe_id($pdo, 'grupos_impacto', $grupoId)) {
    flash_set('Grupo de impacto inválido.', 'danger');
    redirect('grupos.php');
}
if ($projetoId !== null && !existe_id($pdo, 'projetos', $projetoId)) {
    flash_set('Projeto inválido.', 'danger');
    redirect('grupos.php');
}
if (!validar_numero_positivo($mult)) {
    flash_set('Informe um multiplicador de vidas maior que zero.', 'danger');
    redirect('grupos.php');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare('INSERT INTO itens (grupo_id, projeto_id, nome, unidade, peso_unitario, multiplicador) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute(array($grupoId, $projetoId, $nome, $unidade, $peso, $mult));
$itemId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare('INSERT INTO estoque (item_id, saldo, minimo) VALUES (?, 0, 0)');
$stmt->execute(array($itemId));
$pdo->commit();

auditar($pdo, 'criar', 'itens', $itemId, null, array(
    'nome' => $nome, 'unidade' => $unidade, 'peso_unitario' => $peso,
    'multiplicador' => $mult, 'grupo_id' => $grupoId, 'projeto_id' => $projetoId,
));

flash_set('Item "' . $nome . '" cadastrado com sucesso.');
redirect('grupos.php');
