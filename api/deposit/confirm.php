<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$input = read_json_input();
$orderId = trim((string)($input['order_id'] ?? ''));

if ($orderId === '') {
    json_response(['ok' => false, 'message' => 'Thiếu mã đơn nạp tiền.'], 422);
}

$deposits = read_json_file(DEPOSITS_FILE);
$idx = -1;
foreach ($deposits as $i => $d) {
    if (($d['order_id'] ?? '') === $orderId && ($d['user_id'] ?? '') === $user['id']) {
        $idx = (int)$i;
        break;
    }
}

if ($idx === -1) {
    json_response(['ok' => false, 'message' => 'Không tìm thấy đơn nạp tiền.'], 404);
}

if (deposit_order_expired($deposits[$idx])) {
    json_response(['ok' => false, 'message' => 'Đơn nạp tiền đã hết hạn sau 30 phút. Vui lòng tạo đơn mới.'], 410);
}

if ($deposits[$idx]['status'] === 'pending') {
    $deposits[$idx]['status'] = 'waiting_confirm';
    $deposits[$idx]['updated_at'] = date('c');
    write_json_file(DEPOSITS_FILE, $deposits);

    $history = read_json_file(HISTORY_FILE);
    foreach ($history as &$h) {
        if (($h['order_id'] ?? '') === $orderId && ($h['user_id'] ?? '') === $user['id']) {
            $h['status'] = 'waiting_confirm';
        }
    }
    unset($h);
    write_json_file(HISTORY_FILE, $history);
}

json_response([
    'ok' => true,
    'message' => 'Đã ghi nhận thông báo chuyển khoản. Hệ thống sẽ đối soát và cộng số dư trong ít phút.',
    'order' => $deposits[$idx],
]);
