<?php
require __DIR__ . '/_bootstrap.php';

$userId = require_user();
$in = json_input();
$cropKey = (string) ($in['crop_key'] ?? '');

$c = db()->prepare('SELECT id, sell_price FROM crops WHERE crop_key = ?');
$c->execute([$cropKey]);
$crop = $c->fetch();
if (!$crop) {
    json_err('Неизвестная культура');
}

$i = db()->prepare('SELECT quantity FROM inventory WHERE user_id = ? AND crop_id = ?');
$i->execute([$userId, (int) $crop['id']]);
$row = $i->fetch();
$qty = $row ? (int) $row['quantity'] : 0;
if ($qty <= 0) {
    json_err('Нечего продавать');
}

$earned = $qty * (int) $crop['sell_price'];

db()->beginTransaction();
try {
    db()->prepare('UPDATE inventory SET quantity = 0 WHERE user_id = ? AND crop_id = ?')
        ->execute([$userId, (int) $crop['id']]);
    db()->prepare('UPDATE users SET coins = coins + ? WHERE id = ?')
        ->execute([$earned, $userId]);
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_err('Не удалось продать', 500);
}

$state = build_state($userId);
$state['sold'] = ['crop_key' => $cropKey, 'quantity' => $qty, 'earned' => $earned];
json_out($state);
