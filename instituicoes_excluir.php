<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('cadastros');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('instituicoes.php');
}
csrf_check();

$id = (int)$_POST['id'];

$stmt = $pdo->prepare('SELECT nome, razao_social, cnpj FROM instituicoes WHERE id = ?');
$stmt->execute(array($id));
$antes = $stmt->fetch();

try {
    $stmt = $pdo->prepare('DELETE FROM instituicoes WHERE id = ?');
    $stmt->execute(array($id));
    auditar($pdo, 'excluir', 'instituicoes', $id, $antes ?: null, null);
    flash_set('Instituição excluída com sucesso.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash_set('Não é possível excluir: há doações ou evidências vinculadas a esta instituição.', 'danger');
    } else {
        throw $e;
    }
}

redirect('instituicoes.php');
