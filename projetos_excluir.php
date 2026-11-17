<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('cadastros');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('projetos.php');
}
csrf_check();

$id = (int)$_POST['id'];

$stmt = $pdo->prepare('SELECT nome, descricao, grupo_id, status FROM projetos WHERE id = ?');
$stmt->execute(array($id));
$antes = $stmt->fetch();

try {
    $stmt = $pdo->prepare('DELETE FROM projetos WHERE id = ?');
    $stmt->execute(array($id));
    auditar($pdo, 'excluir', 'projetos', $id, $antes ?: null, null);
    flash_set('Projeto excluído com sucesso.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('Não é possível excluir: há itens, entradas, produções ou doações vinculadas a este projeto.', 'danger');
    } else {
        throw $e;
    }
}

redirect('projetos.php');
