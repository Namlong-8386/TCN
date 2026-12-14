<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$orderId = trim((string)($_GET['order_id'] ?? ''));

$deposits = read_json_file(DEPOSITS_FILE);
$found = null;

if ($orderId !== '') {
    foreach ($deposits as $d) {
        if (($d['order_id'] ?? '') === $orderId && ($d['user_id'] ?? '') === $user['id']) {
            $found = $d;
            break;
        }
    }
} else {
    for ($i = count($deposits) - 1; $i >= 0; $i--) {
        $d = $deposits[$i];
        if (($d['user_id'] ?? '') === $user['id']) {
            $found = $d;
            break;
        }
    }
}

if (!$found) {
    json_response(['ok' => false, 'message' => 'Bạn chưa có đơn nạp tiền nào. Hãy tạo lệnh nạp mới.'], 404);
}

if (deposit_order_expired($found)) {
    json_response(['ok' => false, 'message' => 'Đơn nạp tiền đã hết hạn sau 30 phút. Vui lòng tạo đơn mới.'], 410);
}

$qrUrl = build_vietqr_url((int)$found['amount'], (string)$found['description']);

json_response([
    'ok' => true,
    'order' => $found,
    'bank' => [
        'bank_id' => BANK_ID,
        'bank_name' => BANK_NAME,
        'account_no' => BANK_ACCOUNT_NO,
        'account_name' => BANK_ACCOUNT_NAME,
        'template' => VIETQR_TEMPLATE,
        'qr_url' => $qrUrl,
    ],
]);
