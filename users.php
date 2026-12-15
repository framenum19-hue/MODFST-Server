<?php
require __DIR__ . '/_bootstrap.php';
$admin = require_admin();
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $rows = db()->query('SELECT id, username, status, expired_date, created_at, updated_at FROM users ORDER BY id DESC')->fetchAll();
    json_out(200, ['users' => $rows]);
}
$data = body_json();
if ($method === 'POST') {
    $username = trim((string)($data['username'] ?? ''));
    $status = trim((string)($data['status'] ?? 'active'));
    $expired = $data['expired_date'] ?? null;
    if ($username === '') json_out(400, ['error' => 'Username required']);
    if (!in_array($status, ['active', 'inactive', 'expired'], true)) json_out(400, ['error' => 'Invalid status']);
    $stmt = db()->prepare('INSERT INTO users (username, status, expired_date) VALUES (?, ?, ?)');
    try { $stmt->execute([$username, $status, $expired ?: null]); }
    catch (PDOException $e) { json_out(409, ['error' => 'Username already exists or invalid data']); }
    log_activity((int)$admin['sub'], 'create_user', $username);
    json_out(201, ['id' => (int)db()->lastInsertId(), 'message' => 'User created']);
}
if ($method === 'PUT') {
    $id = (int)($data['id'] ?? 0);
    if ($id < 1) json_out(400, ['error' => 'Valid id required']);
    $username = trim((string)($data['username'] ?? ''));
    $status = trim((string)($data['status'] ?? 'active'));
    $expired = $data['expired_date'] ?? null;
    if ($username === '' || !in_array($status, ['active', 'inactive', 'expired'], true)) json_out(400, ['error' => 'Invalid data']);
    $stmt = db()->prepare('UPDATE users SET username=?, status=?, expired_date=? WHERE id=?');
    $stmt->execute([$username, $status, $expired ?: null, $id]);
    log_activity((int)$admin['sub'], 'update_user', $username);
    json_out(200, ['updated' => $stmt->rowCount()]);
}
if ($method === 'DELETE') {
    $id = (int)($data['id'] ?? 0);
    if ($id < 1) json_out(400, ['error' => 'Valid id required']);
    $stmt = db()->prepare('DELETE FROM users WHERE id=?');
    $stmt->execute([$id]);
    log_activity((int)$admin['sub'], 'delete_user', 'ID ' . $id);
    json_out(200, ['deleted' => $stmt->rowCount()]);
}
json_out(405, ['error' => 'Method not allowed']);
