<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// Campos do cabeçalho/rodapé do modelo oficial "Declaração Doação de Itens (Parceiros)" do SESI.
// Regional, cidade e signatário(a) vêm de configuracoes.php (tarefa 8.1, Administrador);
// TERMO_TIPO não está nessa tela porque é fixo ao modelo "Parceiros", não uma configuração.
define('TERMO_TIPO', 'Parceiros');
define('TERMO_REGIONAL', config_get($pdo, 'termo_regional', 'Regional Norte Nordeste'));
define('TERMO_CIDADE', config_get($pdo, 'termo_cidade', 'Joinville'));
define('TERMO_SIGNATARIO_NOME', config_get($pdo, 'termo_signatario_nome', 'Simone Brandão'));
define('TERMO_SIGNATARIO_CARGO', config_get($pdo, 'termo_signatario_cargo', 'Interlocutora da Responsabilidade Social e Cultura SESI'));

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$termo = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM termos WHERE id = ?');
    $stmt->execute(array($id));
    $termo = $stmt->fetch();
}

$doacao = null;
$itens = array();
if ($termo) {
    $stmt = $pdo->prepare('SELECT d.*, i.nome as instituicao_nome, i.cnpj as instituicao_cnpj, p.nome as projeto_nome FROM doacoes d JOIN instituicoes i ON i.id = d.instituicao_id LEFT JOIN projetos p ON p.id = d.projeto_id WHERE d.id = ?');
    $stmt->execute(array($termo['doacao_id']));
    $doacao = $stmt->fetch();

    $stmt = $pdo->prepare('SELECT di.quantidade, it.nome, it.unidade FROM doacao_itens di JOIN itens it ON it.id = di.item_id WHERE di.doacao_id = ?');
    $stmt->execute(array($termo['doacao_id']));
    $itens = $stmt->fetchAll();
}

$evidenciasDoTermo = array();
if ($termo) {
    $stmt = $pdo->prepare('SELECT * FROM evidencias WHERE doacao_id = ? ORDER BY criado_em DESC');
    $stmt->execute(array($termo['doacao_id']));
    $evidenciasDoTermo = $stmt->fetchAll();
}

// ---- Listagem de todos os termos, com busca e paginacao (RF014, RF024) ----
$numeroBusca = isset($_GET['numero']) && trim($_GET['numero']) !== '' ? trim($_GET['numero']) : null;
$instituicaoIdBusca = isset($_GET['instituicao_id']) && $_GET['instituicao_id'] !== '' ? (int)$_GET['instituicao_id'] : null;
$dataInicioBusca = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFimBusca = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$whereTermos = array();
$paramsTermos = array();
if ($numeroBusca) { $whereTermos[] = 't.numero LIKE ?'; $paramsTermos[] = '%' . like_escapar($numeroBusca) . '%'; }
if ($instituicaoIdBusca) { $whereTermos[] = 'd.instituicao_id = ?'; $paramsTermos[] = $instituicaoIdBusca; }
if ($dataInicioBusca) { $whereTermos[] = 't.emitido_em >= ?'; $paramsTermos[] = $dataInicioBusca; }
if ($dataFimBusca) { $whereTermos[] = 't.emitido_em <= ?'; $paramsTermos[] = $dataFimBusca; }
$whereTermosSql = count($whereTermos) ? ('WHERE ' . implode(' AND ', $whereTermos)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM termos t JOIN doacoes d ON d.id = t.doacao_id $whereTermosSql");
$stmt->execute($paramsTermos);
$totalTermos = (int)$stmt->fetchColumn();

$pag = paginar(25, $totalTermos);
$stmt = $pdo->prepare(
    "SELECT t.id, t.numero, t.emitido_em, i.nome as instituicao_nome,
            EXISTS(SELECT 1 FROM evidencias ev WHERE ev.doacao_id = t.doacao_id) AS tem_evidencia
     FROM termos t JOIN doacoes d ON d.id = t.doacao_id JOIN instituicoes i ON i.id = d.instituicao_id
     $whereTermosSql
     ORDER BY t.id DESC LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}"
);
$stmt->execute($paramsTermos);
$termosTodos = $stmt->fetchAll();

