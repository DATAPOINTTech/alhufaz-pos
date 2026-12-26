<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}

$user = pos_current_user();
if (!$user) {
    pos_json_error(401, 'Please sign in to continue');
}

try {
    $payload = pos_license_status_payload(db());
    if ($user['role'] !== 'Admin') {
        $payload['license_key'] = '';
        $payload['installation_uid'] = '';
    }
    echo json_encode([
        'success' => true,
        'data' => $payload,
    ]);
} catch (Throwable $e) {
    error_log('License status failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load license status']);
}
