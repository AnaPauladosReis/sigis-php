<?php
/**
 * Configuracao de conexao com o banco de dados MySQL.
 */

// Sem isso, date()/time() usam o timezone padrao do PHP (UTC na Hostinger),
// adiantando "hoje" em ate 3h em relacao ao horario de Brasilia (ex.: 21h
// locais ja viram "amanha" para a aplicacao). Afeta data padrao dos
// formularios, validar_data() (rejeita data futura) e o filtro "mes/ano
// atual" do dashboard.
date_default_timezone_set('America/Sao_Paulo');

$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_NAME = getenv('DB_NAME') ?: 'sigis';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_CHARSET = 'utf8mb4';

// Override local nao versionado, para hospedagens compartilhadas sem suporte a variaveis de ambiente.
if (is_file(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

try {
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset={$DB_CHARSET}";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ));
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Erro ao conectar ao banco de dados.');
}
