<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('operacoes');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('evidencias.php');
}
csrf_check();

$instituicaoId = !empty($_POST['instituicao_id']) ? (int)$_POST['instituicao_id'] : null;
$doacaoId = !empty($_POST['doacao_id']) ? (int)$_POST['doacao_id'] : null;
$descricao = trim($_POST['descricao'] ?? '');
$data = $_POST['data_evidencia'];
$voltarPara = $doacaoId ? ('termo.php?id=' . (int)($_POST['termo_id'] ?? 0)) : 'evidencias.php';

if (!validar_data($data)) {
    flash_set('Informe uma data válida (não futura).', 'danger');
    redirect($voltarPara);
}

if ($doacaoId !== null) {
    $stmt = $pdo->prepare('SELECT instituicao_id FROM doacoes WHERE id = ?');
    $stmt->execute(array($doacaoId));
    $instituicaoDaDoacao = $stmt->fetchColumn();
    if ($instituicaoDaDoacao === false) {
        flash_set('Doação inválida.', 'danger');
        redirect($voltarPara);
    }
    $instituicaoId = (int)$instituicaoDaDoacao;
} elseif ($instituicaoId !== null && !existe_id($pdo, 'instituicoes', $instituicaoId)) {
    flash_set('Instituição inválida.', 'danger');
    redirect($voltarPara);
}

if (empty($_FILES['arquivo'])) {
    flash_set('Selecione um arquivo válido.', 'danger');
    redirect($voltarPara);
}

$errosUpload = array(
    UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido pelo servidor.',
    UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido pelo formulário.',
    UPLOAD_ERR_PARTIAL => 'O upload foi interrompido. Tente novamente.',
    UPLOAD_ERR_NO_FILE => 'Selecione um arquivo válido.',
    UPLOAD_ERR_NO_TMP_DIR => 'Falha ao salvar o arquivo no servidor.',
    UPLOAD_ERR_CANT_WRITE => 'Falha ao salvar o arquivo no servidor.',
    UPLOAD_ERR_EXTENSION => 'Upload bloqueado por uma extensão do servidor.',
);
$erroUpload = $_FILES['arquivo']['error'];
if ($erroUpload !== UPLOAD_ERR_OK) {
    $msg = isset($errosUpload[$erroUpload]) ? $errosUpload[$erroUpload] : 'Falha ao enviar o arquivo.';
    flash_set($msg, 'danger');
    redirect($voltarPara);
}

$tamanhoMaximo = 5 * 1024 * 1024; // 5 MB
if ($_FILES['arquivo']['size'] > $tamanhoMaximo) {
    flash_set('Arquivo muito grande. O tamanho máximo é 5 MB.', 'danger');
    redirect($voltarPara);
}

$extensoesPorMime = array(
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
    'application/pdf' => 'pdf',
);
$mimeDetectado = mime_content_type($_FILES['arquivo']['tmp_name']);
if (!isset($extensoesPorMime[$mimeDetectado])) {
    flash_set('Formato de arquivo não suportado. Envie JPG, PNG, WEBP, GIF ou PDF.', 'danger');
    redirect($voltarPara);
}
if ($mimeDetectado !== 'application/pdf' && !@getimagesize($_FILES['arquivo']['tmp_name'])) {
    flash_set('Formato de arquivo não suportado. Envie JPG, PNG, WEBP, GIF ou PDF.', 'danger');
    redirect($voltarPara);
}
$tipoEvidencia = $mimeDetectado === 'application/pdf' ? 'documento' : 'foto';

$nomeArquivo = 'evidencia-' . bin2hex(random_bytes(8)) . '.' . $extensoesPorMime[$mimeDetectado];
$destino = __DIR__ . '/uploads/evidencias/' . $nomeArquivo;

if (!move_uploaded_file($_FILES['arquivo']['tmp_name'], $destino)) {
    flash_set('Falha ao salvar o arquivo no servidor.', 'danger');
    redirect($voltarPara);
}

$stmt = $pdo->prepare('INSERT INTO evidencias (instituicao_id, doacao_id, arquivo, descricao, tipo, data_evidencia, enviado_por) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute(array($instituicaoId, $doacaoId, $nomeArquivo, $descricao !== '' ? $descricao : null, $tipoEvidencia, $data, $_SESSION['user_id']));
auditar($pdo, 'criar', 'evidencias', (int)$pdo->lastInsertId(), null, array(
    'instituicao_id' => $instituicaoId, 'doacao_id' => $doacaoId, 'arquivo' => $nomeArquivo,
    'tipo' => $tipoEvidencia, 'data_evidencia' => $data,
));

flash_set('Evidência enviada com sucesso.');
redirect($voltarPara);
