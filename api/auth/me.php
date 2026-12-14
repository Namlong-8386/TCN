<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

$user = require_auth();

json_response([
    'ok' => true,
    'user' => sanitize_user($user),
]);
