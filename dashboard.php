<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$hoje = new DateTime();

// ---- Periodo do dashboard (mes atual, ano atual ou personalizado) ----
$periodo = isset($_GET['periodo']) && in_array($_GET['periodo'], array('mes', 'ano', 'personalizado'), true) ? $_GET['periodo'] : 'mes';
if ($periodo === 'personalizado' && validar_data($_GET['data_inicio'] ?? '') && validar_data($_GET['data_fim'] ?? '')) {
    $dataInicio = $_GET['data_inicio'];
    $dataFim = $_GET['data_fim'];
    if ($dataInicio > $dataFim) {
        $tmp = $dataInicio; $dataInicio = $dataFim; $dataFim = $tmp;
    }
} elseif ($periodo === 'ano') {
    $dataInicio = $hoje->format('Y-01-01');
    $dataFim = $hoje->format('Y-m-d');
} else {
    if ($periodo === 'personalizado') {
        flash_set('Período personalizado inválido. Mostrando o mês atual.', 'danger');
    }
    $periodo = 'mes';
    $dataInicio = $hoje->format('Y-m-01');
    $dataFim = $hoje->format('Y-m-d');
}

// ---- KPIs (todos escopados ao periodo selecionado, exceto projetos ativos) ----
$stmt = $pdo->prepare('SELECT COUNT(DISTINCT instituicao_id) FROM doacoes WHERE data_doacao BETWEEN ? AND ?');
$stmt->execute(array($dataInicio, $dataFim));
$instituicoesAtendidas = (int)$stmt->fetchColumn();

$projetosAtivos = (int)$pdo->query("SELECT COUNT(*) FROM projetos WHERE status = 'Ativo'")->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM doacoes WHERE data_doacao BETWEEN ? AND ?');
$stmt->execute(array($dataInicio, $dataFim));
$doacoesRealizadas = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM producoes WHERE data_producao BETWEEN ? AND ?');
$stmt->execute(array($dataInicio, $dataFim));
$itensProduzidos = (int)$stmt->fetchColumn();

// Itens doados: a soma bruta de quantidade mistura unidades (un + kg + L), por
// isso o total e quebrado por unidade em vez de somado num unico numero.
$stmt = $pdo->prepare(
    "SELECT i.unidade, COALESCE(SUM(di.quantidade), 0) AS total
     FROM doacao_itens di JOIN doacoes d ON d.id = di.doacao_id JOIN itens i ON i.id = di.item_id
     WHERE d.data_doacao BETWEEN ? AND ?
     GROUP BY i.unidade ORDER BY total DESC"
);
$stmt->execute(array($dataInicio, $dataFim));
$itensDoadosPorUnidade = $stmt->fetchAll();
$itensDoadosTexto = '0';
if (count($itensDoadosPorUnidade)) {
    $partes = array();
    foreach ($itensDoadosPorUnidade as $r) {
        $partes[] = fmt_num_min($r['total']) . ' ' . $r['unidade'];
    }
    $itensDoadosTexto = implode(' · ', $partes);
}

$stmt = $pdo->prepare('SELECT COALESCE(SUM(residuo_kg), 0) FROM producoes WHERE data_producao BETWEEN ? AND ?');
$stmt->execute(array($dataInicio, $dataFim));
$residuoTotal = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(vidas_impactadas), 0) FROM doacoes WHERE data_doacao BETWEEN ? AND ?');
$stmt->execute(array($dataInicio, $dataFim));
$vidasTotal = (float)$stmt->fetchColumn();

// Toneladas reutilizadas: peso do material recebido (entradas) que entrou para reaproveitamento.
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(e.quantidade * i.peso_unitario), 0)
     FROM entradas e JOIN itens i ON i.id = e.item_id
     WHERE e.data_entrada BETWEEN ? AND ?"
);
$stmt->execute(array($dataInicio, $dataFim));
$toneladasReutilizadas = (float)$stmt->fetchColumn() / 1000;
$itensSemPeso = (int)$pdo->query('SELECT COUNT(*) FROM itens WHERE ativo = 1 AND peso_unitario = 0')->fetchColumn();

$kpis = array(
    array('label' => 'Instituições atendidas', 'value' => fmt_num($instituicoesAtendidas)),
    array('label' => 'Projetos ativos', 'value' => fmt_num($projetosAtivos)),
    array('label' => 'Doações realizadas', 'value' => fmt_num($doacoesRealizadas)),
    array('label' => 'Itens produzidos', 'value' => fmt_num($itensProduzidos)),
    array('label' => 'Itens doados', 'value' => $itensDoadosTexto),
    array('label' => 'Resíduos reaproveitados', 'value' => fmt_num($residuoTotal) . ' kg'),
    array('label' => 'Vidas impactadas', 'value' => fmt_num($vidasTotal, 1)),
    array(
        'label' => 'Toneladas reutilizadas', 'value' => fmt_num_min($toneladasReutilizadas, 3) . ' t',
        'nota' => $itensSemPeso > 0 ? ($itensSemPeso . ' itens sem peso cadastrado — valor subestimado') : null,
    ),
);

