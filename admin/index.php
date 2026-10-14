<?php
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require_admin();
$pdo = db();

/* ---- headline stats ---- */
$statUsers  = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$statAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$statTx     = (int)$pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
$coinsIn    = (int)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE amount>0')->fetchColumn();
$coinsOut   = (int)$pdo->query('SELECT COALESCE(SUM(-amount),0) FROM transactions WHERE amount<0')->fetchColumn();
$statSharts = (int)$pdo->query('SELECT COUNT(*) FROM sharts')->fetchColumn();
$openSharts = (int)$pdo->query("SELECT COUNT(*) FROM sharts WHERE status='OPEN'")->fetchColumn();
$statMatch  = (int)$pdo->query('SELECT COUNT(*) FROM matchups')->fetchColumn();
$openMatch  = (int)$pdo->query("SELECT COUNT(*) FROM matchups WHERE status='OPEN'")->fetchColumn();
$stakedMatch= (int)$pdo->query('SELECT COALESCE(SUM(stake),0) FROM matchup_bets')->fetchColumn();

/* ---- recent transactions (last 12) ---- */
$recentTx = $pdo->query(
    'SELECT t.*, u.username FROM transactions t JOIN users u ON u.id=t.user_id
     ORDER BY t.created_at DESC, t.id DESC LIMIT 12'
)->fetchAll();

/* ---- top balances ---- */
$topBal = $pdo->query('SELECT username, balance FROM v_user_balances ORDER BY balance DESC LIMIT 8')->fetchAll();

admin_head('Dashboard', 'home');
?>
<h1 class="page-title">👾 ADMIN DASHBOARD</h1>
<p class="page-sub">SYSTEM OVERVIEW · ALL FIGURES ARE VIRTUAL SHART COINS.</p>

<section class="admin-stats">
  <div class="card admin-stat"><span class="admin-stat-num"><?= coins($statUsers) ?></span><span class="admin-stat-label">USERS</span><span class="admin-stat-sub"><?= coins($statAdmins) ?> admin</span></div>
  <div class="card admin-stat"><span class="admin-stat-num"><?= coins($statTx) ?></span><span class="admin-stat-label">TRANSACTIONS</span><span class="admin-stat-sub">ledger entries</span></div>
  <div class="card admin-stat"><span class="admin-stat-num">🪙 <?= coins($coinsIn) ?></span><span class="admin-stat-label">COINS CREDITED</span><span class="admin-stat-sub">all-time in</span></div>
  <div class="card admin-stat"><span class="admin-stat-num">🪙 <?= coins($coinsOut) ?></span><span class="admin-stat-label">COINS DEBITED</span><span class="admin-stat-sub">all-time out</span></div>
  <div class="card admin-stat"><span class="admin-stat-num"><?= coins($statSharts) ?></span><span class="admin-stat-label">SHARTS</span><span class="admin-stat-sub"><?= coins($openSharts) ?> open</span></div>
  <div class="card admin-stat"><span class="admin-stat-num"><?= coins($statMatch) ?></span><span class="admin-stat-label">MATCHUPS</span><span class="admin-stat-sub"><?= coins($openMatch) ?> open · 🪙 <?= coins($stakedMatch) ?> staked</span></div>
</section>

<div class="admin-grid-2">
  <section class="card">
    <div class="section-head"><h2 class="section-title">RECENT TRANSACTIONS</h2><a class="btn btn-ghost btn-sm" href="transactions.php">VIEW ALL</a></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>USER</th><th>TYPE</th><th>AMOUNT</th><th>WHEN</th></tr></thead>
        <tbody>
        <?php if (!$recentTx): ?>
          <tr><td colspan="4" class="dim table-empty">NO TRANSACTIONS YET.</td></tr>
        <?php else: foreach ($recentTx as $t): $pos=$t['amount']>=0; ?>
          <tr>
            <td><?= e($t['username']) ?></td>
            <td><span class="tx-type"><?= e($t['type']) ?></span></td>
            <td class="<?= $pos?'amount-pos':'amount-neg' ?>"><?= $pos?'+':'−' ?><?= coins(abs((int)$t['amount'])) ?> 🪙</td>
            <td class="dim"><?= e(dt($t['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="section-head"><h2 class="section-title">TOP BALANCES</h2><a class="btn btn-ghost btn-sm" href="users.php">ALL USERS</a></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>USER</th><th>BALANCE</th></tr></thead>
        <tbody>
        <?php if (!$topBal): ?>
          <tr><td colspan="2" class="dim table-empty">NO USERS.</td></tr>
        <?php else: foreach ($topBal as $b): ?>
          <tr><td><?= e($b['username']) ?></td><td class="amount-pos">🪙 <?= coins($b['balance']) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php admin_foot(); ?>

