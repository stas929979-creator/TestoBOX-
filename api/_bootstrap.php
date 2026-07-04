<?php
/**
 * Shared bootstrap for every JSON API endpoint:
 * starts the session, wires the DB, and exposes small helpers.
 */
declare(strict_types=1);

require __DIR__ . '/../db.php';

session_start();
header('Content-Type: application/json; charset=utf-8');

/** Send a JSON payload and stop. */
function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Send an error envelope and stop. */
function json_err(string $message, int $status = 400): void
{
    json_out(['ok' => false, 'error' => $message], $status);
}

/** Read a JSON request body into an associative array. */
function json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return $_POST;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Return the current user id or send a 401. */
function require_user(): int
{
    if (empty($_SESSION['user_id'])) {
        json_err('Not authenticated', 401);
    }
    return (int) $_SESSION['user_id'];
}

/** XP threshold required to reach the next level. */
function xp_for_next_level(int $level): int
{
    return $level * 100;
}

/** Grant XP and roll the player up through any levels earned. */
function grant_xp(int $userId, int $amount): void
{
    $u = db()->prepare('SELECT level, xp FROM users WHERE id = ?');
    $u->execute([$userId]);
    $row = $u->fetch();
    if (!$row) {
        return;
    }
    $level = (int) $row['level'];
    $xp = (int) $row['xp'] + $amount;
    while ($xp >= xp_for_next_level($level)) {
        $xp -= xp_for_next_level($level);
        $level++;
    }
    $upd = db()->prepare('UPDATE users SET level = ?, xp = ? WHERE id = ?');
    $upd->execute([$level, $xp, $userId]);
}

/** Build the full game state for a user (profile, plots, market, inventory). */
function build_state(int $userId): array
{
    $now = time();

    $u = db()->prepare('SELECT id, username, coins, level, xp FROM users WHERE id = ?');
    $u->execute([$userId]);
    $user = $u->fetch();

    $crops = db()->query('SELECT * FROM crops ORDER BY min_level, seed_cost')->fetchAll();
    $cropById = [];
    foreach ($crops as $c) {
        $cropById[(int) $c['id']] = $c;
    }

    $p = db()->prepare('SELECT slot_index, crop_id, planted_at FROM plots WHERE user_id = ? ORDER BY slot_index');
    $p->execute([$userId]);
    $plots = [];
    foreach ($p->fetchAll() as $plot) {
        $slot = (int) $plot['slot_index'];
        if ($plot['crop_id'] === null) {
            $plots[] = ['slot' => $slot, 'state' => 'empty'];
            continue;
        }
        $crop = $cropById[(int) $plot['crop_id']] ?? null;
        $plantedTs = strtotime($plot['planted_at']);
        $readyTs = $plantedTs + ($crop ? (int) $crop['grow_seconds'] : 0);
        $remaining = max(0, $readyTs - $now);
        $plots[] = [
            'slot'      => $slot,
            'state'     => $remaining === 0 ? 'ready' : 'growing',
            'crop_key'  => $crop['crop_key'] ?? null,
            'emoji'     => $crop['emoji'] ?? null,
            'name'      => $crop['name'] ?? null,
            'remaining' => $remaining,
            'grow_seconds' => $crop ? (int) $crop['grow_seconds'] : 0,
        ];
    }

    $inv = db()->prepare(
        'SELECT c.crop_key, c.name, c.emoji, c.sell_price, i.quantity
         FROM inventory i JOIN crops c ON c.id = i.crop_id
         WHERE i.user_id = ? AND i.quantity > 0 ORDER BY c.name'
    );
    $inv->execute([$userId]);

    return [
        'ok'        => true,
        'user'      => [
            'username'    => $user['username'],
            'coins'       => (int) $user['coins'],
            'level'       => (int) $user['level'],
            'xp'          => (int) $user['xp'],
            'xp_needed'   => xp_for_next_level((int) $user['level']),
        ],
        'plots'     => $plots,
        'inventory' => $inv->fetchAll(),
        'market'    => array_map(static function ($c) {
            return [
                'crop_key'     => $c['crop_key'],
                'name'         => $c['name'],
                'emoji'        => $c['emoji'],
                'seed_cost'    => (int) $c['seed_cost'],
                'grow_seconds' => (int) $c['grow_seconds'],
                'yield_qty'    => (int) $c['yield_qty'],
                'sell_price'   => (int) $c['sell_price'],
                'xp_reward'    => (int) $c['xp_reward'],
                'min_level'    => (int) $c['min_level'],
            ];
        }, $crops),
    ];
}
