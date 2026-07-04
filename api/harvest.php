<?php
require __DIR__ . '/_bootstrap.php';

$userId = require_user();
$in = json_input();
$slot = (int) ($in['slot'] ?? -1);

$p = db()->prepare(
    'SELECT p.id, p.planted_at, c.id AS crop_id, c.grow_seconds, c.yield_qty, c.xp_reward
     FROM plots p JOIN crops c ON c.id = p.crop_id
     WHERE p.user_id = ? AND p.slot_index = ?'
);
$p->execute([$userId, $slot]);
$plot = $p->fetch();
if (!$plot) {
    json_err('На грядке ничего не растёт');
}

$readyTs = strtotime($plot['planted_at']) + (int) $plot['grow_seconds'];
if (time() < $readyTs) {
    json_err('Урожай ещё не созрел');
}

db()->beginTransaction();
try {
    // Move harvested produce into inventory.
    db()->prepare(
        'INSERT INTO inventory (user_id, crop_id, quantity) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
    )->execute([$userId, (int) $plot['crop_id'], (int) $plot['yield_qty']]);

    // Clear the plot.
    db()->prepare('UPDATE plots SET crop_id = NULL, planted_at = NULL WHERE id = ?')
        ->execute([(int) $plot['id']]);

    grant_xp($userId, (int) $plot['xp_reward']);
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_err('Не удалось собрать урожай', 500);
}

json_out(build_state($userId));
