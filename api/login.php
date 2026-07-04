<?php
require __DIR__ . '/_bootstrap.php';

$in = json_input();
$username = trim((string) ($in['username'] ?? ''));
$password = (string) ($in['password'] ?? '');

$q = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
$q->execute([$username]);
$user = $q->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    json_err('Неверное имя или пароль', 401);
}

$_SESSION['user_id'] = (int) $user['id'];
json_out(build_state((int) $user['id']));
