<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$user = require_auth();
$typeFilter = strtolower(trim((string)($_GET['type'] ?? 'all')));

$history = read_json_file(HISTORY_FILE);
$items = [];
$totalDeposited = 0;
$totalSpent = 0;
$totalCount = 0;

foreach ($history as $item) {
    if (($item['user_id'] ?? '') !== $user['id']) {
        continue;
    }
    $totalCount++;
    if (($item['type'] ?? '') === 'deposit' && ($item['status'] ?? '') === 'completed') {
        $totalDeposited += (int)($item['amount'] ?? 0);
    } elseif (($item['type'] ?? '') === 'package' && ($item['status'] ?? '') === 'completed') {
        $totalSpent += (int)($item['amount'] ?? 0);
    }
    if ($typeFilter !== 'all' && ($item['type'] ?? '') !== $typeFilter) {
        continue;
    }
    if (($item['type'] ?? '') === 'deposit' && deposit_order_expired($item)) {
        $item['status'] = 'expired';
    }
    $items[] = $item;
}

usort($items, static function (array $a, array $b): int {
    return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
});

json_response([
    'ok' => true,
    'summary' => [
        'total_deposited' => $totalDeposited,
        'total_spent' => $totalSpent,
        'total_count' => $totalCount,
    ],
    'items' => $items,
]);
