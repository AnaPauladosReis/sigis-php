<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$instituicoes = array();
$itens = array();
$projetos = array();
$termos = array();

if ($q !== '') {
    $like = '%' . like_escapar($q) . '%';

    $stmt = $pdo->prepare('SELECT id, nome, bairro, tipo FROM instituicoes WHERE nome LIKE ? ORDER BY nome LIMIT 10');
    $stmt->execute(array($like));
    $instituicoes = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT i.id, i.nome, i.unidade, g.nome AS grupo_nome FROM itens i LEFT JOIN grupos_impacto g ON g.id = i.grupo_id WHERE i.nome LIKE ? ORDER BY i.nome LIMIT 10');
    $stmt->execute(array($like));
    $itens = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT id, nome, status FROM projetos WHERE nome LIKE ? ORDER BY nome LIMIT 10');
    $stmt->execute(array($like));
    $projetos = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT t.id, t.numero, t.emitido_em, i.nome AS instituicao_nome
         FROM termos t JOIN doacoes d ON d.id = t.doacao_id JOIN instituicoes i ON i.id = d.instituicao_id
         WHERE t.numero LIKE ? ORDER BY t.id DESC LIMIT 10'
    );
    $stmt->execute(array($like));
    $termos = $stmt->fetchAll();
}

$totalResultados = count($instituicoes) + count($itens) + count($projetos) + count($termos);

$pageTitle = 'Busca';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="mb-3">
  <div class="fw-bold" style="font-size:1.35rem">Busca em SIGIS</div>
  <div class="text-muted">
    <?php if ($q === '') { ?>
      Digite um termo na busca da barra superior.
    <?php } else { ?>
      <?php echo fmt_num($totalResultados); ?> resultado(s) para "<?php echo e($q); ?>"
    <?php } ?>
  </div>
</div>

<?php if ($q !== '') { ?>
<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Instituições</div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <tbody>
            <?php foreach ($instituicoes as $i) { ?>
              <tr>
                <td class="ps-3"><a href="instituicao.php?id=<?php echo $i['id']; ?>" class="fw-medium text-dark text-decoration-none"><?php echo e($i['nome']); ?></a></td>
                <td class="pe-3 text-muted small"><?php echo e(implode(' · ', array_filter(array($i['bairro'], $i['tipo'])))); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($instituicoes)) { ?>
              <tr><td class="text-center text-muted py-3">Nenhuma instituição encontrada.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Projetos Sociais</div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <tbody>
            <?php foreach ($projetos as $p) { ?>
              <tr>
                <td class="ps-3"><a href="projeto.php?id=<?php echo $p['id']; ?>" class="fw-medium text-dark text-decoration-none"><?php echo e($p['nome']); ?></a></td>
                <td class="pe-3 text-muted small"><?php echo e($p['status']); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($projetos)) { ?>
              <tr><td class="text-center text-muted py-3">Nenhum projeto encontrado.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Itens</div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <tbody>
            <?php foreach ($itens as $it) { ?>
              <tr>
                <td class="ps-3"><a href="grupos.php" class="fw-medium text-dark text-decoration-none"><?php echo e($it['nome']); ?></a></td>
                <td class="pe-3 text-muted small"><?php echo e($it['grupo_nome'] ?: '—'); ?> · <?php echo e($it['unidade']); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($itens)) { ?>
              <tr><td class="text-center text-muted py-3">Nenhum item encontrado.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="p-3 pb-2 fw-semibold" style="font-size:.9rem">Termos de Doação</div>
      <div class="table-responsive">
        <table class="table table-sigis mb-0">
          <tbody>
            <?php foreach ($termos as $t) { ?>
              <tr>
                <td class="ps-3"><a href="termo.php?id=<?php echo $t['id']; ?>" target="_blank" rel="noopener" class="fw-medium text-decoration-none"><?php echo e($t['numero']); ?></a></td>
                <td class="pe-3 text-muted small"><?php echo e($t['instituicao_nome']); ?></td>
              </tr>
            <?php } ?>
            <?php if (!count($termos)) { ?>
              <tr><td class="text-center text-muted py-3">Nenhum termo encontrado.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php } ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
