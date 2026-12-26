<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}

try {
    $setup = (int) db()->query(
        'SELECT setup_complete FROM installation_state WHERE id = 1'
    )->fetchColumn() === 1;
    $user = pos_current_user();
    $permissions = [];

    if ($user) {
        $stmt = db()->prepare('SELECT active, role FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $current = $stmt->fetch();
        if (!$current || (int) $current['active'] !== 1) {
            pos_session_start();
            $_SESSION = [];
            session_destroy();
            $user = null;
        } else {
            $user['role'] = (string) $current['role'];
            if ($user['role'] === 'Admin') {
                $permissions = ['*'];
            } else {
                $permissionStmt = db()->prepare(
                    'SELECT permission_code FROM user_permissions WHERE user_id = ? AND allowed = 1'
                );
                $permissionStmt->execute([$user['id']]);
                $permissions = $permissionStmt->fetchAll(PDO::FETCH_COLUMN);
            }
        }
    }

    $license = null;
    if ($user) {
        $license = pos_license_status_payload(db());
        if ($user['role'] !== 'Admin') {
            $license['license_key'] = '';
            $license['installation_uid'] = '';
        }
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'setup_complete' => $setup,
            'user' => $user,
            'permissions' => $permissions,
            'csrf_token' => pos_csrf_token(),
            'license' => $license,
            'defaults' => [
                'language' => pos_get_setting(db(), 'default_language', 'en'),
                'theme' => pos_get_setting(db(), 'default_theme', 'light'),
            ],
        ],
    ]);
} catch (Throwable $e) {
    error_log('Auth status failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database setup is required before signing in']);
}
