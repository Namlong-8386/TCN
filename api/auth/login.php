<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$input = read_json_input();
$email = strtolower(trim((string)($input['email'] ?? '')));
$password = (string)($input['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    json_response(['ok' => false, 'message' => 'Vui lòng nhập đầy đủ email và mật khẩu.'], 422);
}

$users = read_json_file(USERS_FILE);
$found = null;

foreach ($users as $u) {
    if (strtolower((string)($u['email'] ?? '')) === $email) {
        $found = $u;
        break;
    }
}

if (!$found || !password_verify($password, (string)($found['password_hash'] ?? ''))) {
    json_response(['ok' => false, 'message' => 'Email hoặc mật khẩu không đúng.'], 401);
}

$_SESSION['user_id'] = $found['id'];

json_response([
    'ok' => true,
    'message' => 'Đăng nhập thành công.',
    'user' => sanitize_user($found),
]);
