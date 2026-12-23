<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function json_out(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function envv(string $key): string {
    $value = getenv($key);
    return $value === false ? '' : trim($value);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $driver = strtolower(envv('DB_DRIVER'));
    if ($driver === 'sqlite') {
        $path = envv('DB_SQLITE_PATH') ?: (__DIR__ . '/modfst_local.sqlite');
        try {
            $pdo = new PDO("sqlite:{$path}", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS admins (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    username TEXT NOT NULL UNIQUE,
                    password_hash TEXT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );
                CREATE TABLE IF NOT EXISTS users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    username TEXT NOT NULL UNIQUE,
                    status TEXT NOT NULL DEFAULT 'active',
                    expired_date TEXT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );
                CREATE TABLE IF NOT EXISTS activity (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    admin_id INTEGER NULL,
                    action TEXT NOT NULL,
                    detail TEXT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );
            ");
            $initUser = envv('ADMIN_USERNAME');
            $initPass = envv('ADMIN_PASSWORD');
            if ($initUser !== '' && $initPass !== '') {
                $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
                if ($count === 0) {
                    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
                    $stmt->execute([$initUser, password_hash($initPass, PASSWORD_DEFAULT)]);
                }
            }
            return $pdo;
        } catch (Throwable $e) {
            json_out(500, ['error' => 'SQLite connection failed']);
        }
    }
    $host = envv('DB_HOST');
    $name = envv('DB_NAME');
    $user = envv('DB_USER');
    $pass = envv('DB_PASS');
    if (!$host || !$name || !$user) json_out(500, ['error' => 'Database environment is not configured']);
    try {
        $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (Throwable $e) {
        json_out(500, ['error' => 'Database connection failed']);
    }
}

function body_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    if (!is_array($data)) json_out(400, ['error' => 'Invalid JSON body']);
    return $data;
}

function bearer_token(): string {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    return preg_match('/^Bearer\s+(.+)$/i', trim($header), $m) ? trim($m[1]) : '';
}

function token_payload(): array {
    $secret = envv('APP_SECRET');
    if (strlen($secret) < 32) json_out(500, ['error' => 'APP_SECRET must be at least 32 characters']);
    $token = bearer_token();
    $parts = explode('.', $token);
    if (count($parts) !== 2) json_out(401, ['error' => 'Unauthorized']);
    [$payload64, $sig64] = $parts;
    $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload64, $secret, true)), '+/', '-_'), '=');
    if (!hash_equals($expected, $sig64)) json_out(401, ['error' => 'Unauthorized']);
    $json = base64_decode(strtr($payload64, '-_', '+/'));
    $payload = json_decode($json ?: '', true);
    if (!is_array($payload) || (int)($payload['exp'] ?? 0) < time()) json_out(401, ['error' => 'Token expired']);
    return $payload;
}

function require_admin(): array {
    return token_payload();
}

function make_token(int $adminId): string {
    $payload = rtrim(strtr(base64_encode(json_encode(['sub'=>$adminId, 'exp'=>time()+3600])), '+/', '-_'), '=');
    $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, envv('APP_SECRET'), true)), '+/', '-_'), '=');
    return $payload . '.' . $sig;
}

function log_activity(?int $adminId, string $action, string $detail = ''): void {
    $stmt = db()->prepare('INSERT INTO activity (admin_id, action, detail) VALUES (?, ?, ?)');
    $stmt->execute([$adminId, $action, mb_substr($detail, 0, 255)]);
}
