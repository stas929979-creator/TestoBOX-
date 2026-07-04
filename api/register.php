<?php
require __DIR__ . '/_bootstrap.php';

$in = json_input();
$username = trim((string) ($in['username'] ?? ''));
$password = (string) ($in['password'] ?? '');

if (strlen($username) < 3 || strlen($username) > 50) {
    json_err('Имя должно быть от 3 до 50 символов');
}
if (strlen($password) < 4) {
    json_err('Пароль должен быть не менее 4 символов');
}

$cfg = require __DIR__ . '/../config.php';

$exists = db()->prepare('SELECT id FROM users WHERE username = ?');
$exists->execute([$username]);
if ($exists->fetch()) {
    json_err('Такой фермер уже существует', 409);
}

db()->beginTransaction();
try {
    $ins = db()->prepare('INSERT INTO users (username, password_hash, coins) VALUES (?, ?, ?)');
    $ins->execute([$username, password_hash($password, PASSWORD_DEFAULT), (int) $cfg['start_coins']]);
    $userId = (int) db()->lastInsertId();

    // Give every new farmer a 3x4 field of empty plots.
    $plot = db()->prepare('INSERT INTO plots (user_id, slot_index) VALUES (?, ?)');
    for ($i = 0; $i < 12; $i++) {
        $plot->execute([$userId, $i]);
    }
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_err('Не удалось создать фермера', 500);
}

$_SESSION['user_id'] = $userId;
json_out(build_state($userId));
