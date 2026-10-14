<?php
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require_admin();
$pdo = db();
admin_head('Users', 'users');

$detailId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($detailId > 0):
    /* ---------- single user detail ---------- */
    $stmt = $pdo->prepare('SELECT id, username, role, last_daily, last_invite, created_at FROM users WHERE id = ?');
    $stmt->execute([$detailId]);
    $u = $stmt->fetch();
    if (!$u) {
        echo '<p class="page-sub">USER NOT FOUND. <a href="users.php">← BACK</a></p>';
        admin_foot();
        exit;
    }
    $bal = $pdo->prepare('SELECT balance FROM v_user_balances WHERE user_id = ?');
    $bal->execute([$detailId]);
    $balance = (int)($bal->fetchColumn() ?: 0);

    $tx = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
    $tx->execute([$detailId]);
    $txs = $tx->fetchAll();

    $bets = $pdo->prepare(
        'SELECT b.*, m.code, m.title FROM matchup_bets b JOIN matchups m ON m.id=b.matchup_id
         WHERE b.user_id = ? ORDER BY b.created_at DESC'
    );
    $bets->execute([$detailId]);
    $userBets = $bets->fetchAll();

    $preds = $pdo->prepare(
        'SELECT p.*, s.code, s.name, o.label AS opt FROM predictions p
         JOIN sharts s ON s.id=p.shart_id JOIN shart_options o ON o.id=p.option_id
         WHERE p.user_id = ? ORDER BY p.created_at DESC'
    );
    $preds->execute([$detailId]);
    $userPreds = $preds->fetchAll();
?>
  <div class="section-head">
    <h1 class="page-title">👤 <?= e($u['username']) ?></h1>
    <a class="btn btn-ghost btn-sm" href="users.php">← ALL USERS</a>
  </div>
  <p class="page-sub">
    ROLE: <b class="<?= $u['role']==='admin'?'amount-neg':'highlight' ?>"><?= e(strtoupper($u['role'])) ?></b>
    · JOINED <?= e(dt($u['created_at'])) ?>
    · BALANCE: <b class="amount-pos">🪙 <?= coins($balance) ?></b>
  </p>

  <div class="admin-grid-2">
    <section class="card">
      <div class="section-head"><h2 class="section-title">TRANSACTIONS</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>TYPE</th><th>LABEL</th><th>AMOUNT</th><th>WHEN</th></tr></thead>
          <tbody>
          <?php if (!$txs): ?>
            <tr><td colspan="4" class="dim table-empty">NO TRANSACTIONS.</td></tr>
          <?php else: foreach ($txs as $t): $pos=$t['amount']>=0; ?>
            <tr>
              <td><span class="tx-type"><?= e($t['type']) ?></span></td>
              <td><?= e($t['label']) ?></td>
              <td class="<?= $pos?'amount-pos':'amount-neg' ?>"><?= $pos?'+':'−' ?><?= coins(abs((int)$t['amount'])) ?> 🪙</td>
              <td class="dim"><?= e(dt($t['created_at'])) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="section-head"><h2 class="section-title">MATCHUP BETS</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>MATCHUP</th><th>SIDE</th><th>STAKE</th><th>PAYOUT</th></tr></thead>
          <tbody>
          <?php if (!$userBets): ?>
            <tr><td colspan="4" class="dim table-empty">NO MATCHUP BETS.</td></tr>
          <?php else: foreach ($userBets as $b): ?>
            <tr>
              <td><?= e($b['title']) ?> <span class="dim">(<?= e($b['code']) ?>)</span></td>
              <td>Side <?= (int)$b['side'] ?></td>
              <td>🪙 <?= coins($b['stake']) ?></td>
              <td class="<?= $b['payout']!==null?'amount-pos':'dim' ?>"><?= $b['payout']!==null?'🪙 '.coins($b['payout']):'—' ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <div class="section-head" style="margin-top:18px"><h2 class="section-title">SHART PICKS</h2></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>SHART</th><th>PICK</th></tr></thead>
          <tbody>
          <?php if (!$userPreds): ?>
            <tr><td colspan="2" class="dim table-empty">NO SHART PICKS.</td></tr>
          <?php else: foreach ($userPreds as $p): ?>
            <tr><td><?= e($p['name']) ?> <span class="dim">(<?= e($p['code']) ?>)</span></td><td><?= e($p['opt']) ?></td></tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
<?php
else:

    /* ---------- users list ---------- */
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.username, u.role, u.created_at, COALESCE(v.balance,0) AS balance
             FROM users u LEFT JOIN v_user_balances v ON v.user_id=u.id
             WHERE u.username LIKE ? ORDER BY u.created_at DESC'
        );
        $stmt->execute(['%' . $q . '%']);
    } else {
        $stmt = $pdo->query(
            'SELECT u.id, u.username, u.role, u.created_at, COALESCE(v.balance,0) AS balance
             FROM users u LEFT JOIN v_user_balances v ON v.user_id=u.id ORDER BY u.created_at DESC'
        );
    }
    $users = $stmt->fetchAll();
?>
  <div class="section-head">
    <h1 class="page-title">👥 USERS</h1>
    <form class="admin-search" method="get">
      <input class="field-input" name="q" value="<?= e($q) ?>" placeholder="SEARCH USERNAME...">
      <button class="btn btn-secondary btn-sm">SEARCH</button>
    </form>
  </div>
  <p class="page-sub"><?= count($users) ?> USER(S). CLICK A ROW TO VIEW DETAILS.</p>
  <section class="card">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>USERNAME</th><th>ROLE</th><th>BALANCE</th><th>JOINED</th><th></th></tr></thead>
        <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="6" class="dim table-empty">NO USERS FOUND.</td></tr>
        <?php else: foreach ($users as $u): ?>
          <tr>
            <td class="dim"><?= (int)$u['id'] ?></td>
            <td><?= e($u['username']) ?></td>
            <td><span class="tx-type <?= $u['role']==='admin'?'amount-neg':'' ?>"><?= e(strtoupper($u['role'])) ?></span></td>
            <td class="amount-pos">🪙 <?= coins($u['balance']) ?></td>
            <td class="dim"><?= e(dt($u['created_at'])) ?></td>
            <td><a class="btn btn-ghost btn-sm" href="users.php?id=<?= (int)$u['id'] ?>">VIEW ➜</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php
endif;
admin_foot();

