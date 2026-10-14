<?php
declare(strict_types=1);

/*
 * Public feed: root-admin sharts (matchups) visible to ALL users.
 * No login required — only rows with admin_only = 0 are returned.
 * (Admin-only rows stay hidden; manage them in admin/matchups.php.)
 */
require __DIR__ . '/../inc/auth.php';

// NOTE: intentionally NO require_admin() here — this is the public feed.

// Public (non-admin-only) matchups visible to all users.
$stmt = db()->prepare(
    'SELECT m.id, m.code, m.title, m.category, m.note, m.status,
            m.stake_min, m.deadline, m.created_by, m.admin_only,
            m.result_side, m.created_at,
            o0.label AS opt_0_label, o0.odds AS opt_0_odds,
            o1.label AS opt_1_label, o1.odds AS opt_1_odds,
            (SELECT COUNT(*) FROM matchup_bets b WHERE b.matchup_id = m.id AND b.side = 0) AS side0_c,
            (SELECT COALESCE(SUM(b.stake),0) FROM matchup_bets b WHERE b.matchup_id = m.id AND b.side = 0) AS side0_s,
            (SELECT COUNT(*) FROM matchup_bets b WHERE b.matchup_id = m.id AND b.side = 1) AS side1_c,
            (SELECT COALESCE(SUM(b.stake),0) FROM matchup_bets b WHERE b.matchup_id = m.id AND b.side = 1) AS side1_s
     FROM matchups m
     LEFT JOIN matchup_options o0 ON o0.matchup_id = m.id AND o0.side = 0
     LEFT JOIN matchup_options o1 ON o1.matchup_id = m.id AND o1.side = 1
     WHERE m.admin_only = 0
     ORDER BY m.created_at DESC'
);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch created-by usernames for display.
$ids = array_map(fn ($r) => (int) $r['created_by'], $rows);
$byName = [];
if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt2 = db()->prepare("SELECT id, username FROM users WHERE id IN ($placeholders)");
    $stmt2->execute($ids);
    foreach ($stmt2->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $byName[(int) $u['id']] = $u['username'];
    }
}

foreach ($rows as &$r) {
    $r['created_by_name'] = $byName[$r['created_by']] ?? null;
    // Normalize to the JS matchup shape (js/matchup.js) AND keep raw DB fields
    // so both server-rendered PHP and JS rendering work.
    $r['stakeMin'] = (int)$r['stake_min'];
    $r['createdAt'] = $r['created_at'] ? strtotime($r['created_at']) * 1000 : null;
    $r['deadlineMs'] = $r['deadline'] ? strtotime($r['deadline']) * 1000 : null;
    $r['resultSide'] = $r['result_side'] !== null ? (int)$r['result_side'] : null;
    $r['options'] = [
        ['label' => $r['opt_0_label'] ?? 'Side 1', 'odds' => (float)($r['opt_0_odds'] ?? 1.90)],
        ['label' => $r['opt_1_label'] ?? 'Side 2', 'odds' => (float)($r['opt_1_odds'] ?? 2.10)],
    ];
    $r['stats'] = [
        'sides' => [
            ['stakers' => (int)$r['side0_c'], 'stake' => (int)$r['side0_s']],
            ['stakers' => (int)$r['side1_c'], 'stake' => (int)$r['side1_s']],
        ],
    ];
}
unset($r);

header('Content-Type: application/json');
echo json_encode(['matchups' => $rows, 'count' => count($rows)]);
