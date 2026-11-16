<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/relatorios.php';
require_login();

$titulos = relatorio_titulos();
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

if (!isset($titulos[$tipo])) {
    flash_set('Relatório inválido.', 'danger');
    redirect('evidencias.php');
}

$rows = relatorio_buscar($pdo, $tipo, $dataInicio, $dataFim);
$colunas = count($rows) ? array_keys($rows[0]) : array();

$periodoTexto = 'Todos os registros';
if ($dataInicio && $dataFim) {
    $periodoTexto = 'De ' . date('d/m/Y', strtotime($dataInicio)) . ' até ' . date('d/m/Y', strtotime($dataFim));
} elseif ($dataInicio) {
    $periodoTexto = 'A partir de ' . date('d/m/Y', strtotime($dataInicio));
} elseif ($dataFim) {
    $periodoTexto = 'Até ' . date('d/m/Y', strtotime($dataFim));
}

$pageTitle = $titulos[$tipo];
require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3 no-print">
  <div>
    <div class="fw-bold" style="font-size:1.35rem"><?php echo e($titulos[$tipo]); ?></div>
    <div class="text-muted">Relatório gerencial · <?php echo e($periodoTexto); ?></div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sigis-outline" href="relatorios_exportar.php?<?php echo e(http_build_query($_GET)); ?>">Exportar CSV</a>
    <button class="btn btn-sigis" onclick="window.print()">Imprimir / Salvar PDF</button>
  </div>
</div>

<div class="card p-3">
  <div class="d-none d-print-block mb-3">
    <div class="fw-bold" style="font-size:1.2rem">SIGIS · <?php echo e($titulos[$tipo]); ?></div>
    <div class="text-muted small"><?php echo e($periodoTexto); ?> · Gerado em <?php echo e(date('d/m/Y H:i')); ?></div>
  </div>
  <div class="table-responsive">
    <table class="table table-sigis mb-0">
      <thead>
        <tr>
          <?php foreach ($colunas as $c) { ?>
            <th><?php echo e(str_replace('_', ' ', $c)); ?></th>
          <?php } ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r) { ?>
          <tr>
            <?php foreach ($r as $v) { ?>
              <td><?php echo e($v !== null && $v !== '' ? $v : '—'); ?></td>
            <?php } ?>
          </tr>
        <?php } ?>
        <?php if (!count($rows)) { ?>
          <tr><td colspan="<?php echo max(1, count($colunas)); ?>" class="text-center text-muted py-4">Sem dados para este relatório no período selecionado.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
