<?php
/**
 * Player sharts API (server is source of truth).
 * Actions: list | get | create | join | lock | cancel | settle
 * All writes require a PHP-session player login.
 */
declare(strict_types=1);
require __DIR__ . '/../inc/player_auth.php';

header('Content-Type: application/json');

function shart_json_error(string $msg, int $code = 422): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

/** Load one shart shaped for the frontend, or null. */
function shart_load(string $code): ?array
{
    $stmt = db()->prepare(
        'SELECT s.*, h.username AS host_name FROM sharts s
         JOIN users h ON h.id = s.host_id WHERE s.code = ? LIMIT 1'
    );
    $stmt->execute([strtoupper(trim($code))]);
    $s = $stmt->fetch();
    if (!$s) {
        return null;
    }
    $sid = (int)$s['id'];
    $opts = db()->prepare('SELECT id, label FROM shart_options WHERE shart_id = ? ORDER BY position ASC');
    $opts->execute([$sid]);
    $optRows = $opts->fetchAll();
    $preds = db()->prepare(
        'SELECT p.option_id, u.username FROM predictions p
         JOIN users u ON u.id = p.user_id WHERE p.shart_id = ?'
    );
    $preds->execute([$sid]);
    $pays = db()->prepare(
        'SELECT sp.amount, u.username FROM shart_payouts sp
         JOIN users u ON u.id = sp.user_id WHERE sp.shart_id = ?'
    );
    $pays->execute([$sid]);
    return shart_shape($s, $optRows, $preds->fetchAll(), $pays->fetchAll());
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !isset($in['action'])) {
    $in = array_merge($_GET, $_POST, is_array($in) ? $in : []);
}
$action = strtolower(trim($in['action'] ?? ''));

/* ---------- LIST: my dashboard feed (hosted + joined + completed) ---------- */
if ($action === 'list') {
    $u = player_require_json();
    $uid = (int)$u['id'];
    $stmt = db()->prepare(
        'SELECT s.*, h.username AS host_name FROM sharts s
         JOIN users h ON h.id = s.host_id
         WHERE s.host_id = ?
            OR EXISTS (SELECT 1 FROM predictions p WHERE p.shart_id = s.id AND p.user_id = ?)
         ORDER BY s.created_at DESC'
    );
    $stmt->execute([$uid, $uid]);
    $out = [];
    foreach ($stmt->fetchAll() as $s) {
        $sh = shart_load($s['code']);
        if ($sh) {
            $out[] = $sh;
        }
    }
    echo json_encode(['ok' => true, 'sharts' => $out, 'balance' => player_balance($uid)]);
    exit;
}

