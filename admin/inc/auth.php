<?php
/**
 * SHART Admin — session guard + helpers.
 * Separate from the user login system: uses its own PHP session and only
 * allows accounts with users.role = 'admin'. Include at the top of every
 * admin page (after requiring db/db.php).
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../db/db.php';

/** The logged-in admin row (id, username, role) or null. */
function admin_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $cached = null;
    static $cachedFor = null;
    if ($cached !== null && $cachedFor === $_SESSION['admin_id']) {
        return $cached;
    }
    $stmt = db()->prepare('SELECT id, username, role, created_at FROM users WHERE id = ? AND role = "admin" LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    $cached    = $row ?: null;
    $cachedFor = $_SESSION['admin_id'];
    return $cached;
}

function is_admin(): bool
{
    return admin_user() !== null;
}

/** Redirect to the admin login if not authenticated. */
function require_admin(): void
{
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Attempt an admin login. Returns [ok, message].
 * Only accounts with role = 'admin' may sign in here.
 */
function admin_login(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return [false, 'ENTER USERNAME AND PASSWORD.'];
    }
    $stmt = db()->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();

    if (!$u || $u['role'] !== 'admin' || !password_verify($password, $u['password_hash'])) {
        return [false, 'INVALID CREDENTIALS OR NOT AN ADMIN.'];
    }

    session_regenerate_id(true);
    $_SESSION['admin_id']     = (int)$u['id'];
    $_SESSION['admin_name']   = $u['username'];
    $_SESSION['admin_loginat']= time();
    return [true, 'WELCOME, ' . strtoupper($u['username']) . '.'];
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'] ?? false, $p['httponly'] ?? true);
    }
    session_destroy();
}

/** CSRF token (one per session). */
function csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['admin_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_ok(): bool
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['admin_csrf'] ?? '', $_POST['csrf']);
}

/** Flash message helpers (survive one redirect). */
function flash_set(string $type, string $msg): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_take(): ?array
{
    if (!empty($_SESSION['admin_flash'])) {
        $f = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        return $f;
    }
    return null;
}

/** Small helpers. */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function coins($n): string
{
    return number_format((int)$n);
}

function dt(?string $mysqlDate): string
{
    if (!$mysqlDate || $mysqlDate === '0000-00-00 00:00:00') {
        return '—';
    }
    $ts = strtotime($mysqlDate);
    return $ts ? date('d/m/Y H:i', $ts) : '—';
}

/** Generate a unique 6-char code for a table/column (default: matchups.code). */
function gen_code(string $table, string $col): string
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

