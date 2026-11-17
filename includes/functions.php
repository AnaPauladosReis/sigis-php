<?php
/**
 * Funcoes utilitarias compartilhadas por todo o sistema.
 */

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $telasPermitidasComTrocaSenha = array('perfil.php', 'perfil_salvar.php', 'logout.php');
    if (!empty($_SESSION['user_trocar_senha']) && !in_array(basename($_SERVER['PHP_SELF']), $telasPermitidasComTrocaSenha, true)) {
        flash_set('Defina uma nova senha para continuar.', 'danger');
        header('Location: perfil.php');
        exit;
    }
}

function current_user() {
    return array(
        'id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
        'nome' => isset($_SESSION['user_nome']) ? $_SESSION['user_nome'] : '',
        'perfil' => isset($_SESSION['user_perfil']) ? $_SESSION['user_perfil'] : '',
    );
}

function fmt_num($n, $decimals = 0) {
    return number_format((float)$n, $decimals, ',', '.');
}

/** Formata um numero usando so as casas decimais necessarias (ate $maxDecimals), sem zeros a mais: 4.000 -> "4", 1.750 -> "1,75". */
function fmt_num_min($n, $maxDecimals = 3) {
    $n = round((float)$n, $maxDecimals);
    $decimals = $maxDecimals;
    for ($d = 0; $d <= $maxDecimals; $d++) {
        if (round($n, $d) === $n) {
            $decimals = $d;
            break;
        }
    }
    return number_format($n, $decimals, ',', '.');
}

/** Mesma ideia de fmt_num_min, mas com ponto decimal (sem separador de milhar) para usar em value="" de <input type="number">. */
function fmt_num_input($n, $maxDecimals = 3) {
    $n = round((float)$n, $maxDecimals);
    $decimals = $maxDecimals;
    for ($d = 0; $d <= $maxDecimals; $d++) {
        if (round($n, $d) === $n) {
            $decimals = $d;
            break;
        }
    }
    return number_format($n, $decimals, '.', '');
}

/** Formata uma data (Y-m-d ou timestamp) por extenso em pt-BR, ex.: "28 de janeiro de 2026". */
function fmt_data_extenso($data) {
    $meses = array(
        1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
        5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
        9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
    );
    $ts = is_numeric($data) ? (int)$data : strtotime($data);
    return date('j', $ts) . ' de ' . $meses[(int)date('n', $ts)] . ' de ' . date('Y', $ts);
}

/** Formata quantidade para o termo de doação: sem casas decimais quando inteiro, com unidade exceto "un". */
function fmt_qtd_termo($qtd, $unidade) {
    $qtd = (float)$qtd;
    $decimals = (floor($qtd) == $qtd) ? 0 : 2;
    $num = fmt_num($qtd, $decimals);
    return ($unidade && $unidade !== 'un') ? ($num . ' ' . $unidade) : $num;
}

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * Matriz de permissoes por perfil (tarefa 3.1, confirmada com a Ana a partir
 * da tabela de perfis do documento da GERSC). Acoes fora da matriz (ex.:
 * "consultas") nao tem restricao: qualquer perfil logado pode.
 */
function permissoes_matriz() {
    return array(
        'operacoes' => array('Colaborador', 'Administrador'), // entradas, producao, evidencias
        'cadastros' => array('Colaborador', 'Administrador'), // projetos, instituicoes, origens
        'doacoes' => array('Administrador'),                  // direcionar doacao e emitir/cancelar termo
        'itens' => array('Administrador'),                     // grupos, itens, multiplicadores, estoque
        'admin' => array('Administrador'),                     // usuarios, auditoria
    );
}

/** Verifica se o perfil da sessao atual pode executar a acao (usado para esconder menu/botoes). */
function pode($acao) {
    $matriz = permissoes_matriz();
    if (!isset($matriz[$acao])) {
        return true;
    }
    $perfil = !empty($_SESSION['user_perfil']) ? $_SESSION['user_perfil'] : null;
    return in_array($perfil, $matriz[$acao], true);
}

/** Bloqueia a tela com 403 se o perfil da sessao atual nao puder executar a acao. */
function require_perfil($acao) {
    if (!pode($acao)) {
        http_response_code(403);
        exit('Acesso restrito para o seu perfil.');
    }
}

/** Gera uma senha temporaria legivel para redefinicao/criacao de usuario. */
function gerar_senha_temporaria() {
    return bin2hex(random_bytes(4));
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Valida data no formato Y-m-d (data real de calendario); por padrao rejeita datas futuras. */
function validar_data($data, $permitirFutura = false) {
    $dt = DateTime::createFromFormat('Y-m-d', (string)$data);
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        return false;
    }
    if (!$permitirFutura && $dt->format('Y-m-d') > date('Y-m-d')) {
        return false;
    }
    return true;
}

function validar_numero_positivo($valor) {
    return is_numeric($valor) && (float)$valor > 0;
}