/* ---------- GET: single room by code (public to logged-in players) ---------- */
if ($action === 'get') {
    player_require_json();
    $code = strtoupper(trim($in['code'] ?? ''));
    if ($code === '') {
        shart_json_error('ENTER A CODE.');
    }
    $sh = shart_load($code);
    if (!$sh) {
        shart_json_error('NO SHART FOUND WITH THAT CODE.', 404);
    }
    echo json_encode(['ok' => true, 'shart' => $sh]);
    exit;
}
/* ---------- CREATE: host a shart ---------- */
if ($action === 'create') {
    if (!player_csrf_ok()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
        exit;
    }
    $u = player_require_json();
    $uid = (int)$u['id'];
    $name = trim($in['name'] ?? '');
    $question = trim($in['question'] ?? '');
    $rawOpts = (array)($in['options'] ?? []);
    $options = [];
    foreach ($rawOpts as $o) {
        if (is_array($o)) {
            $o = (string)($o['label'] ?? '');
        }
        $t = trim((string)$o);
        if ($t !== '' && !in_array($t, $options, true)) {
            $options[] = $t;
        }
    }
    $entry = (int)($in['entryCoins'] ?? 0);
    $maxPlayers = (int)($in['maxPlayers'] ?? 0);
    $deadlineRaw = trim((string)($in['deadline'] ?? ''));
    $location = trim((string)($in['location'] ?? ''));
    $verification = strtolower(trim((string)($in['verification'] ?? 'automatic')));

    if (strlen($name) < 3) {
        shart_json_error('SHART NAME NEEDS 3+ CHARACTERS.');
    }
    if (strlen($question) < 3) {
        shart_json_error('ASK A REAL QUESTION.');
    }
    if (count($options) < 2) {
        shart_json_error('ADD AT LEAST 2 OPTIONS.');
    }
    if (count($options) > 5) {
        shart_json_error('MAX 5 OPTIONS.');
    }
    if ($entry < 25) {
        shart_json_error('ENTRY MUST BE AT LEAST 25 SHART COINS.');
    }
    if ($maxPlayers < 2) {
        shart_json_error('MAX PLAYERS MUST BE AT LEAST 2.');
    }
    $allowedV = ['automatic', 'host', 'community', 'evidence', 'multiple'];
    if (!in_array($verification, $allowedV, true)) {
        $verification = 'automatic';
    }
    $deadline = null;
    if ($deadlineRaw !== '') {
        $ts = is_numeric($deadlineRaw) ? (int)round(((int)$deadlineRaw) / 1000) : strtotime($deadlineRaw);
        if ($ts === false || $ts <= time()) {
            shart_json_error('DEADLINE MUST BE IN THE FUTURE.');
        }
        $deadline = date('Y-m-d H:i:s', $ts);
    }

    try {
        db()->beginTransaction();
        $code = player_gen_code();
        $stmt = db()->prepare(
            "INSERT INTO sharts (code,name,question,entry_coins,max_players,deadline,location,verification,status,host_id,created_at)
             VALUES (?,?,?,?,?,?,?,?,'OPEN',?,NOW())"
        );
        $stmt->execute([$code, substr($name, 0, 60), substr($question, 0, 160), $entry, $maxPlayers, $deadline, $location !== '' ? substr($location, 0, 120) : null, $verification, $uid]);
        $sid = (int)db()->lastInsertId();
        $optStmt = db()->prepare('INSERT INTO shart_options (shart_id,position,label) VALUES (?,?,?)');
        foreach ($options as $i => $label) {
            $optStmt->execute([$sid, $i, substr($label, 0, 60)]);
        }
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        shart_json_error('CREATE FAILED: ' . $ex->getMessage());
    }
    $sh = shart_load($code);
    echo json_encode(['ok' => true, 'shart' => $sh, 'balance' => player_balance($uid)]);
    exit;
}
/* ---------- JOIN: pick a side, stake the entry fee ---------- */
if ($action === 'join') {
    if (!player_csrf_ok()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
        exit;
    }
    $u = player_require_json();
    $uid = (int)$u['id'];
    $code = strtoupper(trim($in['code'] ?? ''));
    $optIdx = (int)($in['option'] ?? -1);
    $sh = $code !== '' ? shart_load($code) : null;
    if (!$sh) {
        shart_json_error('NO SHART FOUND WITH THAT CODE.', 404);
    }
    if (!in_array($sh['status'], ['OPEN', 'FULL'], true)) {
        shart_json_error('THIS SHART IS NO LONGER OPEN.');
    }
    if ($optIdx < 0 || $optIdx >= count($sh['options'])) {
        shart_json_error('PICK A VALID OPTION.');
    }
    $players = 0;
    foreach ($sh['predictions'] as $names) {
        $players += count($names);
    }
    if ($players >= $sh['maxPlayers']) {
        shart_json_error('THIS SHART IS FULL.');
    }
    $alreadyIn = false;
    foreach ($sh['predictions'] as $names) {
        if (in_array($u['username'], $names, true)) {
            $alreadyIn = true;
            break;
        }
    }
    if (!$alreadyIn && player_balance($uid) < $sh['entryCoins']) {
        shart_json_error('NOT ENOUGH COINS - EARN MORE FIRST.', 402);
    }
    $rowStmt = db()->prepare('SELECT id FROM sharts WHERE code = ? LIMIT 1');
    $rowStmt->execute([$code]);
    $sid = (int)$rowStmt->fetchColumn();
    $optRow = db()->prepare('SELECT id FROM shart_options WHERE shart_id = ? ORDER BY position ASC');
    $optRow->execute([$sid]);
    $optIds = array_column($optRow->fetchAll(), 'id');
    if (!isset($optIds[$optIdx])) {
        shart_json_error('PICK A VALID OPTION.');
    }
    try {
        db()->beginTransaction();
        if (!$alreadyIn) {
            $tx = db()->prepare("INSERT INTO transactions (user_id,type,label,amount,shart_id) VALUES (?,'SHART_ENTRY',?,?,?)");
            $tx->execute([$uid, 'Shart Entry (' . $code . ')', -$sh['entryCoins'], $sid]);
        }
        $pj = db()->prepare(
            'INSERT INTO predictions (shart_id,user_id,option_id) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE option_id = VALUES(option_id)'
        );
        $pj->execute([$sid, $uid, (int)$optIds[$optIdx]]);
        $cntStmt = db()->prepare('SELECT COUNT(*) FROM predictions WHERE shart_id = ?');
        $cntStmt->execute([$sid]);
        $cnt = (int)$cntStmt->fetchColumn();
        if ($cnt >= $sh['maxPlayers'] && $sh['status'] === 'OPEN') {
            db()->prepare("UPDATE sharts SET status='FULL' WHERE id=?")->execute([$sid]);
        } elseif ($cnt < $sh['maxPlayers'] && $sh['status'] === 'FULL') {
            db()->prepare("UPDATE sharts SET status='OPEN' WHERE id=?")->execute([$sid]);
        }
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        shart_json_error('JOIN FAILED: ' . $ex->getMessage());
    }
    $sh = shart_load($code);
    echo json_encode(['ok' => true, 'shart' => $sh, 'balance' => player_balance($uid)]);
    exit;
}
/* ---------- LOCK: host freezes predictions ---------- */
if ($action === 'lock') {
    if (!player_csrf_ok()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
        exit;
    }
    $u = player_require_json();
    $code = strtoupper(trim($in['code'] ?? ''));
    $rowStmt = db()->prepare('SELECT id, host_id, status FROM sharts WHERE code = ? LIMIT 1');
    $rowStmt->execute([$code]);
    $row = $rowStmt->fetch();
    if (!$row) {
        shart_json_error('SHART NOT FOUND.', 404);
    }
    if ((int)$row['host_id'] !== (int)$u['id']) {
        shart_json_error('ONLY THE HOST CAN LOCK.', 403);
    }
    if (!in_array($row['status'], ['OPEN', 'FULL'], true)) {
        shart_json_error('ALREADY LOCKED OR FINISHED.');
    }
    db()->prepare("UPDATE sharts SET status='LOCKED' WHERE id=?")->execute([(int)$row['id']]);
    echo json_encode(['ok' => true, 'shart' => shart_load($code), 'balance' => player_balance((int)$u['id'])]);
    exit;
}