// ---- Producao social por mes (ultimos 6 meses) ----
$producaoChart = array();
$maxQtd = 0;
$meses = array();
for ($i = 5; $i >= 0; $i--) {
    $m = new DateTime("first day of -$i month");
    $meses[$m->format('Y-m')] = 0.0;
}
$stmt = $pdo->prepare("SELECT DATE_FORMAT(data_producao, '%Y-%m') as ym, COALESCE(SUM(quantidade_gerada),0) as total FROM producoes WHERE data_producao >= ? GROUP BY ym");
$stmt->execute(array((new DateTime('first day of -5 month'))->format('Y-m-01')));
foreach ($stmt->fetchAll() as $row) {
    if (isset($meses[$row['ym']])) {
        $meses[$row['ym']] = (float)$row['total'];
    }
}
$maxQtd = max(1, max($meses));
$mesesPt = array('01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Abr', '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago', '09' => 'Set', '10' => 'Out', '11' => 'Nov', '12' => 'Dez');
foreach ($meses as $ym => $total) {
    $mm = substr($ym, 5, 2);
    $pct = max(6, round(($total / $maxQtd) * 100));
    $producaoChart[] = array('label' => $mesesPt[$mm], 'height' => $pct . '%');
}

// ---- Distribuicao de vidas impactadas por projeto ----
$distribuicaoLegenda = array();
$stmt = $pdo->query("SELECT p.nome, COALESCE(SUM(di.vidas_impactadas),0) as vidas FROM doacao_itens di JOIN projetos p ON p.id = di.projeto_id GROUP BY p.id, p.nome HAVING vidas > 0 ORDER BY vidas DESC");
$rows = $stmt->fetchAll();
$totalVidasProjetos = 0;
foreach ($rows as $r) { $totalVidasProjetos += (float)$r['vidas']; }
$palette = array('#2B5FAD', '#5B85C4', '#8FA8D6', '#C7D4EA', '#EEF0F3');
$gradientParts = array();
$acc = 0;
foreach ($rows as $i => $r) {
    $pct = $totalVidasProjetos > 0 ? round(((float)$r['vidas'] / $totalVidasProjetos) * 100) : 0;
    $color = isset($palette[$i]) ? $palette[$i] : '#EEF0F3';
    $distribuicaoLegenda[] = array('label' => $r['nome'], 'color' => $color, 'pct' => $pct . '%');
    $gradientParts[] = $color . ' ' . $acc . '% ' . ($acc + $pct) . '%';
    $acc += $pct;
}
$donutGradient = count($gradientParts) ? implode(', ', $gradientParts) : '#EEF0F3 0% 100%';

// ---- Atividade recente (ultimos 6 eventos) ----
$sqlAtiv = "
(SELECT e.data_entrada as dt, e.criado_em as ts, 'Entrada de material registrada' as acao, p.nome as projeto, COALESCE(u.nome,'Administrador') as usuario
 FROM entradas e LEFT JOIN projetos p ON p.id = e.projeto_id LEFT JOIN usuarios u ON u.id = e.criado_por)
UNION ALL
(SELECT pr.data_producao as dt, pr.criado_em as ts, 'Produção social registrada' as acao, p.nome as projeto, COALESCE(u.nome,'Administrador') as usuario
 FROM producoes pr LEFT JOIN projetos p ON p.id = pr.projeto_id LEFT JOIN usuarios u ON u.id = pr.criado_por)
UNION ALL
(SELECT d.data_doacao as dt, d.criado_em as ts, 'Doação direcionada' as acao, p.nome as projeto, COALESCE(u.nome,'Administrador') as usuario
 FROM doacoes d LEFT JOIN projetos p ON p.id = d.projeto_id LEFT JOIN usuarios u ON u.id = d.criado_por)
UNION ALL
(SELECT t.emitido_em as dt, t.emitido_em as ts, 'Termo de doação emitido' as acao, p.nome as projeto, 'Administrador' as usuario
 FROM termos t JOIN doacoes d ON d.id = t.doacao_id LEFT JOIN projetos p ON p.id = d.projeto_id)
ORDER BY ts DESC
LIMIT 6";
$atividades = $pdo->query($sqlAtiv)->fetchAll();

// ---- Itens abaixo do estoque minimo ----
$itensBaixos = $pdo->query(
    "SELECT i.nome, i.unidade, es.saldo, es.minimo
     FROM estoque es JOIN itens i ON i.id = es.item_id
     WHERE i.ativo = 1 AND es.minimo > 0 AND es.saldo < es.minimo
     ORDER BY i.nome"
)->fetchAll();

