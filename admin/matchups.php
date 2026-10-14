<?php
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require_admin();
$pdo = db();
$adminId = (int)admin_user()['id'];

/* ================= ACTION HANDLERS ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('err', 'SESSION EXPIRED — PLEASE TRY AGAIN. (CSRF CHECK FAILED)');
        header('Location: matchups.php');
        exit;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $cat   = trim($_POST['category'] ?? 'Sports');
        $note  = trim($_POST['note'] ?? '');
        $min   = max(1, (int)($_POST['stake_min'] ?? 25));
        $dlRaw = trim($_POST['deadline'] ?? '');
        $o0 = trim($_POST['opt0'] ?? ''); $odds0 = (float)($_POST['odds0'] ?? 0);
        $o1 = trim($_POST['opt1'] ?? ''); $odds1 = (float)($_POST['odds1'] ?? 0);

        $errs = [];
        if (strlen($title) < 3) $errs[] = 'TITLE NEEDS 3+ CHARS.';
        if ($o0 === '' || $o1 === '') $errs[] = 'BOTH SIDE LABELS REQUIRED.';
        if ($odds0 < 1.01 || $odds1 < 1.01) $errs[] = 'ODDS MUST BE >= 1.01.';
        if ($dlRaw !== '') {
            $dlTs = strtotime($dlRaw);
            if ($dlTs === false || $dlTs <= time()) $errs[] = 'DEADLINE MUST BE IN THE FUTURE.';
        }

        if ($errs) {
            flash_set('err', implode(' ', $errs));
        } else {
            try {
            $code = gen_code('matchups', 'code');
            $dl = $dlRaw !== '' ? date('Y-m-d H:i:s', strtotime($dlRaw)) : null;
            $adminOnly = isset($_POST['admin_only']) ? 1 : 0;
            $ins = $pdo->prepare(
                "INSERT INTO matchups (code,title,category,note,status,stake_min,deadline,created_by,admin_only,created_at)
                     VALUES (?,?,?,?,'OPEN',?,?,?,?,NOW())"
            );
            $ins->execute([$code, $title, $cat, $note ?: null, $min, $dl, $adminId, $adminOnly]);
            $mid = (int)$pdo->lastInsertId();
            $opt = $pdo->prepare('INSERT INTO matchup_options (matchup_id,side,label,odds) VALUES (?,?,?,?)');
            $opt->execute([$mid, 0, $o0, $odds0]);
            $opt->execute([$mid, 1, $o1, $odds1]);
            flash_set('ok', 'MATCHUP CREATED! CODE: ' . $code . ($adminOnly ? ' (ADMIN-ONLY - HIDDEN FROM USERS)' : ' (VISIBLE TO ALL USERS)'));
            } catch (Throwable $ex) {
                flash_set('err', 'CREATE FAILED: ' . $ex->getMessage());
            }
        }
        header('Location: matchups.php');
        exit;
    }

    $mid = (int)($_POST['id'] ?? 0);
    $m = $pdo->prepare('SELECT * FROM matchups WHERE id=?');
    $m->execute([$mid]);
    $matchup = $m->fetch();
    if (!$matchup) {
        flash_set('err', 'MATCHUP NOT FOUND.');
        header('Location: matchups.php');
        exit;
    }

    if ($action === 'lock') {
        if ($matchup['status'] === 'OPEN') {
            $pdo->prepare("UPDATE matchups SET status='LOCKED' WHERE id=?")->execute([$mid]);
            flash_set('ok', 'MATCHUP LOCKED — BETTING FROZEN.');
        }
    } elseif ($action === 'cancel') {
        if (in_array($matchup['status'], ['OPEN','LOCKED'], true)) {
            $bets = $pdo->prepare('SELECT user_id, stake FROM matchup_bets WHERE matchup_id=?');
            $bets->execute([$mid]);
            $ref = $pdo->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'MATCHUP_REFUND',?,?)");
            foreach ($bets->fetchAll() as $b) {
                $ref->execute([(int)$b['user_id'], 'Matchup Refund (' . $matchup['code'] . ')', (int)$b['stake']]);
            }
            $pdo->prepare("UPDATE matchups SET status='CANCELLED', settled_at=NOW() WHERE id=?")->execute([$mid]);
            flash_set('ok', 'MATCHUP CANCELLED — ALL STAKES REFUNDED.');
        }
    } elseif ($action === 'settle') {
        $side = (int)($_POST['side'] ?? -1);
        if (in_array($matchup['status'], ['OPEN','LOCKED'], true) && ($side === 0 || $side === 1)) {
            $opt = $pdo->prepare('SELECT odds FROM matchup_options WHERE matchup_id=? AND side=?');
            $opt->execute([$mid, $side]);
            $odds = (float)$opt->fetchColumn();
            $bets = $pdo->prepare('SELECT id, user_id, side, stake FROM matchup_bets WHERE matchup_id=?');
            $bets->execute([$mid]);
            $allBets = $bets->fetchAll();
            $upBet = $pdo->prepare('UPDATE matchup_bets SET payout=? WHERE id=?');
            $winTx = $pdo->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'MATCHUP_WIN',?,?)");
            foreach ($allBets as $b) {
                if ((int)$b['side'] === $side) {
                    $payout = (int)floor((int)$b['stake'] * $odds);
                    $upBet->execute([$payout, (int)$b['id']]);
                    $winTx->execute([(int)$b['user_id'], 'Matchup Win (' . $matchup['code'] . ')', $payout]);
                } else {
                    $upBet->execute([null, (int)$b['id']]);
                }
            }
            $pdo->prepare("UPDATE matchups SET status='SETTLED', result_side=?, settled_at=NOW() WHERE id=?")->execute([$side, $mid]);
            flash_set('ok', 'MATCHUP SETTLED — PAYOUTS SENT.');
        } else {
            flash_set('err', 'CANNOT SETTLE — CHECK STATUS / SIDE.');
        }
    }
    header('Location: matchups.php');
    exit;
}


/* ================= LIST ================= */
$rows = $pdo->query(
    'SELECT m.*,
            (SELECT COUNT(*) FROM matchup_bets b WHERE b.matchup_id=m.id) AS bettors,
            (SELECT COALESCE(SUM(stake),0) FROM matchup_bets b WHERE b.matchup_id=m.id) AS total_stake,
            cob.username AS created_by_name
     FROM matchups m
     LEFT JOIN users cob ON cob.id = m.created_by
     ORDER BY m.created_at DESC'
)->fetchAll();

