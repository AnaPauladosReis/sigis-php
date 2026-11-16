<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT p.*, g.nome AS grupo_nome FROM projetos p LEFT JOIN grupos_impacto g ON g.id = p.grupo_id WHERE p.id = ?');
$stmt->execute(array($id));
$projeto = $stmt->fetch();

if (!$projeto) {
    flash_set('Projeto não encontrado.', 'danger');
    redirect('projetos.php');
}

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantidade),0) AS itens, COALESCE(SUM(peso),0) AS peso, COUNT(*) AS qtd FROM entradas WHERE projeto_id = ?');
$stmt->execute(array($id));
$statsEntradas = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(quantidade_gerada),0) AS gerado, COALESCE(SUM(residuo_kg),0) AS residuo, COUNT(*) AS qtd FROM producoes WHERE projeto_id = ?');
$stmt->execute(array($id));
$statsProducao = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(vidas_impactadas),0) AS vidas, COUNT(*) AS qtd FROM doacoes WHERE projeto_id = ?');
$stmt->execute(array($id));
$statsDoacoes = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT e.data_entrada, e.quantidade, i.nome AS item_nome, i.unidade, COALESCE(o.nome, e.origem) AS origem_nome
     FROM entradas e LEFT JOIN origens o ON o.id = e.origem_id JOIN itens i ON i.id = e.item_id
     WHERE e.projeto_id = ? ORDER BY e.data_entrada DESC, e.id DESC LIMIT 10'
);
$stmt->execute(array($id));
$entradas = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT pr.data_producao, pr.quantidade_gerada, pr.unidade_gerada, pr.residuo_kg, COALESCE(ig.nome, pr.produto_gerado) AS produto_nome
     FROM producoes pr LEFT JOIN itens ig ON ig.id = pr.item_gerado_id
     WHERE pr.projeto_id = ? ORDER BY pr.data_producao DESC, pr.id DESC LIMIT 10'
);
$stmt->execute(array($id));
$producoes = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT d.data_doacao, d.vidas_impactadas, i.nome AS instituicao_nome, t.id AS termo_id, t.numero AS termo_numero
     FROM doacoes d JOIN instituicoes i ON i.id = d.instituicao_id LEFT JOIN termos t ON t.doacao_id = d.id
     WHERE d.projeto_id = ? ORDER BY d.data_doacao DESC, d.id DESC LIMIT 10'
);
$stmt->execute(array($id));
$doacoes = $stmt->fetchAll();

$pageTitle = $projeto['nome'];
require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <div class="fw-bold" style="font-size:1.35rem"><?php echo e($projeto['nome']); ?></div>
      <?php
      $badgesPorStatus = array(
          'Ativo' => array('bg' => '#E8F5EC', 'cor' => '#2E8B57'),
          'Inativo' => array('bg' => '#EEF0F3', 'cor' => '#98A2B3'),
          'Encerrado' => array('bg' => '#F3E7E7', 'cor' => '#9B2C2C'),
      );
      $badge = isset($badgesPorStatus[$projeto['status']]) ? $badgesPorStatus[$projeto['status']] : $badgesPorStatus['Ativo'];
      ?>
      <span class="badge rounded-pill" style="background:<?php echo $badge['bg']; ?>;color:<?php echo $badge['cor']; ?>;font-weight:700"><?php echo e($projeto['status']); ?></span>
    </div>
    <div class="text-muted"><?php echo e($projeto['descricao']); ?></div>
    <div class="small text-muted mt-1">Grupo de impacto: <strong class="text-dark"><?php echo e($projeto['grupo_nome'] ?: '—'); ?></strong></div>
  </div>
  <a href="projetos.php" class="btn btn-sigis-outline">Voltar aos Projetos</a>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3">
    <div class="card p-3 h-100">
      <div class="kpi-label mb-2">Entradas registradas</div>
      <div class="kpi-value"><?php echo fmt_num($statsEntradas['qtd']); ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card p-3 h-100">
      <div class="kpi-label mb-2">Peso recebido</div>
      <div class="kpi-value"><?php echo fmt_num($statsEntradas['peso'], 1); ?> kg</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card p-3 h-100">
      <div class="kpi-label mb-2">Resíduo reaproveitado</div>
      <div class="kpi-value"><?php echo fmt_num($statsProducao['residuo'], 1); ?> kg</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card p-3 h-100">
      <div class="kpi-label mb-2">Vidas impactadas</div>
      <div class="kpi-value"><?php echo fmt_num($statsDoacoes['vidas'], 1); ?></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="d-flex justify-content-between align-items-center p-3 pb-2">
        <div class="fw-semibold" style="font-size:.9rem">Entradas de materiais</div>
        <a class="small fw-semibold text-decoration-none" style="color:var(--blue)" href="entradas.php?projeto_id=<?php echo $id; ?>">Ver todas</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <thead><tr><th class="ps-3">Data</th><th>Item</th><th class="pe-3">Qtd.</th></tr></thead>
          <tbody>
            <?php foreach ($entradas as $e) { ?>
              <tr>
                <td class="ps-3 text-nowrap"><?php echo e(date('d/m/Y', strtotime($e['data_entrada']))); ?></td>
                <td class="fw-medium text-dark"><?php echo e($e['item_nome']); ?></td>
                <td class="pe-3"><?php echo fmt_num_min($e['quantidade']) . ' ' . e($e['unidade']); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($entradas)) { ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Nenhuma entrada ainda.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="d-flex justify-content-between align-items-center p-3 pb-2">
        <div class="fw-semibold" style="font-size:.9rem">Produção social</div>
        <a class="small fw-semibold text-decoration-none" style="color:var(--blue)" href="producao.php?projeto_id=<?php echo $id; ?>">Ver todas</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <thead><tr><th class="ps-3">Data</th><th>Produto gerado</th><th class="pe-3">Qtd.</th></tr></thead>
          <tbody>
            <?php foreach ($producoes as $p) { ?>
              <tr>
                <td class="ps-3 text-nowrap"><?php echo e(date('d/m/Y', strtotime($p['data_producao']))); ?></td>
                <td class="fw-medium text-dark"><?php echo e($p['produto_nome']); ?></td>
                <td class="pe-3"><?php echo fmt_num($p['quantidade_gerada'], 0) . ' ' . e($p['unidade_gerada']); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($producoes)) { ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Nenhuma produção ainda.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="d-flex justify-content-between align-items-center p-3 pb-2">
        <div class="fw-semibold" style="font-size:.9rem">Doações direcionadas</div>
        <a class="small fw-semibold text-decoration-none" style="color:var(--blue)" href="doacoes_historico.php?projeto_id=<?php echo $id; ?>">Ver todas</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <thead><tr><th class="ps-3">Data</th><th>Instituição</th><th class="pe-3">Termo</th></tr></thead>
          <tbody>
            <?php foreach ($doacoes as $d) { ?>
              <tr>
                <td class="ps-3 text-nowrap"><?php echo e(date('d/m/Y', strtotime($d['data_doacao']))); ?></td>
                <td class="fw-medium text-dark"><?php echo e($d['instituicao_nome']); ?></td>
                <td class="pe-3">
                  <?php if ($d['termo_id']) { ?>
                    <a href="termo.php?id=<?php echo $d['termo_id']; ?>" target="_blank" rel="noopener"><?php echo e($d['termo_numero']); ?></a>
                  <?php } else { ?>—<?php } ?>
                </td>
              </tr>
            <?php } ?>
            <?php if (!count($doacoes)) { ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Nenhuma doação ainda.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
