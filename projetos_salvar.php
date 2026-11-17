<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('cadastros');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('projetos.php');
}
csrf_check();

$nome = trim($_POST['nome']);
$descricao = trim($_POST['descricao']);
$grupoId = !empty($_POST['grupo_id']) ? (int)$_POST['grupo_id'] : null;

if ($nome === '') {
    flash_set('Informe o nome do projeto.', 'danger');
    redirect('projetos.php');
}
if ($grupoId !== null && !existe_id($pdo, 'grupos_impacto', $grupoId)) {
    flash_set('Grupo de impacto inválido.', 'danger');
    redirect('projetos.php');
}

$stmt = $pdo->prepare('INSERT INTO projetos (nome, descricao, grupo_id, status) VALUES (?, ?, ?, ?)');
$stmt->execute(array($nome, $descricao !== '' ? $descricao : 'Sem descrição.', $grupoId, 'Ativo'));
auditar($pdo, 'criar', 'projetos', (int)$pdo->lastInsertId(), null, array(
    'nome' => $nome, 'descricao' => $descricao, 'grupo_id' => $grupoId, 'status' => 'Ativo',
));

flash_set('Projeto "' . $nome . '" cadastrado com sucesso.');
redirect('projetos.php');
