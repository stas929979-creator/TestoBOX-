<?php
require __DIR__ . '/_bootstrap.php';

$userId = require_user();
$in = json_input();
$slot = (int) ($in['slot'] ?? -1);
$cropKey = (string) ($in['crop_key'] ?? '');

$c = db()->prepare('SELECT * FROM crops WHERE crop_key = ?');
$c->execute([$cropKey]);
$crop = $c->fetch();
if (!$crop) {
    json_err('Неизвестная культура');
}

$u = db()->prepare('SELECT coins, level FROM users WHERE id = ?');
$u->execute([$userId]);
$user = $u->fetch();

if ((int) $user['level'] < (int) $crop['min_level']) {
    json_err('Нужен уровень ' . $crop['min_level'] . ' для этой культуры');
}
if ((int) $user['coins'] < (int) $crop['seed_cost']) {
    json_err('Недостаточно монет для покупки семян');
}

$p = db()->prepare('SELECT id, crop_id FROM plots WHERE user_id = ? AND slot_index = ?');
$p->execute([$userId, $slot]);
$plot = $p->fetch();
if (!$plot) {
    json_err('Грядка не найдена');
}
if ($plot['crop_id'] !== null) {
    json_err('Грядка уже занята');
}

db()->beginTransaction();
try {
    db()->prepare('UPDATE users SET coins = coins - ? WHERE id = ?')
        ->execute([(int) $crop['seed_cost'], $userId]);
    db()->prepare('UPDATE plots SET crop_id = ?, planted_at = NOW() WHERE id = ?')
        ->execute([(int) $crop['id'], (int) $plot['id']]);
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_err('Не удалось посадить', 500);
}

json_out(build_state($userId));
