<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();

json_response([
    'ok' => true,
    'packages' => get_packages(),
    'user_balance' => (int)($user['balance'] ?? 0),
    'current_package' => $user['package'] ?? null,
    'package_expires_at' => $user['package_expires_at'] ?? null,
]);
