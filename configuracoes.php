<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('admin');

$campos = array(
    'termo_regional' => 'Regional',
    'termo_cidade' => 'Cidade de emissão do termo',
    'termo_signatario_nome' => 'Nome do(a) signatário(a)',
    'termo_signatario_cargo' => 'Cargo do(a) signatário(a)',
    'termo_numero_inicial' => 'Número inicial do termo',
);

$valores = array();
foreach (array_keys($campos) as $chave) {
    $valores[$chave] = config_get($pdo, $chave);
}

$pageTitle = 'Configurações';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Configurações</div>
    <div class="text-muted">Dados do termo de doação e numeração</div>
  </div>
</div>

<div class="card" style="max-width:640px">
  <div class="card-body">
    <form method="post" action="configuracoes_salvar.php">
      <?php csrf_field(); ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Regional</label>
        <input type="text" name="termo_regional" class="form-control" value="<?php echo e($valores['termo_regional']); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Cidade de emissão do termo</label>
        <input type="text" name="termo_cidade" class="form-control" value="<?php echo e($valores['termo_cidade']); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Nome do(a) signatário(a)</label>
        <input type="text" name="termo_signatario_nome" class="form-control" value="<?php echo e($valores['termo_signatario_nome']); ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Cargo do(a) signatário(a)</label>
        <input type="text" name="termo_signatario_cargo" class="form-control" value="<?php echo e($valores['termo_signatario_cargo']); ?>" required>
      </div>
      <div class="mb-1">
        <label class="form-label small fw-semibold">Número inicial do termo</label>
        <input type="number" step="1" min="1" name="termo_numero_inicial" class="form-control" value="<?php echo e($valores['termo_numero_inicial']); ?>" required>
        <div class="form-text">Só vale para o primeiro termo emitido de um ano — se já houver algum termo naquele ano, a numeração continua normalmente a partir do último emitido.</div>
      </div>
      <div class="mt-3">
        <button type="submit" class="btn btn-sigis">Salvar</button>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