/** Valida CNPJ pelo formato (14 digitos, nao repetidos) e pelos digitos verificadores. */
function validar_cnpj($cnpj) {
    $cnpj = preg_replace('/\D/', '', (string)$cnpj);
    if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
        return false;
    }
    $calcularDv = function ($base, $pesos) {
        $soma = 0;
        foreach ($pesos as $i => $peso) {
            $soma += (int)$base[$i] * $peso;
        }
        $resto = $soma % 11;
        return $resto < 2 ? 0 : 11 - $resto;
    };
    $dv1 = $calcularDv($cnpj, array(5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2));
    $dv2 = $calcularDv($cnpj . $dv1, array(6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2));
    return $cnpj === substr($cnpj, 0, 12) . $dv1 . $dv2;
}

/** Confere se existe um registro com esse id numa tabela da lista permitida (evita SQL injection no nome da tabela). */
function existe_id(PDO $pdo, $tabela, $id) {
    $tabelasPermitidas = array('itens', 'projetos', 'instituicoes', 'grupos_impacto', 'origens');
    if (!in_array($tabela, $tabelasPermitidas, true)) {
        throw new InvalidArgumentException('Tabela não permitida em existe_id(): ' . $tabela);
    }
    if (!is_numeric($id)) {
        return false;
    }
    $stmt = $pdo->prepare("SELECT 1 FROM `{$tabela}` WHERE id = ? LIMIT 1");
    $stmt->execute(array((int)$id));
    return (bool)$stmt->fetchColumn();
}

function csrf_check() {
    $token = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('Requisição inválida. Recarregue a página e tente novamente.');
    }
}

/** Acrescenta "?v=<timestamp>" a um asset estatico (ex: assets/css/style.css) para evitar cache velho do navegador apos deploys. */
function asset_url($relativePath) {
    $v = @filemtime(__DIR__ . '/../' . $relativePath);
    return $relativePath . ($v ? ('?v=' . $v) : '');
}

function flash_set($msg, $type = 'success') {
    $_SESSION['flash'] = array('msg' => $msg, 'type' => $type);
}

function flash_get() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

/** Nome de exibicao da tela atual, usado para destacar o item ativo no menu. */
function active_screen() {
    $file = basename($_SERVER['PHP_SELF'], '.php');
    return $file;
}

/**
 * Le o parametro "pagina" da query string e devolve os limites para paginar
 * uma listagem (RF024). Quando $totalRegistros e informado (a contagem ja
 * deve estar disponivel antes de montar a consulta principal), a pagina e
 * limitada a ultima pagina existente — evita OFFSET alem do fim quando um
 * link/favorito aponta para uma pagina que sumiu apos um filtro.
 */
function paginar($porPagina = 25, $totalRegistros = null) {
    $pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
    if ($totalRegistros !== null) {
        $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
        $pagina = min($pagina, $totalPaginas);
    }
    return array('pagina' => $pagina, 'offset' => ($pagina - 1) * $porPagina, 'por_pagina' => $porPagina);
}

/** Monta a navegacao de paginas (Bootstrap), preservando os demais filtros da query string. */
function paginacao_html($paginaAtual, $totalRegistros, $porPagina) {
    $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
    if ($totalPaginas <= 1) {
        return '';
    }
    $html = '<nav><ul class="pagination pagination-sm mb-0">';
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $params = $_GET;
        $params['pagina'] = $p;
        $ativo = $p === $paginaAtual ? ' active' : '';
        $html .= '<li class="page-item' . $ativo . '"><a class="page-link" href="?' . e(http_build_query($params)) . '">' . $p . '</a></li>';
    }
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Registra uma linha de auditoria (RF020, RN030, RN034, RNF008). $antes e
 * $depois sao arrays associativos com o estado relevante do registro (ou
 * null quando nao se aplica, ex.: criacao nao tem "antes"); nunca passar
 * senha/hash neles. E chamada depois do commit da acao principal em todo
 * *_salvar.php — se a propria gravacao da auditoria falhar, so registra o
 * erro no log e segue, para nao transformar uma acao ja bem-sucedida numa
 * tela de erro para o usuario.
 */
function auditar(PDO $pdo, $acao, $entidade, $entidadeId, $antes = null, $depois = null) {
    try {
        $usuarioId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $stmt = $pdo->prepare('INSERT INTO auditoria (usuario_id, acao, entidade, entidade_id, antes, depois, ip) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute(array(
            $usuarioId,
            $acao,
            $entidade,
            $entidadeId,
            $antes !== null ? json_encode($antes, JSON_UNESCAPED_UNICODE) : null,
            $depois !== null ? json_encode($depois, JSON_UNESCAPED_UNICODE) : null,
            isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ));
    } catch (Exception $ex) {
        error_log('Falha ao gravar auditoria (' . $acao . ' ' . $entidade . '): ' . $ex->getMessage());
    }
}

/** Escapa os curingas do SQL LIKE (%, _ e a propria barra invertida) antes de montar um padrao "%...%". */
function like_escapar($valor) {
    return str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $valor);
}
