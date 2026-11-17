<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('operacoes');

$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;
$projetoIdFiltro = isset($_GET['projeto_id']) && $_GET['projeto_id'] !== '' ? (int)$_GET['projeto_id'] : null;
$grupoIdFiltro = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== '' ? (int)$_GET['grupo_id'] : null;
$itemIdFiltro = isset($_GET['item_id']) && $_GET['item_id'] !== '' ? (int)$_GET['item_id'] : null;

$where = array();
$params = array();
if ($dataInicio) { $where[] = 'e.data_entrada >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'e.data_entrada <= ?'; $params[] = $dataFim; }
if ($projetoIdFiltro) { $where[] = 'e.projeto_id = ?'; $params[] = $projetoIdFiltro; }
if ($grupoIdFiltro) { $where[] = 'i.grupo_id = ?'; $params[] = $grupoIdFiltro; }
if ($itemIdFiltro) { $where[] = 'e.item_id = ?'; $params[] = $itemIdFiltro; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM entradas e JOIN itens i ON i.id = e.item_id $whereSql");
$stmt->execute($params);
$totalEntradas = (int)$stmt->fetchColumn();

$pag = paginar(25, $totalEntradas);
$sql = "SELECT e.*, p.nome as projeto_nome, i.nome as item_nome, i.unidade, o.nome as origem_nome, o.categoria as origem_categoria
        FROM entradas e
        LEFT JOIN projetos p ON p.id = e.projeto_id
        LEFT JOIN origens o ON o.id = e.origem_id
        JOIN itens i ON i.id = e.item_id
        $whereSql
        ORDER BY e.data_entrada DESC, e.id DESC
        LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entradas = $stmt->fetchAll();

$projetos = $pdo->query("SELECT * FROM projetos WHERE status = 'Ativo' ORDER BY nome")->fetchAll();
$itens = $pdo->query('SELECT * FROM itens WHERE ativo = 1 ORDER BY nome')->fetchAll();
$origens = $pdo->query('SELECT * FROM origens WHERE ativo = 1 ORDER BY nome')->fetchAll();
$grupos = $pdo->query('SELECT * FROM grupos_impacto WHERE ativo = 1 ORDER BY nome')->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Entradas de Materiais</div>
    <div class="text-muted">Registro de materiais recebidos por origem e projeto social</div>
  </div>
  <button class="btn btn-sigis" data-bs-toggle="modal" data-bs-target="#modalEntrada">+ Registrar Entrada</button>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo e($dataInicio); ?>" placeholder="De">
  </div>
  <div class="col-auto">
    <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo e($dataFim); ?>" placeholder="Até">
  </div>
  <div class="col-auto">
    <select name="projeto_id" class="form-select form-select-sm">
      <option value="">Todos os projetos</option>
      <?php foreach ($projetos as $p) { ?>
        <option value="<?php echo $p['id']; ?>" <?php echo $projetoIdFiltro == $p['id'] ? 'selected' : ''; ?>><?php echo e($p['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="grupo_id" class="form-select form-select-sm">
      <option value="">Todos os grupos</option>
      <?php foreach ($grupos as $g) { ?>
        <option value="<?php echo $g['id']; ?>" <?php echo $grupoIdFiltro == $g['id'] ? 'selected' : ''; ?>><?php echo e($g['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="item_id" class="form-select form-select-sm">
      <option value="">Todos os itens</option>
      <?php foreach ($itens as $it) { ?>
        <option value="<?php echo $it['id']; ?>" <?php echo $itemIdFiltro == $it['id'] ? 'selected' : ''; ?>><?php echo e($it['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-sigis btn-sm">Filtrar</button>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead><tr><th class="ps-3">Data</th><th>Origem</th><th>Categoria</th><th>Projeto</th><th>Item</th><th>Quantidade</th><th class="pe-3">Peso</th></tr></thead>
      <tbody>
        <?php foreach ($entradas as $e) { ?>
          <tr>
            <td class="ps-3"><?php echo e(date('d/m/Y', strtotime($e['data_entrada']))); ?></td>
            <td><?php echo e($e['origem_nome'] ?: $e['origem']); ?></td>
            <td class="text-muted"><?php echo e($e['origem_categoria'] ?: '—'); ?></td>
            <td class="fw-medium text-dark"><?php echo e($e['projeto_nome'] ?: '—'); ?></td>
            <td><?php echo e($e['item_nome']); ?></td>
            <td><?php echo fmt_num_min($e['quantidade']) . ' ' . e($e['unidade']); ?></td>
            <td class="pe-3"><?php echo $e['peso'] !== null ? fmt_num($e['peso'], 1) . ' kg' : '—'; ?></td>
          </tr>
        <?php } ?>
        <?php if (!count($entradas)) { ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Nenhuma entrada encontrada.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalEntradas > $pag['por_pagina']) { ?>
    <div class="d-flex justify-content-between align-items-center p-3 pt-2">
      <div class="small text-muted"><?php echo fmt_num($totalEntradas); ?> entrada(s) encontrada(s)</div>
      <?php echo paginacao_html($pag['pagina'], $totalEntradas, $pag['por_pagina']); ?>
    </div>
  <?php } ?>
</div>

<div class="modal fade" id="modalEntrada" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="entradas_salvar.php">
      <?php csrf_field(); ?>
      <div class="modal-header">
        <h5 class="modal-title">Registrar Entrada</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Data</label>
            <input type="date" name="data_entrada" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Origem</label>
            <select name="origem_id" class="form-select" required>
              <option value="">— Selecione —</option>
              <?php foreach ($origens as $o) { ?>
                <option value="<?php echo $o['id']; ?>"><?php echo e($o['nome']); ?> (<?php echo e($o['categoria']); ?>)</option>
              <?php } ?>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Projeto</label>
          <select name="projeto_id" id="entradaProjetoSelect" class="form-select" required>
            <option value="">— Selecione —</option>
            <?php foreach ($projetos as $p) { ?>
              <option value="<?php echo $p['id']; ?>"><?php echo e($p['nome']); ?></option>
            <?php } ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Item</label>
            <select name="item_id" id="entradaItemSelect" class="form-select" required>
              <?php foreach ($itens as $it) {
                  $stepItem = in_array($it['unidade'], array('un', 'par')) ? '1' : '0.1';
              ?>
                <option value="<?php echo $it['id']; ?>" data-step="<?php echo $stepItem; ?>" data-projeto="<?php echo $it['projeto_id'] ?: ''; ?>"><?php echo e($it['nome']); ?> (<?php echo e($it['unidade']); ?>)</option>
              <?php } ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Quantidade</label>
            <input type="number" step="1" min="0" id="entradaQuantidade" name="quantidade" class="form-control" required>
          </div>
        </div>
        <div class="mb-1">
          <label class="form-label small fw-semibold">Peso (kg)</label>
          <input type="number" step="0.1" min="0" name="peso" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sigis-outline" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-sigis">Registrar</button>
      </div>
    </form>
  </div>
</div>
<script>
  (function () {
    var select = document.getElementById('entradaItemSelect');
    var quantidade = document.getElementById('entradaQuantidade');
    var projeto = document.getElementById('entradaProjetoSelect');
    function atualizarStep() {
      var opt = select.options[select.selectedIndex];
      quantidade.step = (opt && opt.dataset.step) ? opt.dataset.step : '1';
      if (opt && opt.dataset.projeto) {
        projeto.value = opt.dataset.projeto;
      }
    }
    select.addEventListener('change', atualizarStep);
    atualizarStep();
  })();
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