$instituicoesBusca = $pdo->query('SELECT id, nome FROM instituicoes ORDER BY nome')->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3 no-print">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Termo de Doação</div>
    <div class="text-muted">Documento oficial gerado automaticamente pelo sistema</div>
  </div>
  <?php if ($termo) { ?>
    <div class="d-flex gap-2">
      <button class="btn btn-sigis-outline" data-bs-toggle="modal" data-bs-target="#modalEvidenciaTermo">+ Evidência</button>
      <button class="btn btn-sigis-outline" onclick="window.print()">Imprimir</button>
      <button class="btn btn-sigis" onclick="window.print()">Exportar PDF</button>
    </div>
  <?php } ?>
</div>

<?php if ($id > 0 && !$termo) { ?>
  <div class="card p-4 text-center text-muted no-print">Termo não encontrado. Confira em <a href="doacoes.php">Direcionamento de Doações</a>.</div>
<?php } elseif ($termo) { ?>
  <div class="termo-declaracao mb-4">
    <img src="assets/img/logo-sesi.png" alt="SESI" class="termo-logo">

    <div class="termo-titulo">DECLARAÇÃO DOAÇÃO DE ITENS (<?php echo e(TERMO_TIPO); ?>)&nbsp;&nbsp;N° <?php echo e($termo['numero']); ?></div>
    <div class="termo-titulo"><?php echo e(TERMO_REGIONAL); ?></div>

    <div class="termo-data"><?php echo e(TERMO_CIDADE); ?>, <?php echo e(fmt_data_extenso($termo['emitido_em'])); ?></div>

    <div class="termo-label">INSTITUIÇÃO BENEFICIADA:</div>
    <div class="termo-inst-nome"><?php echo e($doacao['instituicao_nome']); ?></div>
    <div class="termo-cnpj">CNPJ: <?php echo e($doacao['instituicao_cnpj']); ?></div>

    <p class="termo-texto">
      Declaro para os devidos fins que recebi da Gerência de Responsabilidade Social e Cultura do SESI-SC,
      através do Programa Oportuniza, os itens relacionados abaixo, sendo estes utilizados exclusivamente nas
      atividades na Instituição e para seu público atendido.
    </p>

    <table class="termo-table mb-2">
      <thead><tr><th style="width:140px">Quantidade</th><th>Descrição do Item</th></tr></thead>
      <tbody>
        <?php foreach ($itens as $it) { ?>
          <tr><td><?php echo fmt_qtd_termo($it['quantidade'], $it['unidade']); ?></td><td><?php echo e($it['nome']); ?></td></tr>
        <?php } ?>
      </tbody>
    </table>

    <table class="termo-table termo-table-inline mb-3">
      <tr><th>Quantidade de pessoas impactadas:</th><td><?php echo fmt_num($doacao['vidas_impactadas'], 0); ?></td></tr>
    </table>

    <table class="termo-table termo-field-table mb-4">
      <tr><th colspan="2" class="termo-field-header">Dados do Representante Legal ou Outorgado:</th></tr>
      <tr><td class="termo-field-label">Nome Completo:</td><td>&nbsp;</td></tr>
      <tr><td class="termo-field-label">CPF:</td><td>&nbsp;</td></tr>
      <tr><td class="termo-field-label">Telefone de contato:</td><td>&nbsp;</td></tr>
      <tr><td class="termo-field-label">Assinatura:</td><td>&nbsp;</td></tr>
    </table>

    <div class="termo-assinatura">
      <div class="termo-assinatura-linha"></div>
      <div class="termo-assinatura-nome"><?php echo e(TERMO_SIGNATARIO_NOME); ?></div>
      <div class="termo-assinatura-cargo"><?php echo e(TERMO_SIGNATARIO_CARGO); ?></div>
    </div>
  </div>

  <div class="card no-print mb-4">
    <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Evidências desta doação</div>
    <div class="row g-3 p-3 pt-0">
      <?php foreach ($evidenciasDoTermo as $ev) {
          $path = 'uploads/evidencias/' . $ev['arquivo'];
          $exists = file_exists(__DIR__ . '/' . $path);
      ?>
        <div class="col-6 col-md-3">
          <div class="card h-100 overflow-hidden">
            <div class="evid-thumb">
              <?php if ($ev['tipo'] === 'documento') { ?>
                <a href="<?php echo e($path); ?>" target="_blank" rel="noopener" class="small text-decoration-none d-flex align-items-center justify-content-center h-100"><i class="bi bi-file-earmark-pdf fs-1"></i></a>
              <?php } elseif ($exists) { ?>
                <img src="<?php echo e($path); ?>" alt="">
              <?php } else { ?>
                <div class="small font-monospace text-muted"><?php echo e($ev['arquivo']); ?></div>
              <?php } ?>
            </div>
            <div class="p-2 small">
              <div class="text-muted"><?php echo e(date('d/m/Y', strtotime($ev['data_evidencia']))); ?></div>
              <?php if ($ev['descricao']) { ?><div class="text-dark"><?php echo e($ev['descricao']); ?></div><?php } ?>
            </div>
          </div>
        </div>
      <?php } ?>
      <?php if (!count($evidenciasDoTermo)) { ?>
        <div class="text-muted small">Nenhuma evidência anexada a esta doação ainda.</div>
      <?php } ?>
    </div>
  </div>

  <div class="modal fade" id="modalEvidenciaTermo" tabindex="-1">
    <div class="modal-dialog">
      <form class="modal-content" method="post" action="evidencias_salvar.php" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <input type="hidden" name="doacao_id" value="<?php echo $termo['doacao_id']; ?>">
        <input type="hidden" name="termo_id" value="<?php echo $termo['id']; ?>">
        <div class="modal-header">
          <h5 class="modal-title">Anexar Evidência · <?php echo e($doacao['instituicao_nome']); ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-3">
            <div class="col">
              <label class="form-label small fw-semibold">Data</label>
              <input type="date" name="data_evidencia" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="col">
              <label class="form-label small fw-semibold">Arquivo (imagem ou PDF)</label>
              <input type="file" name="arquivo" class="form-control" accept="image/*,application/pdf" required>
            </div>
          </div>
          <div class="mb-1">
            <label class="form-label small fw-semibold">Descrição (opcional)</label>
            <input type="text" name="descricao" class="form-control" placeholder="Ex: Entrega na instituição">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sigis-outline" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-sigis">Enviar</button>
        </div>
      </form>
    </div>
  </div>
<?php } ?>

