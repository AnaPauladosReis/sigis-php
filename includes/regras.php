<?php
/**
 * Regras de negocio isoladas em funcoes puras (sem PDO, sessao ou qualquer
 * efeito colateral), para serem testadas diretamente por tests/run.php
 * (tarefa 9.1/9.2).
 */

/** Soma quantidade x multiplicador de uma lista de itens (RN: vidas impactadas por doacao). */
function calcular_vidas(array $itens) {
    $total = 0;
    foreach ($itens as $item) {
        $total += (float)$item['quantidade'] * (float)$item['multiplicador'];
    }
    return round($total, 1);
}

/**
 * Proximo numero de termo no padrao oficial "NNN/AAAA"; a sequencia reinicia
 * a cada ano. $inicio (configuracao "termo_numero_inicial", tarefa 8.1) so
 * se aplica quando ainda nao ha nenhum termo emitido naquele ano.
 */
function proximo_numero_termo(array $numerosExistentes, $ano, $inicio = 1) {
    $ultimo = 0;
    foreach ($numerosExistentes as $numero) {
        if (preg_match('#^(\d+)/' . preg_quote((string)$ano, '#') . '$#', $numero, $m)) {
            $ultimo = max($ultimo, (int)$m[1]);
        }
    }
    $proximo = $ultimo > 0 ? $ultimo + 1 : max(1, (int)$inicio);
    return sprintf('%03d', $proximo) . '/' . $ano;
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

/** Extensao de arquivo correspondente a um mime type aceito para evidencias, ou null se nao suportado. */
function extensao_por_mime($mime) {
    $mapa = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    );
    return isset($mapa[$mime]) ? $mapa[$mime] : null;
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

/** Verifica se um perfil pode executar uma acao, segundo a matriz de permissoes. */
function pode($perfil, $acao) {
    $matriz = permissoes_matriz();
    if (!isset($matriz[$acao])) {
        return true;
    }
    return in_array($perfil, $matriz[$acao], true);
}
