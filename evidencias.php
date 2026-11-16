<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$porPagina = 12;
$pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$instituicaoId = isset($_GET['instituicao_id']) && $_GET['instituicao_id'] !== '' ? (int)$_GET['instituicao_id'] : null;
$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$where = array();
$params = array();
if ($instituicaoId) { $where[] = 'ev.instituicao_id = ?'; $params[] = $instituicaoId; }
if ($dataInicio) { $where[] = 'ev.data_evidencia >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'ev.data_evidencia <= ?'; $params[] = $dataFim; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM evidencias ev $whereSql");
$stmt->execute($params);
$totalEvidencias = (int)$stmt->fetchColumn();
$totalPaginas = max(1, (int)ceil($totalEvidencias / $porPagina));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * $porPagina;

$sql = "SELECT ev.*, i.nome as instituicao_nome FROM evidencias ev LEFT JOIN instituicoes i ON i.id = ev.instituicao_id $whereSql ORDER BY ev.data_evidencia DESC, ev.id DESC LIMIT $porPagina OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$evidencias = $stmt->fetchAll();

$instituicoes = $pdo->query('SELECT * FROM instituicoes ORDER BY nome')->fetchAll();

$relatorioDataInicio = isset($_GET['rel_data_inicio']) && $_GET['rel_data_inicio'] !== '' ? $_GET['rel_data_inicio'] : null;
$relatorioDataFim = isset($_GET['rel_data_fim']) && $_GET['rel_data_fim'] !== '' ? $_GET['rel_data_fim'] : null;
$relatorioPeriodoQuery = http_build_query(array('data_inicio' => $relatorioDataInicio, 'data_fim' => $relatorioDataFim));

$relatorios = array(
    array('nome' => 'Projetos Sociais', 'tipo' => 'projetos', 'periodo' => false),
    array('nome' => 'Instituições Atendidas', 'tipo' => 'instituicoes', 'periodo' => false),
    array('nome' => 'Entradas de Materiais', 'tipo' => 'entradas', 'periodo' => true),
    array('nome' => 'Produção Social', 'tipo' => 'producao', 'periodo' => true),
    array('nome' => 'Doações Realizadas', 'tipo' => 'doacoes', 'periodo' => true),
    array('nome' => 'Vidas Impactadas', 'tipo' => 'vidas', 'periodo' => true),
    array('nome' => 'Movimentações de Estoque', 'tipo' => 'movimentacoes', 'periodo' => true),
    array('nome' => 'Resíduos Reaproveitados por Projeto', 'tipo' => 'residuos_projeto', 'periodo' => true),
);

function evidencias_query_string($overrides) {
    $atual = array(
        'instituicao_id' => $_GET['instituicao_id'] ?? '',
        'data_inicio' => $_GET['data_inicio'] ?? '',
        'data_fim' => $_GET['data_fim'] ?? '',
        'pagina' => $_GET['pagina'] ?? '1',
    );
    return http_build_query(array_merge($atual, $overrides));
}

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Evidências &amp; Relatórios</div>
    <div class="text-muted">Registro fotográfico das ações e relatórios gerenciais consolidados</div>
  </div>
  <button class="btn btn-sigis" data-bs-toggle="modal" data-bs-target="#modalEvidencia">+ Nova Evidência</button>
</div>

<div class="fw-semibold mb-2" style="font-size:.9rem">Evidências</div>
<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <select name="instituicao_id" class="form-select form-select-sm">
      <option value="">Todas as instituições</option>
      <?php foreach ($instituicoes as $i) { ?>
        <option value="<?php echo $i['id']; ?>" <?php echo $instituicaoId == $i['id'] ? 'selected' : ''; ?>><?php echo e($i['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo e($dataInicio); ?>" placeholder="De">
  </div>
  <div class="col-auto">
    <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo e($dataFim); ?>" placeholder="Até">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-sigis btn-sm">Filtrar</button>
  </div>
</form>

<div class="row g-3 mb-3">
  <?php foreach ($evidencias as $ev) {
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
        <div class="p-2">
          <div class="small fw-semibold text-dark"><?php echo e($ev['instituicao_nome'] ?: '—'); ?></div>
          <div class="small text-muted"><?php echo e(date('d/m/Y', strtotime($ev['data_evidencia']))); ?></div>
        </div>
      </div>
    </div>
  <?php } ?>
  <?php if (!count($evidencias)) { ?>
    <div class="text-muted small">Nenhuma evidência encontrada.</div>
  <?php } ?>
</div>

<?php if ($totalPaginas > 1) { ?>
  <nav class="mb-4">
    <ul class="pagination pagination-sm">
      <?php for ($p = 1; $p <= $totalPaginas; $p++) { ?>
        <li class="page-item <?php echo $p === $pagina ? 'active' : ''; ?>">
          <a class="page-link" href="?<?php echo e(evidencias_query_string(array('pagina' => $p))); ?>"><?php echo $p; ?></a>
        </li>
      <?php } ?>
    </ul>
  </nav>
<?php } ?>

<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
  <div class="fw-semibold" style="font-size:.9rem">Relatórios gerenciais</div>
  <form method="get" class="d-flex align-items-center gap-2">
    <input type="hidden" name="instituicao_id" value="<?php echo e($instituicaoId); ?>">
    <input type="hidden" name="data_inicio" value="<?php echo e($dataInicio); ?>">
    <input type="hidden" name="data_fim" value="<?php echo e($dataFim); ?>">
    <span class="text-muted small">Período dos relatórios:</span>
    <input type="date" name="rel_data_inicio" class="form-control form-control-sm" value="<?php echo e($relatorioDataInicio); ?>" placeholder="De">
    <span class="text-muted small">até</span>
    <input type="date" name="rel_data_fim" class="form-control form-control-sm" value="<?php echo e($relatorioDataFim); ?>" placeholder="Até">
    <button type="submit" class="btn btn-sigis-outline btn-sm">Aplicar</button>
  </form>
</div>
<div class="row g-3">
  <?php foreach ($relatorios as $r) {
      $qs = 'tipo=' . urlencode($r['tipo']) . ($r['periodo'] ? '&' . $relatorioPeriodoQuery : '');
  ?>
    <div class="col-md-4">
      <div class="card p-3 d-flex flex-row justify-content-between align-items-center">
        <div>
          <div class="fw-semibold" style="font-size:.85rem"><?php echo e($r['nome']); ?></div>
          <div class="small text-muted">
            <?php if (!$r['periodo']) { ?>
              Todos os registros
            <?php } elseif ($relatorioDataInicio || $relatorioDataFim) { ?>
              Período filtrado
            <?php } else { ?>
              Todos os registros
            <?php } ?>
          </div>
        </div>
        <div class="d-flex gap-2">
          <a class="small fw-semibold text-decoration-none" style="color:var(--blue)" href="relatorios_visualizar.php?<?php echo e($qs); ?>">Visualizar</a>
          <a class="small fw-semibold text-decoration-none" style="color:var(--blue)" href="relatorios_exportar.php?<?php echo e($qs); ?>">Exportar</a>
        </div>
      </div>
    </div>
  <?php } ?>
</div>

<div class="modal fade" id="modalEvidencia" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="evidencias_salvar.php" enctype="multipart/form-data">
      <?php csrf_field(); ?>
      <div class="modal-header">
        <h5 class="modal-title">Nova Evidência</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Instituição</label>
          <select name="instituicao_id" class="form-select">
            <option value="">— Não informado —</option>
            <?php foreach ($instituicoes as $i) { ?>
              <option value="<?php echo $i['id']; ?>"><?php echo e($i['nome']); ?></option>
            <?php } ?>
          </select>
        </div>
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
          <input type="text" name="descricao" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sigis-outline" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-sigis">Enviar</button>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