$pageTitle = 'Dashboard administrativo';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <div class="fw-bold" style="font-size:1.35rem"><?php echo e($pageTitle); ?></div>
    <div class="text-muted">Visão consolidada das ações da Gerência de Responsabilidade Social</div>
  </div>
  <form method="get" class="d-flex align-items-center gap-2">
    <select name="periodo" id="periodoSelect" class="form-select form-select-sm" onchange="document.getElementById('camposPersonalizado').classList.toggle('d-none', this.value !== 'personalizado')">
      <option value="mes" <?php echo $periodo === 'mes' ? 'selected' : ''; ?>>Mês atual</option>
      <option value="ano" <?php echo $periodo === 'ano' ? 'selected' : ''; ?>>Ano atual</option>
      <option value="personalizado" <?php echo $periodo === 'personalizado' ? 'selected' : ''; ?>>Personalizado</option>
    </select>
    <div id="camposPersonalizado" class="d-flex align-items-center gap-2 <?php echo $periodo === 'personalizado' ? '' : 'd-none'; ?>">
      <input type="date" name="data_inicio" class="form-control form-control-sm" value="<?php echo e($dataInicio); ?>" max="<?php echo date('Y-m-d'); ?>">
      <span class="text-muted small">até</span>
      <input type="date" name="data_fim" class="form-control form-control-sm" value="<?php echo e($dataFim); ?>" max="<?php echo date('Y-m-d'); ?>">
    </div>
    <button type="submit" class="btn btn-sigis btn-sm">Filtrar</button>
  </form>
</div>

<div class="row g-3 mb-3">
  <?php foreach ($kpis as $k) { ?>
    <div class="col-6 col-xl-3">
      <div class="card p-3 h-100">
        <div class="kpi-label mb-2"><?php echo e($k['label']); ?></div>
        <div class="kpi-value"><?php echo e($k['value']); ?></div>
        <?php if (!empty($k['nota'])) { ?>
          <div class="small text-muted mt-1" title="Pesos unitários incompletos no cadastro de itens"><?php echo e($k['nota']); ?></div>
        <?php } ?>
      </div>
    </div>
  <?php } ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card p-3 h-100">
      <h3 class="fs-6 fw-semibold mb-3">Produção social por mês</h3>
      <div class="bars">
        <?php foreach ($producaoChart as $b) { ?>
          <div class="bar-col">
            <div class="bar" style="height:<?php echo e($b['height']); ?>"></div>
            <div class="small text-muted"><?php echo e($b['label']); ?></div>
          </div>
        <?php } ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card p-3 h-100">
      <h3 class="fs-6 fw-semibold mb-3">Distribuição por projeto</h3>
      <?php if (count($distribuicaoLegenda)) { ?>
        <div class="donut" style="background:conic-gradient(<?php echo $donutGradient; ?>)"></div>
        <div>
          <?php foreach ($distribuicaoLegenda as $d) { ?>
            <div class="d-flex align-items-center gap-2 small mb-2">
              <div class="legend-dot" style="background:<?php echo e($d['color']); ?>"></div>
              <div class="flex-fill"><?php echo e($d['label']); ?></div>
              <div class="fw-semibold"><?php echo e($d['pct']); ?></div>
            </div>
          <?php } ?>
        </div>
      <?php } else { ?>
        <div class="text-muted small">Nenhuma doação registrada ainda.</div>
      <?php } ?>
    </div>
  </div>
</div>

<?php if (count($itensBaixos)) { ?>
  <div class="card mb-3">
    <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Itens abaixo do estoque mínimo</div>
    <div class="table-responsive">
      <table class="table table-sigis mb-0">
        <thead><tr><th class="ps-3">Item</th><th>Saldo</th><th class="pe-3">Mínimo</th></tr></thead>
        <tbody>
          <?php foreach ($itensBaixos as $it) { ?>
            <tr>
              <td class="ps-3 fw-medium text-dark"><?php echo e($it['nome']); ?></td>
              <td class="fw-semibold" style="color:#C1662F"><?php echo fmt_num_min($it['saldo']) . ' ' . e($it['unidade']); ?></td>
              <td class="pe-3 text-muted"><?php echo fmt_num_min($it['minimo']) . ' ' . e($it['unidade']); ?></td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </div>
<?php } ?>

<div class="card">
  <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Atividade recente</div>
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead><tr><th class="ps-3">Data</th><th>Ação</th><th>Projeto</th><th class="pe-3">Usuário</th></tr></thead>
      <tbody>
        <?php foreach ($atividades as $a) { ?>
          <tr>
            <td class="ps-3"><?php echo e(date('d/m', strtotime($a['dt']))); ?></td>
            <td class="fw-medium text-dark"><?php echo e($a['acao']); ?></td>
            <td><?php echo e($a['projeto'] ?: '—'); ?></td>
            <td class="pe-3 text-muted"><?php echo e($a['usuario']); ?></td>
          </tr>
        <?php } ?>
        <?php if (!count($atividades)) { ?>
          <tr><td colspan="4" class="text-center text-muted py-4">Nenhuma atividade registrada ainda.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
