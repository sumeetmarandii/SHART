<?php
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require_admin();
$pdo = db();

$rows = $pdo->query(
    'SELECT s.*, h.username AS host,
            (SELECT COUNT(*) FROM predictions p WHERE p.shart_id=s.id) AS players
     FROM sharts s JOIN users h ON h.id=s.host_id
     ORDER BY s.created_at DESC'
)->fetchAll();

$statusCls = [
    'OPEN'=>'badge-open','FULL'=>'badge-full','LOCKED'=>'badge-locked',
    'SETTLED'=>'badge-win','CANCELLED'=>'badge-danger','DRAFT'=>'badge'
];

admin_head('Sharts', 'sharts');
?>
  <div class="section-head"><h1 class="page-title">🎯 SHARTS</h1></div>
  <p class="page-sub"><?= count($rows) ?> SHART(S) ACROSS THE PLATFORM.</p>
  <section class="card">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>CODE</th><th>NAME</th><th>HOST</th><th>STATUS</th><th>ENTRY</th><th>PLAYERS</th><th>POOL</th><th>CREATED</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="8" class="dim table-empty">NO SHARTS YET.</td></tr>
        <?php else: foreach ($rows as $s):
            $players=(int)$s['players']; $pool=(int)$s['entry_coins']*$players; ?>
          <tr>
            <td><span class="tx-type"><?= e($s['code']) ?></span></td>
            <td><?= e($s['name']) ?></td>
            <td><?= e($s['host']) ?></td>
            <td><span class="badge <?= $statusCls[$s['status']] ?? 'badge' ?>"><?= e($s['status']) ?></span></td>
            <td>🪙 <?= coins($s['entry_coins']) ?></td>
            <td><?= $players ?>/<?= (int)$s['max_players'] ?></td>
            <td class="amount-pos">🪙 <?= coins($pool) ?></td>
            <td class="dim"><?= e(dt($s['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php admin_foot(); ?>

