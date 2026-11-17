<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('doacoes');

$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;
$instituicaoIdFiltro = isset($_GET['instituicao_id']) && $_GET['instituicao_id'] !== '' ? (int)$_GET['instituicao_id'] : null;
$projetoIdFiltro = isset($_GET['projeto_id']) && $_GET['projeto_id'] !== '' ? (int)$_GET['projeto_id'] : null;

$where = array();
$params = array();
if ($dataInicio) { $where[] = 'd.data_doacao >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'd.data_doacao <= ?'; $params[] = $dataFim; }
if ($instituicaoIdFiltro) { $where[] = 'd.instituicao_id = ?'; $params[] = $instituicaoIdFiltro; }
if ($projetoIdFiltro) { $where[] = 'd.projeto_id = ?'; $params[] = $projetoIdFiltro; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM doacoes d $whereSql");
$stmt->execute($params);
$totalDoacoes = (int)$stmt->fetchColumn();

$pag = paginar(25, $totalDoacoes);
$stmt = $pdo->prepare(
    "SELECT d.id, d.data_doacao, d.vidas_impactadas, i.nome AS instituicao_nome, p.nome AS projeto_nome, t.id AS termo_id, t.numero AS termo_numero
     FROM doacoes d
     JOIN instituicoes i ON i.id = d.instituicao_id
     LEFT JOIN projetos p ON p.id = d.projeto_id
     LEFT JOIN termos t ON t.doacao_id = d.id
     $whereSql
     ORDER BY d.data_doacao DESC, d.id DESC
     LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}"
);
$stmt->execute($params);
$doacoes = $stmt->fetchAll();

$instituicoesFiltro = $pdo->query('SELECT id, nome FROM instituicoes ORDER BY nome')->fetchAll();
$projetosFiltro = $pdo->query('SELECT id, nome FROM projetos ORDER BY nome')->fetchAll();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Histórico de Doações</div>
    <div class="text-muted">Doações já direcionadas. Doações lançadas por engano podem ser canceladas, o que devolve os itens ao estoque.</div>
  </div>
  <a href="doacoes.php" class="btn btn-sigis">+ Nova Doação</a>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo e($dataInicio); ?>" placeholder="De">
  </div>
  <div class="col-auto">
    <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo e($dataFim); ?>" placeholder="Até">
  </div>
  <div class="col-auto">
    <select name="instituicao_id" class="form-select form-select-sm">
      <option value="">Todas as instituições</option>
      <?php foreach ($instituicoesFiltro as $i) { ?>
        <option value="<?php echo $i['id']; ?>" <?php echo $instituicaoIdFiltro == $i['id'] ? 'selected' : ''; ?>><?php echo e($i['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="projeto_id" class="form-select form-select-sm">
      <option value="">Todos os projetos</option>
      <?php foreach ($projetosFiltro as $p) { ?>
        <option value="<?php echo $p['id']; ?>" <?php echo $projetoIdFiltro == $p['id'] ? 'selected' : ''; ?>><?php echo e($p['nome']); ?></option>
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
      <thead><tr><th class="ps-3">Data</th><th>Instituição</th><th>Projeto</th><th>Vidas Impactadas</th><th>Termo</th><th class="pe-3 text-end">Ações</th></tr></thead>
      <tbody>
        <?php foreach ($doacoes as $d) { ?>
          <tr>
            <td class="ps-3 fw-medium text-dark"><?php echo e(date('d/m/Y', strtotime($d['data_doacao']))); ?></td>
            <td><?php echo e($d['instituicao_nome']); ?></td>
            <td><?php echo e($d['projeto_nome'] ?: '—'); ?></td>
            <td><?php echo fmt_num($d['vidas_impactadas'], 1); ?></td>
            <td>
              <?php if ($d['termo_id']) { ?>
                <a href="termo.php?id=<?php echo $d['termo_id']; ?>" target="_blank" rel="noopener"><?php echo e($d['termo_numero']); ?></a>
              <?php } else { ?>
                —
              <?php } ?>
            </td>
            <td class="pe-3 text-end">
              <div class="d-flex gap-1 justify-content-end flex-nowrap">
                <form method="post" action="doacoes_cancelar.php" class="d-inline" onsubmit="return confirm('Cancelar esta doação para \'<?php echo e($d['instituicao_nome']); ?>\'? Os itens voltarão ao estoque e o termo <?php echo e($d['termo_numero']); ?> será removido. Esta ação não pode ser desfeita.');">
                  <?php csrf_field(); ?>
                  <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                  <button type="submit" class="btn btn-sm btn-icon-delete" title="Cancelar doação (estornar itens ao estoque)">
                    <i class="bi bi-arrow-counterclockwise"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php } ?>
        <?php if (!count($doacoes)) { ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Nenhuma doação encontrada.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalDoacoes > $pag['por_pagina']) { ?>
    <div class="d-flex justify-content-between align-items-center p-3 pt-2">
      <div class="small text-muted"><?php echo fmt_num($totalDoacoes); ?> doação(ões) encontrada(s)</div>
      <?php echo paginacao_html($pag['pagina'], $totalDoacoes, $pag['por_pagina']); ?>
    </div>
  <?php } ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
