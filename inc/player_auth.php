<?php
/**
 * SHART Player — session guard + helpers (server is source of truth).
 * Mirrors the admin/inc/auth.php pattern but for players.
 * PHP native sessions rule; localStorage is only a display cache.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db/db.php';

/** The logged-in player row (id, username, role) or null. */
function player_user(): ?array
{
    if (empty($_SESSION['player_id'])) {
        return null;
    }
    static $cached = null;
    static $cachedFor = null;
    if ($cached !== null && $cachedFor === $_SESSION['player_id']) {
        return $cached;
    }
    $stmt = db()->prepare('SELECT id, username, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['player_id']]);
    $row = $stmt->fetch();
    $cached    = $row ?: null;
    $cachedFor = $_SESSION['player_id'];
    return $cached;
}

function is_player(): bool
{
    return player_user() !== null;
}

/** JSON 401 helper for the API endpoints. */
function player_require_json(): array
{
    $u = player_user();
    if (!$u) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'LOGIN REQUIRED.']);
        exit;
    }
    return $u;
}
/**
 * Attempt a player login. Returns [ok, message].
 * Any role may sign in here (users + admins).
 */
function player_login(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return [false, 'ENTER USERNAME AND PASSWORD.'];
    }
    $stmt = db()->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        return [false, 'INVALID CREDENTIALS.'];
    }

    session_regenerate_id(true);
    $_SESSION['player_id']       = (int)$u['id'];
    $_SESSION['player_name']     = $u['username'];
    $_SESSION['player_role']     = $u['role'];
    $_SESSION['player_login_at'] = time();
    return [true, 'WELCOME BACK, ' . strtoupper($u['username']) . '.'];
}

/**
 * Register a new player. Returns [ok, message].
 * Grants the +500 WELCOME_BONUS ledger credit on success.
 */
function player_signup(string $username, string $password): array
{
    $username = trim($username);
    if (strlen($username) < 3) {
        return [false, 'USERNAME MUST BE 3+ CHARACTERS.'];
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
        return [false, 'USERNAME: LETTERS, NUMBERS, _ ONLY.'];
    }
    if (strlen($password) < 4) {
        return [false, 'PASSWORD MUST BE 4+ CHARACTERS.'];
    }
    $stmt = db()->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    if ($stmt->fetchColumn()) {
        return [false, 'USERNAME TAKEN — PICK ANOTHER.'];
    }
    $stmt = db()->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (?,?,'user',NOW())");
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    $id = (int)db()->lastInsertId();
    $stmt = db()->prepare("INSERT INTO transactions (user_id,type,label,amount) VALUES (?,'WELCOME_BONUS','Welcome Bonus (+500)',500)");
    $stmt->execute([$id]);

    session_regenerate_id(true);
    $_SESSION['player_id']       = $id;
    $_SESSION['player_name']     = $username;
    $_SESSION['player_role']     = 'user';
    $_SESSION['player_login_at'] = time();
    return [true, 'ACCOUNT CREATED — +500 BONUS CREDITED.'];
}

function player_logout(): void
{
    unset($_SESSION['player_id'], $_SESSION['player_name'], $_SESSION['player_role'], $_SESSION['player_login_at']);
}

/** Current balance = SUM(transactions.amount) for a user. */
function player_balance(int $userId): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
/**
 * Shape a DB shart row into the localStorage-compatible object the
 * frontend already renders (js/app.js / js/shart.js / js/dashboard.js).
 */
function shart_shape(array $s, array $opts, array $preds, array $payouts): array
{
    $optLabels = array_map(fn ($o) => $o['label'], $opts);
    $byId = [];
    foreach ($opts as $o) {
        $byId[(int)$o['id']] = $o['label'];
    }
    $predMap = [];
    foreach ($optLabels as $label) {
        $predMap[$label] = [];
    }
    foreach ($preds as $p) {
        $label = $byId[(int)$p['option_id']] ?? null;
        if ($label !== null) {
            $predMap[$label][] = $p['username'];
        }
    }
    $resultIdx = null;
    if ($s['result_option_id'] !== null) {
        foreach ($opts as $i => $o) {
            if ((int)$o['id'] === (int)$s['result_option_id']) {
                $resultIdx = $i;
                break;
            }
        }
    }
    $payMap = [];
    foreach ($payouts as $py) {
        $payMap[$py['username']] = (int)$py['amount'];
    }
    return [
        'id'           => (int)$s['id'],
        'code'         => $s['code'],
        'name'         => $s['name'],
        'question'     => $s['question'],
        'options'      => $optLabels,
        'entryCoins'   => (int)$s['entry_coins'],
        'maxPlayers'   => (int)$s['max_players'],
        'deadline'     => $s['deadline'] ? strtotime($s['deadline']) * 1000 : null,
        'location'     => $s['location'],
        'verification' => $s['verification'],
        'status'       => $s['status'],
        'host'         => $s['host_name'],
        'host_id'      => (int)$s['host_id'],
        'createdAt'    => $s['created_at'] ? strtotime($s['created_at']) * 1000 : null,
        'predictions'  => $predMap,
        'result'       => $resultIdx,
        'winners'      => array_keys($payMap),
        'payouts'      => $payMap,
        'settledAt'    => $s['settled_at'] ? strtotime($s['settled_at']) * 1000 : null,
        'server'       => true,
    ];
}

/** Generate a unique 6-char code for a table/column. */
function player_gen_code(string $table = 'sharts', string $col = 'code'): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $stmt = db()->prepare("SELECT 1 FROM `$table` WHERE `$col` = ? LIMIT 1");
        $stmt->execute([$code]);
    } while ($stmt->fetchColumn());
    return $code;
}

/** CSRF token (one per session). */
function player_csrf_token(): string
{
    if (empty($_SESSION['player_csrf'])) {
        $_SESSION['player_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['player_csrf'];
}

function player_csrf_ok(): bool
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    return $provided !== '' && hash_equals($_SESSION['player_csrf'] ?? '', $provided);
}
