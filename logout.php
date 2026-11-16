<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
csrf_check();

if (!empty($_SESSION['user_id'])) {
    auditar($pdo, 'logout', 'usuarios', (int)$_SESSION['user_id']);
}

$_SESSION = array();
session_destroy();
redirect('login.php');
