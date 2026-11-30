<?php
/**
 * Cria o primeiro administrador em producao (tarefa 10.2). Producao nao deve
 * ter um usuario padrao com senha conhecida (ver database/schema.sql); este
 * script e a forma de criar o primeiro acesso, fora do navegador.
 *
 * Uso (via SSH, uma unica vez por instalacao):
 *   php scripts/criar_admin.php "Nome Completo" email@dominio.com.br
 */

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';

if ($argc !== 3) {
    fwrite(STDERR, "Uso: php scripts/criar_admin.php \"Nome Completo\" email@dominio.com.br\n");
    exit(1);
}

$nome = trim($argv[1]);
$email = trim($argv[2]);

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Nome ou e-mail invalido.\n");
    exit(1);
}

$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
$stmt->execute(array($email));
if ($stmt->fetch()) {
    fwrite(STDERR, "Ja existe um usuario cadastrado com esse e-mail.\n");
    exit(1);
}

$senhaTemporaria = gerar_senha_temporaria();
$hash = password_hash($senhaTemporaria, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, trocar_senha) VALUES (?, ?, ?, ?, 1, 1)');
$stmt->execute(array($nome, $email, $hash, 'Administrador'));

if (!isset($_SESSION)) {
    $_SESSION = array();
}
auditar($pdo, 'criar', 'usuarios', (int)$pdo->lastInsertId(), null, array('nome' => $nome, 'email' => $email, 'perfil' => 'Administrador', 'origem' => 'scripts/criar_admin.php'));

echo "Administrador \"{$nome}\" criado.\n";
echo "E-mail: {$email}\n";
echo "Senha temporaria: {$senhaTemporaria}\n";
echo "Sera exigida a troca de senha no primeiro acesso.\n";
