<?php
/**
 * Executor de testes simples, em PHP puro e sem Composer (tarefa 9.2).
 * Roda os testes unitarios das regras de negocio (includes/regras.php) e um
 * teste de integracao contra um banco de teste descartavel ("sigis_test"),
 * recriado do zero a cada execucao a partir de database/schema.sql.
 *
 * Uso: php tests/run.php
 * Variaveis de ambiente (as mesmas do config/db.php, mais DB_ROOT_PASS para
 * criar/derrubar o banco de teste): DB_HOST, DB_ROOT_PASS (ou DB_PASS).
 */

require_once __DIR__ . '/../includes/regras.php';
require_once __DIR__ . '/../includes/estoque.php';

$GLOBALS['testesOk'] = 0;
$GLOBALS['testesFalha'] = 0;
$GLOBALS['falhas'] = array();

function assert_igual($esperado, $real, $mensagem) {
    if ($esperado == $real) {
        $GLOBALS['testesOk']++;
    } else {
        $GLOBALS['testesFalha']++;
        $GLOBALS['falhas'][] = $mensagem . ' (esperado: ' . var_export($esperado, true) . ', obtido: ' . var_export($real, true) . ')';
    }
}

function assert_verdadeiro($valor, $mensagem) {
    assert_igual(true, (bool)$valor, $mensagem);
}

function assert_falso($valor, $mensagem) {
    assert_igual(false, (bool)$valor, $mensagem);
}

/** Verifica se $callback lanca uma excecao da classe $classeExcecao. */
function assert_lanca($callback, $classeExcecao, $mensagem) {
    try {
        $callback();
        $GLOBALS['testesFalha']++;
        $GLOBALS['falhas'][] = $mensagem . " (esperava $classeExcecao, nenhuma excecao foi lancada)";
    } catch (Exception $ex) {
        if ($ex instanceof $classeExcecao) {
            $GLOBALS['testesOk']++;
        } else {
            $GLOBALS['testesFalha']++;
            $GLOBALS['falhas'][] = $mensagem . " (esperava $classeExcecao, obtido " . get_class($ex) . ')';
        }
    }
}

// =================================================================
// Calculo de vidas impactadas (RN: quantidade x multiplicador)
// =================================================================
assert_igual(9.5, calcular_vidas(array(
    array('quantidade' => 2, 'multiplicador' => 1),
    array('quantidade' => 3, 'multiplicador' => 2.5),
)), 'calcular_vidas soma quantidade x multiplicador de cada item');

assert_igual(0.0, calcular_vidas(array()), 'calcular_vidas de uma lista vazia e zero');

assert_igual(1.3, calcular_vidas(array(
    array('quantidade' => 0.4, 'multiplicador' => 3.25),
)), 'calcular_vidas arredonda para 1 casa decimal');

// =================================================================
// Numeracao do termo (RN: "NNN/AAAA", reinicia a cada virada de ano)
// =================================================================
assert_igual('001/2026', proximo_numero_termo(array(), '2026'), 'primeiro termo do ano comeca em 001');
assert_igual('003/2026', proximo_numero_termo(array('001/2026', '002/2026'), '2026'), 'proximo termo soma 1 ao maior numero ja emitido no ano');
assert_igual('001/2026', proximo_numero_termo(array('015/2025', '020/2025'), '2026'), 'termos de anos anteriores nao afetam a numeracao do ano novo (virada de ano)');
assert_igual('011/2026', proximo_numero_termo(array('010/2026', '003/2025', '099/2027'), '2026'), 'ignora numeros de outros anos mesmo misturados na lista');

// Numero inicial configuravel (tarefa 8.1): so vale enquanto nao ha nenhum termo no ano.
assert_igual('050/2026', proximo_numero_termo(array(), '2026', 50), 'numero inicial configurado e usado no primeiro termo do ano');
assert_igual('051/2026', proximo_numero_termo(array('050/2026'), '2026', 50), 'com termos ja emitidos, o numero inicial e ignorado e a sequencia continua normalmente');
assert_igual('001/2026', proximo_numero_termo(array(), '2026', 0), 'numero inicial invalido (0 ou negativo) cai para 1');

// =================================================================
// Validacao de CNPJ
// =================================================================
assert_verdadeiro(validar_cnpj('11.222.333/0001-81'), 'CNPJ valido com mascara e aceito');
assert_verdadeiro(validar_cnpj('11222333000181'), 'CNPJ valido sem mascara e aceito');
assert_falso(validar_cnpj('11.111.111/1111-11'), 'CNPJ com todos os digitos iguais e invalido');
assert_falso(validar_cnpj('11.222.333/0001-82'), 'CNPJ com digito verificador errado e invalido');
assert_falso(validar_cnpj('123'), 'CNPJ com poucos digitos e invalido');

