<?php
/** Player auth API: signup / login / logout / me. PHP sessions rule. */
declare(strict_types=1);
require __DIR__ . '/../inc/player_auth.php';

header('Content-Type: application/json');
$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = strtolower(trim($in['action'] ?? ''));

if ($action === 'signup') {
    [$ok, $msg] = player_signup((string)($in['username'] ?? ''), (string)($in['password'] ?? ''));
    if (!$ok) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $msg]);
        exit;
    }
    $u = player_user();
    echo json_encode(['ok' => true, 'message' => $msg, 'user' => ['id' => $u['id'], 'username' => $u['username'], 'role' => $u['role']], 'balance' => player_balance((int)$u['id']), 'csrf' => player_csrf_token()]);
    exit;
}

if ($action === 'login') {
    [$ok, $msg] = player_login((string)($in['username'] ?? ''), (string)($in['password'] ?? ''));
    if (!$ok) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => $msg]);
        exit;
    }
    $u = player_user();
    echo json_encode(['ok' => true, 'message' => $msg, 'user' => ['id' => $u['id'], 'username' => $u['username'], 'role' => $u['role']], 'balance' => player_balance((int)$u['id']), 'csrf' => player_csrf_token()]);
    exit;
}

if ($action === 'logout') {
    player_logout();
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'me') {
    $u = player_user();
    if (!$u) {
        echo json_encode(['ok' => true, 'user' => null]);
        exit;
    }
    echo json_encode(['ok' => true, 'user' => ['id' => $u['id'], 'username' => $u['username'], 'role' => $u['role']], 'balance' => player_balance((int)$u['id'])]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'UNKNOWN ACTION.']);
