<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

define('DATA_DIR', __DIR__ . '/../data');
define('USERS_FILE', 'users.json');
define('DEPOSITS_FILE', 'deposits.json');
define('HISTORY_FILE', 'history.json');

// Default Bank Configuration
define('BANK_ID', '970422');
define('BANK_NAME', 'MBBank');
define('BANK_ACCOUNT_NO', '0984705329');
define('BANK_ACCOUNT_NAME', 'HO KHANH NAM');
define('VIETQR_TEMPLATE', 'qr_only');

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function ensure_data_dir(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0755, true);
    }
}

function read_json_file(string $filename): array
{
    ensure_data_dir();
    $path = DATA_DIR . '/' . $filename;
    if (!file_exists($path)) {
        file_put_contents($path, "[]\n");
        return [];
    }
    $content = file_get_contents($path);
    if ($content === false) {
        return [];
    }

    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function write_json_file(string $filename, array $data): bool
{
    ensure_data_dir();
    $path = DATA_DIR . '/' . $filename;
    $encoded = json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        return false;
    }
    $tmp = $path . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $encoded . "\n") !== false) {
        if (@rename($tmp, $path)) {
            return true;
        }
        @unlink($tmp);
    }
    return file_put_contents($path, $encoded . "\n") !== false;
}

function generate_user_id(array $users): string
{
    $existing = [];
    foreach ($users as $u) {
        if (isset($u['id'])) {
            $existing[(string)$u['id']] = true;
        }
    }
    $num = 100001 + count($users);
    while (isset($existing[(string)$num])) {
        $num++;
    }
    return (string)$num;
}

function sanitize_user(array $user): array
{
    unset($user['password_hash']);
    return $user;
}

function find_user_index_by_id(array $users, string $id): int
{
    foreach ($users as $idx => $u) {
        if (($u['id'] ?? '') === $id) {
            return (int)$idx;
        }
    }
    return -1;
}

function require_auth(): array
{
    if (empty($_SESSION['user_id'])) {
        json_response(['ok' => false, 'message' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
    }
    $users = read_json_file(USERS_FILE);
    $idx = find_user_index_by_id($users, (string)$_SESSION['user_id']);
    if ($idx === -1) {
        session_destroy();
        json_response(['ok' => false, 'message' => 'Phiên đăng nhập không hợp lệ.'], 401);
    }
    return $users[$idx];
}

function get_packages(): array
{
    return [
        [
            'id' => 'pkg_1d',
            'name' => 'Gói Trải Nghiệm 24H',
            'duration_days' => 1,
            'price' => 50000,
            'badge' => 'Cơ bản',
            'features' => [
                'Mở khóa Sảnh Livestream (Sexy & DG)',
                'Mở khóa Sảnh 3D (LC79, 68GB, HitClub, SunWin)',
                'Phân tích cầu AI theo thời gian thực',
                'Hỗ trợ 24/7 qua Telegram'
            ]
        ],
        [
            'id' => 'pkg_7d',
            'name' => 'Gói Tuần Pro 7 Ngày',
            'duration_days' => 7,
            'price' => 250000,
            'badge' => 'Phổ biến',
            'features' => [
                'Toàn bộ tính năng Gói 24H',
                'Tốc độ đồng bộ tín hiệu ưu tiên',
                'Cảnh báo bẻ cầu & quản lý vốn tự động',
                'Tiết kiệm 28% so với gói ngày'
            ]
        ],
        [
            'id' => 'pkg_30d',
            'name' => 'Gói Tháng VIP 30 Ngày',
            'duration_days' => 30,
            'price' => 790000,
            'badge' => 'Tiết kiệm',
            'features' => [
                'Toàn bộ tính năng Gói Tuần Pro',
                'Thuật toán AI v4.2 độ chính xác cao',
                'Không giới hạn lượt soi cầu mỗi ngày',
                'Hỗ trợ 1-1 cài đặt chiến lược vốn'
            ]
        ],
        [
            'id' => 'pkg_vip',
            'name' => 'Gói Vĩnh Viễn Master',
            'duration_days' => 3650,
            'price' => 2490000,
            'badge' => 'Cao cấp',
            'features' => [
                'Sử dụng trọn đời không cần gia hạn',
                'Cập nhật miễn phí mọi sảnh game mới',
                'Ưu tiên server riêng tốc độ cao',
                'Đặc quyền VIP Master TCN'
            ]
        ]
    ];
}

function clean_transfer_description(string $text): string
{
    $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $text);
    $clean = preg_replace('/\s+/', ' ', trim((string)$clean));
    return substr($clean, 0, 50);
}

function deposit_order_expired(array $order): bool
{
    if (($order['status'] ?? '') !== 'pending') {
        return false;
    }
    $createdAt = strtotime((string)($order['created_at'] ?? ''));
    return $createdAt !== false && time() >= $createdAt + 30 * 60;
}

function build_vietqr_url(int $amount, string $description, string $format = 'svg'): string
{
    $cleanDesc = clean_transfer_description($description);
    $format = strtolower($format) === 'png' ? 'png' : 'svg';
    $query = http_build_query([
        'amount' => $amount,
        'addInfo' => $cleanDesc,
        'accountName' => BANK_ACCOUNT_NAME,
    ], '', '&', PHP_QUERY_RFC3986);

    return sprintf(
        'https://img.vietqr.io/image/%s-%s-%s.%s?%s',
        BANK_ID,
        BANK_ACCOUNT_NO,
        VIETQR_TEMPLATE,
        $format,
        $query
    );
}
