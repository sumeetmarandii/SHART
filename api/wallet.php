<?php
/** Player wallet API: balance + earn bonuses. Server is source of truth. */
declare(strict_types=1);
require __DIR__ . '/../inc/player_auth.php';

header('Content-Type: application/json');
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in) || !isset($in['action'])) {
    $in = array_merge($_GET, $_POST, is_array($in) ? $in : []);
}
$action = strtolower(trim($in['action'] ?? ''));
$u = player_require_json();
$uid = (int)$u['id'];

// CSRF protection for state-changing actions (balance is read-only).
if ($action !== 'balance' && !player_csrf_ok()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'CSRF TOKEN INVALID.']);
    exit;
}

if ($action === 'balance') {
    $stmt = db()->prepare('SELECT id, type, label, amount, created_at FROM transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
    $stmt->execute([$uid]);
    echo json_encode(['ok' => true, 'balance' => player_balance($uid), 'transactions' => $stmt->fetchAll()]);
    exit;
}

if ($action === 'daily') {
    $today = date('Y-m-d');
    $chk = db()->prepare('SELECT last_daily FROM users WHERE id = ?');
    $chk->execute([$uid]);
    if ($chk->fetchColumn() === $today) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'ALREADY CLAIMED TODAY - COME BACK TOMORROW.']);
        exit;
    }
    db()->prepare('UPDATE users SET last_daily = ? WHERE id = ?')->execute([$today, $uid]);
    db()->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'DAILY_BONUS','Daily Bonus (+25)',25)")->execute([$uid]);
    echo json_encode(['ok' => true, 'balance' => player_balance($uid)]);
    exit;
}

if ($action === 'invite') {
    $today = date('Y-m-d');
    $chk = db()->prepare('SELECT last_invite FROM users WHERE id = ?');
    $chk->execute([$uid]);
    if ($chk->fetchColumn() === $today) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'INVITE REWARD ALREADY CLAIMED TODAY.']);
        exit;
    }
    db()->prepare('UPDATE users SET last_invite = ? WHERE id = ?')->execute([$today, $uid]);
    db()->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'REFERRAL_REWARD','Referral Reward (+250)',250)")->execute([$uid]);
    echo json_encode(['ok' => true, 'balance' => player_balance($uid)]);
    exit;
}

if ($action === 'share') {
    db()->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'SOCIAL_SHARE_REWARD','Social Share Reward (+50)',50)")->execute([$uid]);
    echo json_encode(['ok' => true, 'balance' => player_balance($uid)]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'UNKNOWN ACTION.']);
