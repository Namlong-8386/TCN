<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$orderId = trim((string)($_GET['order_id'] ?? ''));
$deposits = read_json_file(DEPOSITS_FILE);
$order = null;

foreach ($deposits as $deposit) {
    if (($deposit['order_id'] ?? '') === $orderId && ($deposit['user_id'] ?? '') === $user['id']) {
        $order = $deposit;
        break;
    }
}

if (!$order) {
    json_response(['ok' => false, 'message' => 'Không tìm thấy đơn nạp tiền.'], 404);
}
if (deposit_order_expired($order)) {
    json_response(['ok' => false, 'message' => 'Đơn nạp tiền đã hết hạn. Vui lòng tạo đơn mới.'], 410);
}

$url = build_vietqr_url((int)$order['amount'], (string)$order['description'], 'svg');
$curl = curl_init($url);
$curlOptions = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 20,
];
$caBundle = getenv('SSL_CERT_FILE') ?: (getenv('CURL_CA_BUNDLE') ?: ini_get('curl.cainfo'));
if ((!$caBundle || !is_file($caBundle)) && getenv('PREFIX')) {
    $caBundle = rtrim((string)getenv('PREFIX'), '/') . '/etc/tls/cert.pem';
}
if ($caBundle && is_file($caBundle)) {
    $curlOptions[CURLOPT_CAINFO] = $caBundle;
}
curl_setopt_array($curl, $curlOptions);
$image = curl_exec($curl);
$status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$contentType = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
$curlError = curl_error($curl);
unset($curl);

if (!is_string($image) || $status < 200 || $status >= 300 || !str_contains($contentType, 'image/svg+xml')) {
    json_response(['ok' => false, 'message' => $curlError !== '' ? 'Không thể tải mã QR lúc này.' : 'Nhà cung cấp QR chưa trả về ảnh hợp lệ.'], 502);
}

header('Content-Type: image/svg+xml');
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($image));
echo $image;
