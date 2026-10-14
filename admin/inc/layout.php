<?php
/**
 * Shared admin layout. Uses the main retro theme (../../css/style.css) plus
 * admin/assets/admin.css. Call admin_head($title) after <body> open logic and
 * admin_foot() before </body>. Requires inc/auth.php already loaded.
 */
if (!function_exists('admin_head')) {
    function admin_head(string $title, string $active = ''): void
    {
        $u = admin_user();
        ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SHART ADMIN — <?= e($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="assets/admin.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👾</text></svg>">
</head>
<body class="page-admin">
<div class="crt"></div>
<header class="admin-top">
  <a class="admin-brand" href="index.php">SHART<span class="admin-brand-dot">_</span><span class="admin-brand-tag">ADMIN</span></a>
  <nav class="admin-nav">
    <a href="index.php" class="<?= $active==='home'?'active':'' ?>">DASHBOARD</a>
    <a href="users.php" class="<?= $active==='users'?'active':'' ?>">USERS</a>
    <a href="transactions.php" class="<?= $active==='tx'?'active':'' ?>">TRANSACTIONS</a>
    <a href="matchups.php" class="<?= $active==='matchups'?'active':'' ?>">MATCHUPS</a>
    <a href="sharts.php" class="<?= $active==='sharts'?'active':'' ?>">SHARTS</a>
  </nav>
  <div class="admin-top-right">
    <span class="admin-who">👤 <?= e($u['username'] ?? 'admin') ?></span>
    <a class="btn btn-ghost btn-sm" href="logout.php">LOG OUT ⏻</a>
  </div>
</header>
<main class="admin-page">
        <?php
        $f = flash_take();
        if ($f) {
            $cls = $f['type'] === 'ok' ? 'admin-flash-ok' : 'admin-flash-err';
            echo '<div class="admin-flash ' . $cls . '">' . e($f['msg']) . '</div>';
        }
    }

    function admin_foot(): void
    {
        ?>
</main>
<footer class="admin-foot">SHART ADMIN PANEL · VIRTUAL COINS ONLY · NO REAL MONEY</footer>
<script src="assets/admin.js"></script>
</body>
</html>
        <?php
    }
}

