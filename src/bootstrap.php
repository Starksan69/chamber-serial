<?php
date_default_timezone_set('Asia/Dhaka');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require __DIR__ . '/config.php';
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['db']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function q(string $sql, array $args = []): PDOStatement {
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s;
}
function out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function fail(string $msg, int $code = 400): never { out(['error' => $msg], $code); }
function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    return q('SELECT id,name,role FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null;
}
function need(string ...$roles): array {
    $u = user() ?? fail('Please log in first.', 401);
    if ($roles && !in_array($u['role'], $roles, true)) fail('You are not allowed to do that.', 403);
    return $u;
}
