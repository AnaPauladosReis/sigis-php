<?php
/**
 * Cabecalho comum a todas as telas internas (pos-login).
 * Espera (opcional) que a pagina que o incluiu ja tenha definido $pageTitle.
 */
require_login();
$u = current_user();
$active = active_screen();

$screenTitles = array(
    'dashboard' => 'Dashboard administrativo',
    'projetos' => 'Projetos Sociais',
    'grupos' => 'Grupos de Impacto & Itens',
    'instituicoes' => 'Instituições Beneficiadas',
    'entradas' => 'Entradas de Materiais',
    'estoque' => 'Estoque de Itens',
    'producao' => 'Produção Social',
    'doacoes' => 'Direcionamento de Doações',
    'doacoes_historico' => 'Histórico de Doações',
    'termo' => 'Termo de Doação',
    'evidencias' => 'Evidências & Relatórios',
    'origens' => 'Origens das Entradas',
    'movimentacoes' => 'Histórico de Movimentações',
    'usuarios' => 'Usuários',
    'perfil' => 'Meu Perfil',
    'auditoria' => 'Auditoria',
    'configuracoes' => 'Configurações',
    'trocas' => 'Trocas Solidárias',
);
if (empty($pageTitle)) {
    $pageTitle = isset($screenTitles[$active]) ? $screenTitles[$active] : 'SIGIS';
}

$navConfig = array(
    array('label' => 'Painel', 'items' => array(
        array('id' => 'dashboard', 'label' => 'Dashboard'),
    )),
    array('label' => 'Cadastros', 'items' => array(
        array('id' => 'projetos', 'label' => 'Projetos Sociais', 'acao' => 'cadastros'),
        array('id' => 'grupos', 'label' => 'Grupos de Impacto', 'acao' => 'itens'),
        array('id' => 'instituicoes', 'label' => 'Instituições Beneficiadas', 'acao' => 'cadastros'),
    )),
    array('label' => 'Operações', 'items' => array(
        array('id' => 'entradas', 'label' => 'Entradas de Materiais', 'acao' => 'operacoes'),
        array('id' => 'origens', 'label' => 'Origens das Entradas', 'acao' => 'cadastros'),
        array('id' => 'estoque', 'label' => 'Estoque'),
        array('id' => 'producao', 'label' => 'Produção Social', 'acao' => 'operacoes'),
        array('id' => 'doacoes', 'label' => 'Direcionamento de Doações', 'acao' => 'doacoes'),
        array('id' => 'doacoes_historico', 'label' => 'Histórico de Doações', 'acao' => 'doacoes'),
        array('id' => 'trocas', 'label' => 'Trocas Solidárias', 'acao' => 'operacoes'),
    )),
    array('label' => 'Documentos', 'items' => array(
        array('id' => 'termo', 'label' => 'Termo de Doação'),
        array('id' => 'evidencias', 'label' => 'Evidências & Relatórios'),
    )),
);
// Esconde do menu (e dos links diretos) o que o perfil logado nao pode usar (tarefa 3.1).
foreach ($navConfig as &$grupoNav) {
    $grupoNav['items'] = array_values(array_filter($grupoNav['items'], function ($item) {
        return !isset($item['acao']) || pode_sessao($item['acao']);
    }));
}
unset($grupoNav);
$navConfig = array_values(array_filter($navConfig, function ($grupoNav) { return count($grupoNav['items']) > 0; }));

if (pode_sessao('admin')) {
    $navConfig[] = array('label' => 'Administração', 'items' => array(
        array('id' => 'usuarios', 'label' => 'Usuários'),
        array('id' => 'auditoria', 'label' => 'Auditoria'),
        array('id' => 'configuracoes', 'label' => 'Configurações'),
    ));
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SIGIS · <?php echo e($pageTitle); ?></title>
<link rel="icon" type="image/png" href="<?php echo e(asset_url('assets/img/favicon.png')); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?php echo e(asset_url('assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body>
<div class="d-flex">
  <nav class="sigis-sidebar flex-column p-3 d-flex">
    <div class="d-flex align-items-center gap-2 mb-4 px-1">
      <div class="brand-mark sm"><img src="<?php echo e(asset_url('assets/img/logo-hands.png')); ?>" alt="SIGIS"></div>
      <div class="text-white brand-word fs-5">SIGIS</div>
    </div>
    <?php foreach ($navConfig as $group) { ?>
      <div class="nav-group-label"><?php echo e($group['label']); ?></div>
      <div class="mb-3">
        <?php foreach ($group['items'] as $item) { ?>
          <a class="nav-link <?php echo $active === $item['id'] ? 'active' : ''; ?>" href="<?php echo e($item['id']); ?>.php">
            <span class="dot"></span><?php echo e($item['label']); ?>
          </a>
        <?php } ?>
      </div>
    <?php } ?>
    <div class="mt-auto pt-3 border-top border-secondary-subtle d-flex align-items-center gap-2">
      <div class="sigis-avatar">AD</div>
      <div style="min-width:0">
        <div class="text-white small fw-semibold text-truncate"><?php echo e($u['nome']); ?></div>
        <a href="perfil.php" class="small" style="color:#8FA8D6">Meu perfil</a>
        <span class="small" style="color:#8FA8D6"> · </span>
        <form method="post" action="logout.php" class="d-inline">
          <?php csrf_field(); ?>
          <button type="submit" class="btn btn-link small p-0 border-0 align-baseline" style="color:#8FA8D6">Sair</button>
        </form>
      </div>
    </div>
  </nav>

  <div class="flex-fill d-flex flex-column" style="min-width:0">
    <div class="sigis-topbar d-flex align-items-center justify-content-between px-4">
      <div class="fw-semibold" style="font-size:.95rem"><?php echo e($pageTitle); ?></div>
      <div class="d-flex align-items-center gap-3">
        <form class="d-none d-md-block" action="busca.php" method="get">
          <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar em SIGIS..." style="width:220px" value="<?php echo e(isset($_GET['q']) && $active === 'busca' ? $_GET['q'] : ''); ?>">
        </form>
        <div class="text-muted small"><?php echo date('d M Y'); ?></div>
      </div>
    </div>

    <div class="sigis-content flex-fill">
      <?php if ($flash) { ?>
        <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
          <?php echo e($flash['msg']); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php } ?>