$options = [];
$getOpts  = $pdo->prepare('SELECT side,label,odds FROM matchup_options WHERE matchup_id=? ORDER BY side');
$getSide  = $pdo->prepare('SELECT COUNT(*) c, COALESCE(SUM(stake),0) s FROM matchup_bets WHERE matchup_id=? AND side=?');
foreach ($rows as $m) {
    $getOpts->execute([(int)$m['id']]); $opts = $getOpts->fetchAll();
    $getSide->execute([(int)$m['id'], 0]); $side0 = $getSide->fetch();
    $getSide->execute([(int)$m['id'], 1]); $side1 = $getSide->fetch();
    $options[(int)$m['id']] = ['opts'=>$opts, 'side0'=>$side0, 'side1'=>$side1];
}

$statusCls = ['OPEN'=>'badge-open','LOCKED'=>'badge-locked','SETTLED'=>'badge-win','CANCELLED'=>'badge-danger'];

admin_head('Matchups', 'matchups');
?>


  <div class="section-head"><h1 class="page-title">🏆 MATCHUPS</h1></div>
  <p class="page-sub">CREATE TOURNAMENT BETS WITH FIXED ODDS. USERS STAKE ON EITHER SIDE.</p>

  <!-- CREATE FORM -->
  <section class="card">
    <div class="section-head"><h2 class="section-title">➕ NEW MATCHUP</h2></div>
    <form method="post" class="admin-mx-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="admin-grid-2">
        <label class="field"><span class="field-label">TITLE</span>
          <input name="title" class="field-input" maxlength="80" placeholder="India vs Australia" required></label>
        <label class="field"><span class="field-label">CATEGORY</span>
          <input name="category" class="field-input" maxlength="40" value="🏏 Cricket" placeholder="🏏 Cricket"></label>
        <label class="field admin-mx-side admin-only-check">
          <input type="checkbox" name="admin_only" value="1">
          <span class="field-label">🚫 Admin-only shart</span>
          <span class="field-hint">Leave unchecked for a shart visible to all users.</span>
        </label>
      </div>
      <label class="field"><span class="field-label">NOTE (OPTIONAL)</span>
        <input name="note" class="field-input" maxlength="160" placeholder="T20 · Wankhede Stadium"></label>
      <div class="admin-grid-2">
        <label class="field"><span class="field-label">SIDE 1</span>
          <input name="opt0" class="field-input" maxlength="60" placeholder="India 🇮🇳" required></label>
        <label class="field"><span class="field-label">SIDE 1 ODDS</span>
          <input name="odds0" type="number" step="0.01" min="1.01" value="1.85" class="field-input" required></label>
        <label class="field"><span class="field-label">SIDE 2</span>
          <input name="opt1" class="field-input" maxlength="60" placeholder="Australia 🇦🇺" required></label>
        <label class="field"><span class="field-label">SIDE 2 ODDS</span>
          <input name="odds1" type="number" step="0.01" min="1.01" value="2.05" class="field-input" required></label>
        <label class="field"><span class="field-label">MIN STAKE</span>
          <input name="stake_min" type="number" min="1" step="1" value="25" class="field-input" required></label>
        <label class="field"><span class="field-label">DEADLINE (OPTIONAL)</span>
          <input name="deadline" type="datetime-local" class="field-input"></label>
      </div>
      <button class="btn btn-primary btn-lg">CREATE MATCHUP ➜</button>
    </form>
  </section>

  <!-- LIST -->
  <section class="admin-mx-list">
    <?php if (!$rows): ?>
      <div class="card empty-state"><p>NO MATCHUPS YET — CREATE ONE ABOVE.</p></div>
    <?php else: foreach ($rows as $m):
        $info = $options[(int)$m['id']];
        $canAct = in_array($m['status'], ['OPEN','LOCKED'], true);
    ?>
      <div class="card admin-mx-card">
        <div class="admin-mx-head">
          <div>
            <span class="badge <?= $statusCls[$m['status']] ?? 'badge' ?>"><?= e($m['status']) ?></span>
            <span class="admin-mx-cat"><?= e($m['category']) ?></span>
            <span class="admin-mx-code"><?= e($m['code']) ?></span>
          </div>
          <span class="dim"><?= e(dt($m['created_at'])) ?></span>
        </div>
        <div class="admin-mx-meta">
          <?php if ($m['admin_only']): ?>
            <span class="badge badge-locked">🚫 ADMIN ONLY</span>
          <?php else: ?>
            <span class="badge badge-open">👁 ALL USERS</span>
          <?php endif; ?>
          <?php if (!empty($m['created_by_name'])): ?>
            <span class="dim">· created by <?= e($m['created_by_name']) ?></span>
          <?php endif; ?>
        </div>
        <h3 class="admin-mx-title"><?= e($m['title']) ?></h3>
        <?php if ($m['note']): ?><p class="dim"><?= e($m['note']) ?></p><?php endif; ?>
        <div class="admin-mx-sides">
          <?php foreach ($info['opts'] as $o):
              $st = (int)$o['side']===0 ? $info['side0'] : $info['side1'];
              $isWin = $m['result_side'] !== null && (int)$m['result_side'] === (int)$o['side']; ?>
            <div class="admin-mx-side<?= $isWin?' winner':'' ?>">
              <span class="admin-mx-side-label"><?= e($o['label']) ?><?= $isWin?' 🏆':'' ?></span>
              <span class="admin-mx-odds">×<?= number_format((float)$o['odds'], 2) ?></span>
              <span class="dim">👥 <?= (int)$st['c'] ?> · 🪙 <?= coins($st['s']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="dim">MIN STAKE 🪙 <?= coins($m['stake_min']) ?> · TOTAL STAKED 🪙 <?= coins($m['total_stake']) ?> · BETTORS <?= (int)$m['bettors'] ?><?= $m['deadline']?' · ⏰ '.e(dt($m['deadline'])):'' ?></p>

        <?php if ($canAct): ?>
        <div class="admin-mx-actions">
          <?php if ($m['status'] === 'OPEN'): ?>
          <form method="post" onsubmit="return confirm('LOCK THIS MATCHUP? BETTING WILL BE FROZEN.')">
            <?= csrf_field() ?><input type="hidden" name="action" value="lock"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-ghost btn-sm">🔒 LOCK</button>
          </form>
          <?php endif; ?>
          <form method="post" class="admin-mx-settle" onsubmit="return confirm('SETTLE WITH THIS WINNER? PAYOUTS WILL BE SENT.')">
            <?= csrf_field() ?><input type="hidden" name="action" value="settle"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <select name="side" class="field-input admin-mx-sel">
              <option value="0">WIN: <?= e($info['opts'][0]['label'] ?? 'Side 1') ?></option>
              <option value="1">WIN: <?= e($info['opts'][1]['label'] ?? 'Side 2') ?></option>
            </select>
            <button class="btn btn-primary btn-sm">🏆 SETTLE</button>
          </form>
          <form method="post" onsubmit="return confirm('CANCEL AND REFUND ALL STAKES?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-danger btn-sm">🗑 CANCEL</button>
          </form>
        </div>
        <?php else: ?>
          <p class="dim"><?= $m['status']==='SETTLED' ? 'RESULT DECLARED' . ($m['result_side']!==null?' · SIDE '.(int)$m['result_side']:'') : ($m['status']==='CANCELLED'?'CANCELLED · REFUNDED':'—') ?></p>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </section>
<?php admin_foot(); ?>