/* ---------- CANCEL: host refunds every entry ---------- */
if ($action === 'cancel') {
    if (!player_csrf_ok()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
        exit;
    }
    $u = player_require_json();
    $code = strtoupper(trim($in['code'] ?? ''));
    $rowStmt = db()->prepare('SELECT id, host_id, status, entry_coins FROM sharts WHERE code = ? LIMIT 1');
    $rowStmt->execute([$code]);
    $row = $rowStmt->fetch();
    if (!$row) {
        shart_json_error('SHART NOT FOUND.', 404);
    }
    if ((int)$row['host_id'] !== (int)$u['id']) {
        shart_json_error('ONLY THE HOST CAN CANCEL.', 403);
    }
    if (!in_array($row['status'], ['OPEN', 'FULL', 'LOCKED'], true)) {
        shart_json_error('CANNOT CANCEL A FINISHED SHART.');
    }
    $sid = (int)$row['id'];
    try {
        db()->beginTransaction();
        $ps = db()->prepare('SELECT DISTINCT user_id FROM predictions WHERE shart_id = ?');
        $ps->execute([$sid]);
        $ref = db()->prepare("INSERT INTO transactions (user_id,type,label,amount,shart_id) VALUES (?,'SHART_REFUND',?,?,?)");
        foreach ($ps->fetchAll() as $p) {
            $ref->execute([(int)$p['user_id'], 'Shart Refund (' . $code . ')', (int)$row['entry_coins'], $sid]);
        }
        db()->prepare("UPDATE sharts SET status='CANCELLED', settled_at=NOW() WHERE id=?")->execute([$sid]);
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        shart_json_error('CANCEL FAILED: ' . $ex->getMessage());
    }
    echo json_encode(['ok' => true, 'shart' => shart_load($code), 'balance' => player_balance((int)$u['id'])]);
    exit;
}
/* ---------- SETTLE: host declares winner, pool splits ---------- */
if ($action === 'settle') {
    if (!player_csrf_ok()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
        exit;
    }
    $u = player_require_json();
    $code = strtoupper(trim($in['code'] ?? ''));
    $optIdx = (int)($in['option'] ?? -1);
    $rowStmt = db()->prepare('SELECT id, host_id, status, entry_coins FROM sharts WHERE code = ? LIMIT 1');
    $rowStmt->execute([$code]);
    $row = $rowStmt->fetch();
    if (!$row) {
        shart_json_error('SHART NOT FOUND.', 404);
    }
    if ((int)$row['host_id'] !== (int)$u['id']) {
        shart_json_error('ONLY THE HOST CAN SETTLE.', 403);
    }
    if (!in_array($row['status'], ['OPEN', 'FULL', 'LOCKED'], true)) {
        shart_json_error('ALREADY FINISHED.');
    }
    $sid = (int)$row['id'];
    $optRow = db()->prepare('SELECT id, label FROM shart_options WHERE shart_id = ? ORDER BY position ASC');
    $optRow->execute([$sid]);
    $optRows = $optRow->fetchAll();
    $optIds = array_column($optRows, 'id');
    $winOptIdx = -1;
    $rawPick = $in['option'] ?? $in['winner'] ?? -1;
    if (is_numeric($rawPick)) {
        $idx = (int)$rawPick;
        if (isset($optIds[$idx])) {
            $winOptIdx = $idx;
        }
    }
    if ($winOptIdx === -1 && is_string($rawPick)) {
        $want = mb_strtolower(trim($rawPick));
        foreach ($optRows as $i => $r) {
            if (mb_strtolower($r['label']) === $want) {
                $winOptIdx = $i;
                break;
            }
        }
    }
    if ($winOptIdx === -1) {
        shart_json_error('PICK A VALID WINNER.');
    }
    $winOptId = (int)$optIds[$winOptIdx];
    try {
        db()->beginTransaction();
        $cntStmt = db()->prepare('SELECT COUNT(*) FROM predictions WHERE shart_id = ?');
        $cntStmt->execute([$sid]);
        $players = (int)$cntStmt->fetchColumn();
        $pool = (int)$row['entry_coins'] * $players;
        $winStmt = db()->prepare('SELECT user_id FROM predictions WHERE shart_id = ? AND option_id = ? ORDER BY id ASC');
        $winStmt->execute([$sid, $winOptId]);
        $winners = array_map(fn ($r) => (int)$r['user_id'], $winStmt->fetchAll());
        $n = count($winners);
        if ($n > 0) {
            $per = (int)floor($pool / $n);
            $rem = $pool - ($per * $n);
            $payStmt = db()->prepare('INSERT INTO shart_payouts (shart_id,user_id,amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE amount = VALUES(amount)');
            $txStmt = db()->prepare("INSERT INTO transactions (user_id,type,label,amount,shart_id) VALUES (?,'SHART_WIN',?,?,?)");
            foreach ($winners as $i => $wuid) {
                $amt = $per + ($i < $rem ? 1 : 0);
                $payStmt->execute([$sid, $wuid, $amt]);
                $txStmt->execute([$wuid, 'Shart Win (' . $code . ')', $amt, $sid]);
            }
        } else {
            $ps = db()->prepare('SELECT DISTINCT user_id FROM predictions WHERE shart_id = ?');
            $ps->execute([$sid]);
            $ref = db()->prepare("INSERT INTO transactions (user_id,type,label,amount,shart_id) VALUES (?,'SHART_REFUND',?,?,?)");
            foreach ($ps->fetchAll() as $p) {
                $ref->execute([(int)$p['user_id'], 'Shart Refund (' . $code . ')', (int)$row['entry_coins'], $sid]);
            }
        }
        $sq = chr(39) . 'SETTLED' . chr(39);
        db()->prepare("UPDATE sharts SET status=$sq, result_option_id=?, settled_at=NOW() WHERE id=?")->execute([$winOptId, $sid]);
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        shart_json_error('SETTLE FAILED: ' . $ex->getMessage());
    }
    echo json_encode(['ok' => true, 'shart' => shart_load($code), 'balance' => player_balance((int)$u['id'])]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'UNKNOWN ACTION.']);
