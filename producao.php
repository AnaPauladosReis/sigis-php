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
if ($dataInicio) { $where[] = 'pr.data_producao >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'pr.data_producao <= ?'; $params[] = $dataFim; }
if ($projetoIdFiltro) { $where[] = 'pr.projeto_id = ?'; $params[] = $projetoIdFiltro; }
if ($grupoIdFiltro) { $where[] = 'i.grupo_id = ?'; $params[] = $grupoIdFiltro; }
if ($itemIdFiltro) { $where[] = 'pr.item_consumido_id = ?'; $params[] = $itemIdFiltro; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM producoes pr LEFT JOIN itens i ON i.id = pr.item_consumido_id $whereSql");
$stmt->execute($params);
$totalProducoes = (int)$stmt->fetchColumn();

$pag = paginar(25, $totalProducoes);
$sql = "SELECT pr.*, p.nome as projeto_nome, i.nome as item_nome, i.unidade as item_unidade, ig.nome as item_gerado_nome
        FROM producoes pr
        LEFT JOIN projetos p ON p.id = pr.projeto_id
        LEFT JOIN itens i ON i.id = pr.item_consumido_id
        LEFT JOIN itens ig ON ig.id = pr.item_gerado_id
        $whereSql
        ORDER BY pr.data_producao DESC, pr.id DESC
        LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$producoes = $stmt->fetchAll();

$projetos = $pdo->query("SELECT * FROM projetos WHERE status = 'Ativo' ORDER BY nome")->fetchAll();
$itens = $pdo->query("SELECT es.item_id, i.nome, i.unidade, es.saldo FROM estoque es JOIN itens i ON i.id = es.item_id WHERE i.ativo = 1 ORDER BY i.nome")->fetchAll();
$itensTodos = $pdo->query('SELECT * FROM itens WHERE ativo = 1 ORDER BY nome')->fetchAll();
$grupos = $pdo->query('SELECT * FROM grupos_impacto WHERE ativo = 1 ORDER BY nome')->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Produção Social</div>
    <div class="text-muted">Transformação de materiais recebidos em produtos sociais</div>
  </div>
  <button class="btn btn-sigis" data-bs-toggle="modal" data-bs-target="#modalProducao">+ Registrar Produção</button>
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
      <option value="">Material consumido (todos)</option>
      <?php foreach ($itensTodos as $it) { ?>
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
      <thead><tr><th class="ps-3">Data</th><th>Projeto</th><th>Material consumido</th><th>Produto gerado</th><th>Quantidade</th><th class="pe-3">Resíduo reaproveitado</th></tr></thead>
      <tbody>
        <?php foreach ($producoes as $p) { ?>
          <tr>
            <td class="ps-3"><?php echo e(date('d/m/Y', strtotime($p['data_producao']))); ?></td>
            <td class="fw-medium text-dark"><?php echo e($p['projeto_nome'] ?: '—'); ?></td>
            <td><?php echo e($p['item_nome']) . ' · ' . fmt_num_min($p['qtd_consumida']) . ' ' . e($p['item_unidade']); ?></td>
            <td><?php echo e($p['item_gerado_nome'] ?: $p['produto_gerado']); ?></td>
            <td><?php echo fmt_num($p['quantidade_gerada'], 0) . ' ' . e($p['unidade_gerada']); ?></td>
            <td class="pe-3 fw-semibold" style="color:#2E8B57"><?php echo fmt_num($p['residuo_kg'], 1); ?> kg</td>
          </tr>
        <?php } ?>
        <?php if (!count($producoes)) { ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma produção encontrada.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalProducoes > $pag['por_pagina']) { ?>
    <div class="d-flex justify-content-between align-items-center p-3 pt-2">
      <div class="small text-muted"><?php echo fmt_num($totalProducoes); ?> produção(ões) encontrada(s)</div>
      <?php echo paginacao_html($pag['pagina'], $totalProducoes, $pag['por_pagina']); ?>
    </div>
  <?php } ?>
</div>

<div class="modal fade" id="modalProducao" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="producao_salvar.php">
      <?php csrf_field(); ?>
      <div class="modal-header">
        <h5 class="modal-title">Registrar Produção</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Data</label>
            <input type="date" name="data_producao" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Projeto</label>
            <select name="projeto_id" class="form-select">
              <option value="">— Sem projeto —</option>
              <?php foreach ($projetos as $p) { ?>
                <option value="<?php echo $p['id']; ?>"><?php echo e($p['nome']); ?></option>
              <?php } ?>
            </select>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Material consumido (do estoque)</label>
            <select name="item_consumido_id" id="itemConsumidoSelect" class="form-select" required>
              <?php foreach ($itens as $it) { ?>
                <option value="<?php echo $it['item_id']; ?>" data-unidade="<?php echo e($it['unidade']); ?>"><?php echo e($it['nome']); ?> — saldo: <?php echo fmt_num_min($it['saldo']); ?> <?php echo e($it['unidade']); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Qtd. consumida (<span id="unidadeConsumidaLabel"><?php echo e($itens[0]['unidade'] ?? ''); ?></span>)</label>
            <input type="number" step="0.1" min="0" name="qtd_consumida" class="form-control" required>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Produto gerado (item do estoque)</label>
            <select name="item_gerado_id" id="itemGeradoSelect" class="form-select" required>
              <?php foreach ($itensTodos as $it) { ?>
                <option value="<?php echo $it['id']; ?>" data-unidade="<?php echo e($it['unidade']); ?>"><?php echo e($it['nome']); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Quantidade gerada (<span id="unidadeGeradaLabel"><?php echo e($itensTodos[0]['unidade'] ?? ''); ?></span>)</label>
            <input type="number" step="0.1" min="0" name="quantidade_gerada" class="form-control" required>
          </div>
        </div>
        <div class="mb-1">
          <label class="form-label small fw-semibold">Resíduo reaproveitado (kg)</label>
          <input type="number" step="0.1" min="0" name="residuo_kg" class="form-control" value="0">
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
    var select = document.getElementById('itemConsumidoSelect');
    var label = document.getElementById('unidadeConsumidaLabel');
    if (!select || !label) { return; }
    select.addEventListener('change', function () {
      var opt = select.options[select.selectedIndex];
      label.textContent = opt ? (opt.dataset.unidade || '') : '';
    });
  })();
  (function () {
    var select = document.getElementById('itemGeradoSelect');
    var label = document.getElementById('unidadeGeradaLabel');
    if (!select || !label) { return; }
    select.addEventListener('change', function () {
      var opt = select.options[select.selectedIndex];
      label.textContent = opt ? (opt.dataset.unidade || '') : '';
    });
  })();
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
