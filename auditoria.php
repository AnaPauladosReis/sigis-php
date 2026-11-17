<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_perfil('admin');

$usuarioId = isset($_GET['usuario_id']) && $_GET['usuario_id'] !== '' ? (int)$_GET['usuario_id'] : null;
$entidade = isset($_GET['entidade']) && $_GET['entidade'] !== '' ? $_GET['entidade'] : null;
$acao = isset($_GET['acao']) && $_GET['acao'] !== '' ? $_GET['acao'] : null;
$dataInicio = isset($_GET['data_inicio']) && $_GET['data_inicio'] !== '' ? $_GET['data_inicio'] : null;
$dataFim = isset($_GET['data_fim']) && $_GET['data_fim'] !== '' ? $_GET['data_fim'] : null;

$acoes = array(
    'criar' => 'Criar', 'atualizar' => 'Atualizar', 'excluir' => 'Excluir',
    'login' => 'Login', 'login_falha' => 'Falha de login', 'logout' => 'Logout',
    'alterar_senha' => 'Alterar senha', 'redefinir_senha' => 'Redefinir senha',
);

$where = array();
$params = array();
if ($usuarioId) { $where[] = 'a.usuario_id = ?'; $params[] = $usuarioId; }
if ($entidade) { $where[] = 'a.entidade = ?'; $params[] = $entidade; }
if ($acao && isset($acoes[$acao])) { $where[] = 'a.acao = ?'; $params[] = $acao; }
if ($dataInicio) { $where[] = 'DATE(a.criado_em) >= ?'; $params[] = $dataInicio; }
if ($dataFim) { $where[] = 'DATE(a.criado_em) <= ?'; $params[] = $dataFim; }
$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT a.*, u.nome AS usuario_nome
        FROM auditoria a
        LEFT JOIN usuarios u ON u.id = a.usuario_id
        $whereSql
        ORDER BY a.criado_em DESC, a.id DESC
        LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$registros = $stmt->fetchAll();

$entidades = $pdo->query('SELECT DISTINCT entidade FROM auditoria ORDER BY entidade')->fetchAll(PDO::FETCH_COLUMN);
$usuarios = $pdo->query('SELECT id, nome FROM usuarios ORDER BY nome')->fetchAll();

/** Compara "antes" e "depois" e devolve so os campos que mudaram, para exibir um resumo legivel. */
function auditoria_diferencas($antesJson, $depoisJson) {
    $antes = $antesJson ? json_decode($antesJson, true) : array();
    $depois = $depoisJson ? json_decode($depoisJson, true) : array();
    if (!$antes && !$depois) {
        return array();
    }
    if (!$antes) {
        return array_map(function ($v) { return array(null, $v); }, $depois);
    }
    if (!$depois) {
        return array_map(function ($v) { return array($v, null); }, $antes);
    }
    $diferencas = array();
    foreach ($depois as $campo => $valorNovo) {
        $valorAntigo = isset($antes[$campo]) ? $antes[$campo] : null;
        $mudou = is_array($valorNovo) || is_array($valorAntigo)
            ? $valorAntigo !== $valorNovo
            : (is_numeric($valorAntigo) && is_numeric($valorNovo) ? (float)$valorAntigo !== (float)$valorNovo : (string)$valorAntigo !== (string)$valorNovo);
        if ($mudou) {
            $diferencas[$campo] = array($valorAntigo, $valorNovo);
        }
    }
    // Campos que so existiam no "antes" (removidos no "depois") tambem contam como mudanca.
    foreach ($antes as $campo => $valorAntigo) {
        if (!array_key_exists($campo, $depois)) {
            $diferencas[$campo] = array($valorAntigo, null);
        }
    }
    return $diferencas;
}

function auditoria_valor_fmt($v) {
    if ($v === null) { return '—'; }
    if (is_array($v)) { return json_encode($v, JSON_UNESCAPED_UNICODE); }
    if (is_bool($v)) { return $v ? '1' : '0'; }
    return (string)$v;
}

require __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <div class="fw-bold" style="font-size:1.35rem">Auditoria</div>
    <div class="text-muted">Registro de ações de criação, alteração, exclusão e acesso ao sistema</div>
  </div>
</div>

<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <select name="usuario_id" class="form-select form-select-sm">
      <option value="">Todos os usuários</option>
      <?php foreach ($usuarios as $us) { ?>
        <option value="<?php echo $us['id']; ?>" <?php echo $usuarioId == $us['id'] ? 'selected' : ''; ?>><?php echo e($us['nome']); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="entidade" class="form-select form-select-sm">
      <option value="">Todas as entidades</option>
      <?php foreach ($entidades as $ent) { ?>
        <option value="<?php echo e($ent); ?>" <?php echo $entidade === $ent ? 'selected' : ''; ?>><?php echo e($ent); ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col-auto">
    <select name="acao" class="form-select form-select-sm">
      <option value="">Todas as ações</option>
      <?php foreach ($acoes as $val => $label) { ?>
        <option value="<?php echo e($val); ?>" <?php echo $acao === $val ? 'selected' : ''; ?>><?php echo e($label); ?></option>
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
      <thead><tr><th class="ps-3">Data</th><th>Usuário</th><th>Ação</th><th>Entidade</th><th>Registro</th><th class="pe-3">Alterações</th></tr></thead>
      <tbody>
        <?php foreach ($registros as $r) {
            $diferencas = auditoria_diferencas($r['antes'], $r['depois']);
        ?>
          <tr>
            <td class="ps-3 text-nowrap"><?php echo e(date('d/m/Y H:i', strtotime($r['criado_em']))); ?></td>
            <td class="text-muted"><?php echo e($r['usuario_nome'] ?: '—'); ?></td>
            <td><?php echo e($acoes[$r['acao']] ?? $r['acao']); ?></td>
            <td class="fw-medium text-dark"><?php echo e($r['entidade']); ?></td>
            <td class="text-muted">#<?php echo e($r['entidade_id'] ?? '—'); ?></td>
            <td class="pe-3 small">
              <?php if (!count($diferencas)) { ?>
                <span class="text-muted">—</span>
              <?php } else { ?>
                <?php foreach ($diferencas as $campo => $valores) { ?>
                  <div><span class="text-muted"><?php echo e($campo); ?>:</span> <?php echo e(auditoria_valor_fmt($valores[0])); ?> → <strong class="text-dark"><?php echo e(auditoria_valor_fmt($valores[1])); ?></strong></div>
                <?php } ?>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
        <?php if (!count($registros)) { ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Nenhum registro de auditoria encontrado.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
