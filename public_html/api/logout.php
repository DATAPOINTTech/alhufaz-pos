<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_csrf();
pos_session_start();
unset($_SESSION['user']);
if (empty($_SESSION['license_portal_admin'])) {
    $_SESSION = [];
    session_destroy();
} else {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
echo json_encode(['success' => true]);
