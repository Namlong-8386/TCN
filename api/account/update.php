<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$input = read_json_input();
$action = (string)($input['action'] ?? 'profile');

$users = read_json_file(USERS_FILE);
$idx = find_user_index_by_id($users, $user['id']);
if ($idx === -1) {
    json_response(['ok' => false, 'message' => 'Không tìm thấy tài khoản.'], 404);
}

if ($action === 'password') {
    $current = (string)($input['current_password'] ?? '');
    $next = (string)($input['new_password'] ?? '');
    if (!password_verify($current, (string)($users[$idx]['password_hash'] ?? ''))) {
        json_response(['ok' => false, 'message' => 'Mật khẩu hiện tại không đúng.'], 422);
    }
    if (strlen($next) < 8) {
        json_response(['ok' => false, 'message' => 'Mật khẩu mới phải có ít nhất 8 ký tự.'], 422);
    }
    $users[$idx]['password_hash'] = password_hash($next, PASSWORD_DEFAULT);
    write_json_file(USERS_FILE, $users);
    json_response(['ok' => true, 'message' => 'Đổi mật khẩu thành công.']);
}

$name = trim((string)($input['name'] ?? ''));
if (mb_strlen($name) < 2) {
    json_response(['ok' => false, 'message' => 'Tên đăng nhập phải có ít nhất 2 ký tự.'], 422);
}

$users[$idx]['name'] = $name;
write_json_file(USERS_FILE, $users);

json_response([
    'ok' => true,
    'message' => 'Cập nhật thông tin tài khoản thành công.',
    'user' => sanitize_user($users[$idx]),
]);
