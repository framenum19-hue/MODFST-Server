<?php
require __DIR__ . '/_bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(405, ['error' => 'Method not allowed']);
$data = body_json();
$username = trim((string)($data['username'] ?? ''));
$password = (string)($data['password'] ?? '');
if ($username === '' || $password === '') json_out(400, ['error' => 'Username and password required']);
$stmt = db()->prepare('SELECT id, password_hash FROM admins WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$admin = $stmt->fetch();
if (!$admin || !password_verify($password, $admin['password_hash'])) {
    usleep(300000);
    json_out(401, ['error' => 'Invalid credentials']);
}
log_activity((int)$admin['id'], 'login', 'Admin login');
json_out(200, ['token' => make_token((int)$admin['id']), 'expires_in' => 3600]);
