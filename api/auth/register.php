<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$input = read_json_input();
$name = trim((string)($input['name'] ?? ''));
$email = strtolower(trim((string)($input['email'] ?? '')));
$password = (string)($input['password'] ?? '');

if (mb_strlen($name) < 2) {
    json_response(['ok' => false, 'field' => 'name', 'message' => 'Tên đăng nhập phải có ít nhất 2 ký tự.'], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['ok' => false, 'field' => 'email', 'message' => 'Email không hợp lệ.'], 422);
}

if (strlen($password) < 8) {
    json_response(['ok' => false, 'field' => 'password', 'message' => 'Mật khẩu phải có ít nhất 8 ký tự.'], 422);
}

$users = read_json_file(USERS_FILE);

foreach ($users as $u) {
    if (strtolower((string)($u['email'] ?? '')) === $email) {
        json_response(['ok' => false, 'field' => 'email', 'message' => 'Email này đã được đăng ký.'], 409);
    }
}

$newUser = [
    'id' => generate_user_id($users),
    'name' => $name,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'balance' => 0,
    'package' => null,
    'package_name' => null,
    'package_expires_at' => null,
    'created_at' => date('c'),
];

$users[] = $newUser;
if (!write_json_file(USERS_FILE, $users)) {
    json_response(['ok' => false, 'message' => 'Không thể lưu dữ liệu tài khoản.'], 500);
}

json_response([
    'ok' => true,
    'message' => 'Đăng ký tài khoản thành công.',
    'user' => sanitize_user($newUser),
], 201);
