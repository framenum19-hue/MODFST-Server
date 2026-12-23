<?php
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from CLI only.\n");
    exit(1);
}

$username = $argv[1] ?? '';
$password = $argv[2] ?? '';

if ($username === '' || $password === '') {
    fwrite(STDERR, "Usage: php scripts/make_admin_sql.php <username> <password>\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$escapedUser = str_replace("'", "''", $username);
$escapedHash = str_replace("'", "''", $hash);

echo "INSERT INTO admins (username, password_hash) VALUES ('{$escapedUser}', '{$escapedHash}');\n";
