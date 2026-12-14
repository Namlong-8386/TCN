<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$input = read_json_input();

$amount = (int)($input['amount'] ?? 0);
$method = strtolower(trim((string)($input['method'] ?? 'bank')));

if ($amount < 10000) {
    json_response(['ok' => false, 'message' => 'Số tiền nạp tối thiểu là 10.000đ.'], 422);
}

if (strlen((string)$amount) > 13) {
    json_response(['ok' => false, 'message' => 'Số tiền nạp tối đa 13 chữ số.'], 422);
}

if ($method !== 'bank') {
    json_response(['ok' => false, 'message' => 'Hiện tại chỉ hỗ trợ nạp tiền qua Ngân hàng (Bank).'], 422);
}

$orderCode = (string)random_int(100000, 999999);
$transferCode = (string)random_int(1000, 9999);
$orderId = 'DEP' . date('ymd') . $orderCode;
$description = clean_transfer_description('NAP ' . $user['id'] . ' ' . $transferCode);

$order = [
    'order_id' => $orderId,
    'user_id' => $user['id'],
    'method' => 'bank',
    'amount' => $amount,
    'description' => $description,
    'status' => 'pending',
    'created_at' => date('c'),
    'updated_at' => date('c'),
];

$deposits = read_json_file(DEPOSITS_FILE);
$deposits[] = $order;
if (!write_json_file(DEPOSITS_FILE, $deposits)) {
    json_response(['ok' => false, 'message' => 'Không thể tạo đơn nạp tiền.'], 500);
}

$history = read_json_file(HISTORY_FILE);
$history[] = [
    'id' => 'TX' . date('ymdHis') . random_int(100, 999),
    'user_id' => $user['id'],
    'type' => 'deposit',
    'title' => 'Nạp tiền qua MBBank',
    'order_id' => $orderId,
    'amount' => $amount,
    'description' => $description,
    'status' => 'pending',
    'created_at' => date('c'),
];
write_json_file(HISTORY_FILE, $history);

json_response([
    'ok' => true,
    'message' => 'Đã tạo đơn nạp tiền.',
    'order' => $order,
    'redirect' => 'bank.html?order_id=' . urlencode($orderId),
], 201);