<div class="card no-print">
  <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Todos os termos</div>
  <form method="get" class="row g-2 px-3 pb-3">
    <div class="col-auto">
      <input type="text" name="numero" class="form-control form-control-sm" placeholder="Buscar por número" value="<?php echo e($numeroBusca); ?>">
    </div>
    <div class="col-auto">
      <select name="instituicao_id" class="form-select form-select-sm">
        <option value="">Todas as instituições</option>
        <?php foreach ($instituicoesBusca as $inst) { ?>
          <option value="<?php echo $inst['id']; ?>" <?php echo $instituicaoIdBusca == $inst['id'] ? 'selected' : ''; ?>><?php echo e($inst['nome']); ?></option>
        <?php } ?>
      </select>
    </div>
    <div class="col-auto">
      <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo e($dataInicioBusca); ?>" placeholder="De">
    </div>
    <div class="col-auto">
      <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo e($dataFimBusca); ?>" placeholder="Até">
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-sigis btn-sm">Filtrar</button>
    </div>
  </form>
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead><tr><th class="ps-3">Número</th><th>Instituição</th><th>Emitido em</th><th>Evidência</th><th class="pe-3"></th></tr></thead>
      <tbody>
        <?php foreach ($termosTodos as $t) { ?>
          <tr>
            <td class="ps-3 fw-medium text-dark"><?php echo e($t['numero']); ?></td>
            <td><?php echo e($t['instituicao_nome']); ?></td>
            <td><?php echo e(date('d/m/Y', strtotime($t['emitido_em']))); ?></td>
            <td>
              <?php if (!$t['tem_evidencia']) { ?>
                <span class="badge rounded-pill" style="background:#FBEDE3;color:#C1662F;font-weight:700">Sem evidência</span>
              <?php } else { ?>
                <span class="badge rounded-pill" style="background:#E8F5EC;color:#2E8B57;font-weight:700">Com evidência</span>
              <?php } ?>
            </td>
            <td class="pe-3"><a href="termo.php?id=<?php echo $t['id']; ?>" target="_blank" rel="noopener">Ver</a></td>
          </tr>
        <?php } ?>
        <?php if (!count($termosTodos)) { ?>
          <tr><td colspan="5" class="text-center text-muted py-3">Nenhum termo encontrado.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalTermos > $pag['por_pagina']) { ?>
    <div class="d-flex justify-content-between align-items-center p-3 pt-2">
      <div class="small text-muted"><?php echo fmt_num($totalTermos); ?> termo(s) encontrado(s)</div>
      <?php echo paginacao_html($pag['pagina'], $totalTermos, $pag['por_pagina']); ?>
    </div>
  <?php } ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
