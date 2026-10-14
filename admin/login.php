<?php
require __DIR__ . '/inc/auth.php';

// Already signed in? Go to the dashboard.
if (is_admin()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'SESSION EXPIRED — TRY AGAIN.';
    } else {
        [$ok, $msg] = admin_login($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($ok) {
            header('Location: index.php');
            exit;
        }
        $error = $msg;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SHART ADMIN — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="assets/admin.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👾</text></svg>">
</head>
<body class="page-admin admin-login-body">
<div class="crt"></div>
<main class="admin-login-wrap">
  <div class="card admin-login-card">
    <a href="../index.php" class="admin-login-back">← BACK TO SHART</a>
    <h1 class="admin-login-title">👾 ADMIN ACCESS</h1>
    <p class="admin-login-sub">RESTRICTED AREA · ROOT ADMINS ONLY</p>
    <?php if ($error): ?>
      <p class="admin-login-error"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" class="admin-login-form" autocomplete="off">
      <?= csrf_field() ?>
      <label class="field">
        <span class="field-label">USERNAME</span>
        <input name="username" class="field-input" placeholder="admin" required autofocus>
      </label>
      <label class="field">
        <span class="field-label">PASSWORD</span>
        <input name="password" type="password" class="field-input" placeholder="••••••••" required>
      </label>
      <button type="submit" class="btn btn-primary btn-block btn-lg">ENTER CONSOLE ➜</button>
    </form>
    <p class="admin-login-hint dim">DEMO ADMIN: <b>admin</b> / <b>admin123</b></p>
  </div>
</main>
</body>
</html>

