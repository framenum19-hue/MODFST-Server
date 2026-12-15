<?php
require __DIR__ . '/_bootstrap.php';
try {
    db()->query('SELECT 1');
    json_out(200, ['ok' => true, 'service' => 'MODFST API']);
} catch (Throwable $e) {
    json_out(500, ['ok' => false]);
}
