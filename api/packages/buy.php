<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$input = read_json_input();
$pkgId = trim((string)($input['package_id'] ?? ''));

$selected = null;
foreach (get_packages() as $pkg) {
    if ($pkg['id'] === $pkgId) {
        $selected = $pkg;
        break;
    }
}

if (!$selected) {
    json_response(['ok' => false, 'message' => 'Gói dịch vụ không tồn tại.'], 404);
}

$users = read_json_file(USERS_FILE);
$idx = find_user_index_by_id($users, $user['id']);
if ($idx === -1) {
    json_response(['ok' => false, 'message' => 'Không tìm thấy tài khoản.'], 404);
}

$balance = (int)($users[$idx]['balance'] ?? 0);
$price = (int)$selected['price'];

if ($balance < $price) {
    json_response([
        'ok' => false,
        'code' => 'INSUFFICIENT_BALANCE',
        'message' => 'Số dư không đủ để mua gói này. Vui lòng nạp thêm tiền.',
    ], 400);
}

$now = time();
$currentExp = !empty($users[$idx]['package_expires_at']) ? strtotime((string)$users[$idx]['package_expires_at']) : 0;
$baseTime = ($currentExp && $currentExp > $now) ? $currentExp : $now;
$newExp = $baseTime + ((int)$selected['duration_days'] * 86400);

$users[$idx]['balance'] = $balance - $price;
$users[$idx]['package'] = $selected['id'];
$users[$idx]['package_name'] = $selected['name'];
$users[$idx]['package_expires_at'] = date('c', $newExp);

if (!write_json_file(USERS_FILE, $users)) {
    json_response(['ok' => false, 'message' => 'Không thể cập nhật tài khoản.'], 500);
}

$orderId = 'PKG' . date('ymd') . random_int(100000, 999999);
$history = read_json_file(HISTORY_FILE);
$history[] = [
    'id' => 'TX' . date('ymdHis') . random_int(100, 999),
    'user_id' => $user['id'],
    'type' => 'package',
    'title' => 'Mua ' . $selected['name'],
    'order_id' => $orderId,
    'amount' => $price,
    'description' => 'Kích hoạt ' . $selected['name'] . ' (' . $selected['duration_days'] . ' ngày)',
    'status' => 'completed',
    'created_at' => date('c'),
];
write_json_file(HISTORY_FILE, $history);

json_response([
    'ok' => true,
    'message' => 'Mua ' . $selected['name'] . ' thành công!',
    'user' => sanitize_user($users[$idx]),
]);
