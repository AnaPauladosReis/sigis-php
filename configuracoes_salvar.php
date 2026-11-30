<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('configuracoes.php');
}
csrf_check();

$campos = array('termo_regional', 'termo_cidade', 'termo_signatario_nome', 'termo_signatario_cargo', 'termo_numero_inicial');

$novos = array();
foreach ($campos as $chave) {
    $novos[$chave] = trim((string)($_POST[$chave] ?? ''));
}

if (in_array('', $novos, true)) {
    flash_set('Preencha todos os campos.', 'danger');
    redirect('configuracoes.php');
}
if (!ctype_digit($novos['termo_numero_inicial']) || (int)$novos['termo_numero_inicial'] < 1) {
    flash_set('Número inicial do termo precisa ser um número inteiro maior ou igual a 1.', 'danger');
    redirect('configuracoes.php');
}

$antigos = array();
foreach ($campos as $chave) {
    $antigos[$chave] = config_get($pdo, $chave);
}

$stmt = $pdo->prepare('UPDATE configuracoes SET valor = ? WHERE chave = ?');
foreach ($novos as $chave => $valor) {
    $stmt->execute(array($valor, $chave));
}

if ($antigos !== $novos) {
    auditar($pdo, 'editar', 'configuracoes', null, $antigos, $novos);
}

flash_set('Configurações salvas com sucesso.');
redirect('configuracoes.php');
