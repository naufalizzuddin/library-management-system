<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

session_start([
    'name'            => 'perpusku',
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => config('secure_cookies'),
]);

$response = handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
session_write_close();
send_response($response);
