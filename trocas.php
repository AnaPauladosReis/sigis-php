<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('operacoes');

$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$where = array();
$params = array();
if ($dataInicio) { $where[] = 't.data_troca >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 't.data_troca <= ?'; $params[] = $dataFim; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT t.*, ie.nome as item_entregue_nome, ie.unidade as item_entregue_unidade,
               ir.nome as item_recebido_nome, ir.unidade as item_recebido_unidade,
               COALESCE(u.nome, '—') as usuario_nome
        FROM trocas t
        JOIN itens ie ON ie.id = t.item_entregue_id
        JOIN itens ir ON ir.id = t.item_recebido_id
        LEFT JOIN usuarios u ON u.id = t.usuario_id
        $whereSql
        ORDER BY t.data_troca DESC, t.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trocas = $stmt->fetchAll();

$itens = $pdo->query('SELECT * FROM itens WHERE ativo = 1 ORDER BY nome')->fetchAll();

$pageTitle = 'Trocas Solidárias';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Trocas Solidárias</div>
    <div class="text-muted">Troca de materiais com parceiros externos</div>
  </div>
  <button class="btn btn-sigis" data-bs-toggle="modal" data-bs-target="#modalTroca">+ Nova Troca</button>
</div>

<form method="get" class="row g-2 mb-3">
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

<div class="card">
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead><tr><th class="ps-3">Data</th><th>Parceiro</th><th>Entregue</th><th>Recebido</th><th>Observação</th><th class="pe-3">Usuário</th></tr></thead>
      <tbody>
        <?php foreach ($trocas as $t) { ?>
          <tr>
            <td class="ps-3"><?php echo e(date('d/m/Y', strtotime($t['data_troca']))); ?></td>
            <td class="fw-medium text-dark"><?php echo e($t['parceiro']); ?></td>
            <td><?php echo fmt_num_min($t['qtd_entregue']) . ' ' . e($t['item_entregue_unidade']) . ' de ' . e($t['item_entregue_nome']); ?></td>
            <td><?php echo fmt_num_min($t['qtd_recebida']) . ' ' . e($t['item_recebido_unidade']) . ' de ' . e($t['item_recebido_nome']); ?></td>
            <td class="text-muted"><?php echo e($t['observacao'] ?: '—'); ?></td>
            <td class="pe-3 text-muted"><?php echo e($t['usuario_nome']); ?></td>
          </tr>
        <?php } ?>
        <?php if (!count($trocas)) { ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma troca registrada.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modalTroca" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="trocas_salvar.php">
      <?php csrf_field(); ?>
      <div class="modal-header">
        <h5 class="modal-title">Nova Troca Solidária</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Data</label>
            <input type="date" name="data_troca" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Parceiro</label>
            <input type="text" name="parceiro" class="form-control" placeholder="Ex: Empresa X" required>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Material entregue (sai do estoque)</label>
            <select name="item_entregue_id" class="form-select" required>
              <?php foreach ($itens as $it) { ?>
                <option value="<?php echo $it['id']; ?>"><?php echo e($it['nome']); ?> (<?php echo e($it['unidade']); ?>)</option>
              <?php } ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Quantidade entregue</label>
            <input type="number" step="0.001" min="0" name="qtd_entregue" class="form-control" required>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label small fw-semibold">Material recebido (entra no estoque)</label>
            <select name="item_recebido_id" class="form-select" required>
              <?php foreach ($itens as $it) { ?>
                <option value="<?php echo $it['id']; ?>"><?php echo e($it['nome']); ?> (<?php echo e($it['unidade']); ?>)</option>
              <?php } ?>
            </select>
          </div>
          <div class="col">
            <label class="form-label small fw-semibold">Quantidade recebida</label>
            <input type="number" step="0.001" min="0" name="qtd_recebida" class="form-control" required>
          </div>
        </div>
        <div class="mb-1">
          <label class="form-label small fw-semibold">Observação</label>
          <input type="text" name="observacao" class="form-control">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sigis-outline" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-sigis">Registrar</button>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
