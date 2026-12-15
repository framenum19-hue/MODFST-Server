<?php
require __DIR__ . '/_bootstrap.php';
require_admin();
$rows = db()->query('SELECT action, detail, created_at FROM activity ORDER BY id DESC LIMIT 100')->fetchAll();
json_out(200, ['activities' => $rows]);
