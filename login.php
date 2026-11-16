<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$erro = null;

$projetosAtivos = (int)$pdo->query("SELECT COUNT(*) FROM projetos WHERE status = 'Ativo'")->fetchColumn();
$vidasImpactadas = (float)$pdo->query('SELECT COALESCE(SUM(vidas_impactadas),0) FROM doacoes')->fetchColumn();
$instituicoesAtendidas = (int)$pdo->query('SELECT COUNT(DISTINCT instituicao_id) FROM doacoes')->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email']);
    $senha = (string)$_POST['senha'];
    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE (email = ? OR ip = ?) AND criado_em >= (NOW() - INTERVAL 15 MINUTE)');
    $stmt->execute(array($email, $ip));
    $falhasRecentes = (int)$stmt->fetchColumn();

    if ($falhasRecentes >= 5) {
        $erro = 'Muitas tentativas de login. Tente novamente em alguns minutos.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute(array($email));
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha_hash']) && (int)$user['ativo'] === 1) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_perfil'] = $user['perfil'];
            $_SESSION['user_trocar_senha'] = (bool)$user['trocar_senha'];
            auditar($pdo, 'login', 'usuarios', $user['id']);
            redirect('dashboard.php');
        } else {
            $pdo->prepare('INSERT INTO login_tentativas (email, ip) VALUES (?, ?)')->execute(array($email, $ip));
            auditar($pdo, 'login_falha', 'usuarios', $user ? $user['id'] : null, null, array('email' => $email));
            $erro = 'Usuário ou senha inválidos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SIGIS · Acessar plataforma</title>
<link rel="icon" type="image/png" href="<?php echo e(asset_url('assets/img/favicon.png')); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo e(asset_url('assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap row g-0">
  <div class="login-left col-lg-7 d-none d-lg-flex flex-column justify-content-center px-5" style="padding:64px 72px">
    <div class="blob1"></div><div class="blob2"></div>
    <div class="position-relative">
      <div class="d-flex align-items-center gap-2 mb-5">
        <div class="brand-mark"><img src="<?php echo e(asset_url('assets/img/logo-hands.png')); ?>" alt="SIGIS"></div>
        <div class="fs-3 brand-word">SIGIS</div>
      </div>
      <div class="text-uppercase small fw-semibold mb-2" style="color:#8FA8D6;letter-spacing:1.5px">Gerência de Responsabilidade Social</div>
      <h1 class="fw-bold mb-3" style="font-size:2.1rem;max-width:480px;line-height:1.25">Sistema Integrado de Gestão de Impacto Social, Produção Social e Doações</h1>
      <p style="color:#B8C4DA;max-width:440px">Centralize projetos sociais, controle de estoque, produção social, doações e indicadores de vidas impactadas em um único lugar.</p>
      <div class="d-flex gap-5 mt-5">
        <div><div class="fs-3 fw-bold"><?php echo fmt_num($projetosAtivos); ?></div><div class="small" style="color:#8FA8D6">Projetos ativos</div></div>
        <div><div class="fs-3 fw-bold"><?php echo fmt_num($vidasImpactadas, 1); ?></div><div class="small" style="color:#8FA8D6">Vidas impactadas</div></div>
        <div><div class="fs-3 fw-bold"><?php echo fmt_num($instituicoesAtendidas); ?></div><div class="small" style="color:#8FA8D6">Instituições atendidas</div></div>
      </div>
    </div>
  </div>
  <div class="col-lg-5 d-flex align-items-center justify-content-center p-4" style="min-height:100vh">
    <div style="width:100%;max-width:380px">
      <h1 class="fw-bold mb-1" style="font-size:1.4rem">Acessar plataforma</h1>
      <p class="text-muted mb-4">Entre com suas credenciais institucionais</p>
      <?php if ($erro) { ?>
        <div class="alert alert-danger py-2 small"><?php echo e($erro); ?></div>
      <?php } ?>
      <form method="post" novalidate>
        <?php csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Usuário</label>
          <input type="email" name="email" class="form-control" placeholder="admin@gersc.org.br" required value="<?php echo isset($_POST['email']) ? e($_POST['email']) : ''; ?>">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Senha</label>
          <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
        </div>
        <div class="text-end mb-3"><a href="#" class="small">Esqueci minha senha</a></div>
        <button type="submit" class="btn btn-sigis w-100 py-2">Entrar</button>
        <div class="text-center text-muted small mt-3">Perfil: Administrador · SESI GERSC</div>
      </form>
    </div>
  </div>
</div>
</body>
</html>
