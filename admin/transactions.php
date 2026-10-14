<?php
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require_admin();
$pdo = db();

$types = ['WELCOME_BONUS','SHART_ENTRY','SHART_WIN','SHART_REFUND','REFERRAL_REWARD','SOCIAL_SHARE_REWARD','DAILY_BONUS','MATCHUP_STAKE','MATCHUP_WIN','MATCHUP_REFUND'];

$fType = trim($_GET['type'] ?? '');
$fUser = trim($_GET['user'] ?? '');

$where = [];
$args  = [];
if ($fType !== '' && in_array($fType, $types, true)) { $where[] = 't.type = ?'; $args[] = $fType; }
if ($fUser !== '') { $where[] = 'u.username LIKE ?'; $args[] = '%' . $fUser . '%'; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT t.*, u.username FROM transactions t JOIN users u ON u.id=t.user_id $whereSql ORDER BY t.created_at DESC, t.id DESC LIMIT 300";
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$sumIn  = 0; $sumOut = 0;
foreach ($rows as $r) { if ($r['amount'] >= 0) $sumIn += (int)$r['amount']; else $sumOut += -(int)$r['amount']; }

admin_head('Transactions', 'tx');
?>
  <div class="section-head">
    <h1 class="page-title">🧾 TRANSACTIONS</h1>
  </div>
  <p class="page-sub">FULL COIN LEDGER (latest 300). CREDITED 🪙 <?= coins($sumIn) ?> · DEBITED 🪙 <?= coins($sumOut) ?>.</p>

  <form class="admin-filters" method="get">
    <label class="field admin-filter">
      <span class="field-label">TYPE</span>
      <select name="type" class="field-input">
        <option value="">ALL</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= e($t) ?>" <?= $fType===$t?'selected':'' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field admin-filter">
      <span class="field-label">USER</span>
      <input name="user" class="field-input" value="<?= e($fUser) ?>" placeholder="username...">
    </label>
    <button class="btn btn-secondary btn-sm">FILTER</button>
    <a class="btn btn-ghost btn-sm" href="transactions.php">RESET</a>
  </form>

  <section class="card">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>USER</th><th>TYPE</th><th>LABEL</th><th>AMOUNT</th><th>WHEN</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="dim table-empty">NO TRANSACTIONS MATCH.</td></tr>
        <?php else: foreach ($rows as $t): $pos=$t['amount']>=0; ?>
          <tr>
            <td class="dim"><?= (int)$t['id'] ?></td>
            <td><?= e($t['username']) ?></td>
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
<?php admin_foot(); ?>