// =================================================================
// Extensao do upload de evidencia a partir do mime type
// =================================================================
assert_igual('jpg', extensao_por_mime('image/jpeg'), 'image/jpeg vira extensao .jpg');
assert_igual('pdf', extensao_por_mime('application/pdf'), 'application/pdf vira extensao .pdf');
assert_igual(null, extensao_por_mime('application/zip'), 'mime nao suportado retorna null');

// =================================================================
// Matriz de permissoes por perfil (tarefa 3.1)
// =================================================================
assert_verdadeiro(pode('Administrador', 'doacoes'), 'Administrador pode direcionar doacao');
assert_falso(pode('Gestor', 'doacoes'), 'Gestor nao pode direcionar doacao');
assert_falso(pode('Colaborador', 'doacoes'), 'Colaborador nao pode direcionar doacao');
assert_verdadeiro(pode('Colaborador', 'operacoes'), 'Colaborador pode registrar entradas/producao/evidencias');
assert_falso(pode('Gestor', 'operacoes'), 'Gestor nao pode registrar entradas/producao/evidencias');
assert_verdadeiro(pode('Administrador', 'admin'), 'Administrador pode gerenciar usuarios e auditoria');
assert_falso(pode('Colaborador', 'admin'), 'Colaborador nao pode gerenciar usuarios e auditoria');
assert_verdadeiro(pode('Gestor', 'consultas'), 'acao fora da matriz (ex.: consultas) libera qualquer perfil logado');
assert_falso(pode(null, 'admin'), 'sem perfil (deslogado) nao pode acoes restritas');

// =================================================================
// Integracao: saldo de estoque nunca fica negativo (banco de teste)
// =================================================================
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbRootPass = getenv('DB_ROOT_PASS') ?: (getenv('DB_PASS') ?: '');

try {
    $pdoRoot = new PDO("mysql:host={$dbHost};charset=utf8mb4", 'root', $dbRootPass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ));
    $pdoRoot->exec('DROP DATABASE IF EXISTS sigis_test');
    $pdoRoot->exec('CREATE DATABASE sigis_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdoTest = new PDO("mysql:host={$dbHost};dbname=sigis_test;charset=utf8mb4", 'root', $dbRootPass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));

    // Mesmo schema de producao, so tirando o CREATE DATABASE/USE (o teste usa sigis_test).
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    $schema = preg_replace('/^CREATE DATABASE.*$/m', '', $schema);
    $schema = preg_replace('/^USE sigis;$/m', '', $schema);
    $pdoTest->exec($schema);

    // Item minimo isolado para o teste, sem depender dos dados de seed.
    $pdoTest->exec("INSERT INTO grupos_impacto (id, nome, cor) VALUES (9000, 'Grupo de teste', '#000000')");
    $pdoTest->exec("INSERT INTO itens (id, grupo_id, nome, unidade, peso_unitario, multiplicador) VALUES (9000, 9000, 'Item de teste', 'un', 0, 1)");
    $pdoTest->exec('INSERT INTO estoque (item_id, saldo, minimo) VALUES (9000, 5, 0)');

    assert_lanca(function () use ($pdoTest) {
        estoque_movimentar($pdoTest, 9000, -10, 'ajuste');
    }, 'RuntimeException', 'estoque_movimentar recusa uma saida maior que o saldo disponivel');

    $stmt = $pdoTest->prepare('SELECT saldo FROM estoque WHERE item_id = ?');
    $stmt->execute(array(9000));
    assert_igual(5.0, (float)$stmt->fetchColumn(), 'saldo permanece inalterado apos a tentativa recusada');

    estoque_movimentar($pdoTest, 9000, -5, 'ajuste');
    $stmt->execute(array(9000));
    assert_igual(0.0, (float)$stmt->fetchColumn(), 'estoque_movimentar aceita deixar o saldo exatamente em zero');

    assert_lanca(function () use ($pdoTest) {
        estoque_movimentar($pdoTest, 9000, -0.001, 'ajuste');
    }, 'RuntimeException', 'estoque_movimentar recusa deixar o saldo negativo mesmo por uma fracao minima');

    $pdoRoot->exec('DROP DATABASE sigis_test');
} catch (PDOException $ex) {
    echo "Aviso: nao foi possivel preparar o banco de teste sigis_test (" . $ex->getMessage() . "). Pulando os testes de integracao.\n";
}

// =================================================================
echo "\n{$GLOBALS['testesOk']} teste(s) passaram, {$GLOBALS['testesFalha']} falharam.\n";
foreach ($GLOBALS['falhas'] as $falha) {
    echo "  FALHOU: {$falha}\n";
}
exit($GLOBALS['testesFalha'] > 0 ? 1 : 0);
