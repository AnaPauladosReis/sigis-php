<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$itemId = isset($_GET['item_id']) && $_GET['item_id'] !== '' ? (int)$_GET['item_id'] : null;
$tipo = isset($_GET['tipo']) && $_GET['tipo'] !== '' ? $_GET['tipo'] : null;
$usuarioId = isset($_GET['usuario_id']) && $_GET['usuario_id'] !== '' ? (int)$_GET['usuario_id'] : null;
$grupoId = isset($_GET['grupo_id']) && $_GET['grupo_id'] !== '' ? (int)$_GET['grupo_id'] : null;
$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$tipos = array(
    'entrada' => 'Entrada',
    'doacao' => 'Doação',
    'producao_consumo' => 'Produção (consumo)',
    'producao_gerado' => 'Produção (gerado)',
    'ajuste' => 'Ajuste manual',
    'troca' => 'Troca solidária',
);

$where = array();
$params = array();
if ($itemId) { $where[] = 'm.item_id = ?'; $params[] = $itemId; }
if ($tipo && isset($tipos[$tipo])) { $where[] = 'm.tipo = ?'; $params[] = $tipo; }
if ($usuarioId) { $where[] = 'm.usuario_id = ?'; $params[] = $usuarioId; }
if ($grupoId) { $where[] = 'i.grupo_id = ?'; $params[] = $grupoId; }
if ($dataInicio) { $where[] = 'DATE(m.criado_em) >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'DATE(m.criado_em) <= ?'; $params[] = $dataFim; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM movimentacoes m JOIN itens i ON i.id = m.item_id $whereSql");
$stmt->execute($params);
$totalMovimentacoes = (int)$stmt->fetchColumn();

$pag = paginar(25, $totalMovimentacoes);
$sql = "SELECT m.*, i.nome AS item_nome, i.unidade, u.nome AS usuario_nome
        FROM movimentacoes m
        JOIN itens i ON i.id = m.item_id
        LEFT JOIN usuarios u ON u.id = m.usuario_id
        $whereSql
        ORDER BY m.criado_em DESC, m.id DESC
        LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movimentacoes = $stmt->fetchAll();

$itens = $pdo->query('SELECT id, nome FROM itens ORDER BY nome')->fetchAll();
$usuarios = $pdo->query('SELECT id, nome FROM usuarios ORDER BY nome')->fetchAll();
$grupos = $pdo->query('SELECT id, nome FROM grupos_impacto ORDER BY nome')->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Histórico de Movimentações</div>
    <div class="text-muted">Toda entrada, saída e ajuste de estoque, por item</div>
  </div>
  <a href="estoque.php" class="btn btn-sigis-outline">Voltar ao Estoque</a>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <select name="item_id" class="form-select form-select-sm">
      <option value="">Todos os itens</option>
      <?php foreach ($itens as $it) { ?>
        <option value="<?php echo $it['id']; ?>" <?php echo $itemId == $it['id'] ? 'selected' : ''; ?>><?php echo e($it['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="tipo" class="form-select form-select-sm">
      <option value="">Todos os tipos</option>
      <?php foreach ($tipos as $val => $label) { ?>
        <option value="<?php echo e($val); ?>" <?php echo $tipo === $val ? 'selected' : ''; ?>><?php echo e($label); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="usuario_id" class="form-select form-select-sm">
      <option value="">Todos os usuários</option>
      <?php foreach ($usuarios as $us) { ?>
        <option value="<?php echo $us['id']; ?>" <?php echo $usuarioId == $us['id'] ? 'selected' : ''; ?>><?php echo e($us['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="grupo_id" class="form-select form-select-sm">
      <option value="">Todos os grupos</option>
      <?php foreach ($grupos as $g) { ?>
        <option value="<?php echo $g['id']; ?>" <?php echo $grupoId == $g['id'] ? 'selected' : ''; ?>><?php echo e($g['nome']); ?></option>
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

<div class="card">
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead><tr><th class="ps-3">Data</th><th>Item</th><th>Tipo</th><th>Quantidade</th><th>Saldo após</th><th>Motivo</th><th class="pe-3">Usuário</th></tr></thead>
      <tbody>
        <?php foreach ($movimentacoes as $m) {
            $positivo = (float)$m['quantidade'] >= 0;
        ?>
          <tr>
            <td class="ps-3 text-nowrap"><?php echo e(date('d/m/Y H:i', strtotime($m['criado_em']))); ?></td>
            <td class="fw-medium text-dark"><?php echo e($m['item_nome']); ?></td>
            <td><?php echo e($tipos[$m['tipo']] ?? $m['tipo']); ?></td>
            <td class="fw-semibold" style="color:<?php echo $positivo ? '#2E8B57' : '#9B2C2C'; ?>"><?php echo ($positivo ? '+' : '') . fmt_num_min($m['quantidade']) . ' ' . e($m['unidade']); ?></td>
            <td><?php echo fmt_num_min($m['saldo_apos']) . ' ' . e($m['unidade']); ?></td>
            <td class="text-muted"><?php echo e($m['motivo'] ?: '—'); ?></td>
            <td class="pe-3 text-muted"><?php echo e($m['usuario_nome'] ?: '—'); ?></td>
          </tr>
        <?php } ?>
        <?php if (!count($movimentacoes)) { ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Nenhuma movimentação encontrada.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalMovimentacoes > $pag['por_pagina']) { ?>
    <div class="d-flex justify-content-between align-items-center p-3 pt-2">
      <div class="small text-muted"><?php echo fmt_num($totalMovimentacoes); ?> movimentação(ões) encontrada(s)</div>
      <?php echo paginacao_html($pag['pagina'], $totalMovimentacoes, $pag['por_pagina']); ?>
    </div>
  <?php } ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
