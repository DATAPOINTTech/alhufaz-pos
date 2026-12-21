<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();

try {
    $pdo = db();
    $categories = $pdo->query(
        'SELECT id, name, color_code FROM categories ORDER BY name'
    )->fetchAll();
    $products = $pdo->query(
        'SELECT p.id, p.category_id, p.sku_barcode, p.name, p.unit, p.price, p.purchase_price,
                p.batch_number, p.stock_qty, c.name AS category_name
         FROM products p LEFT JOIN categories c ON c.id = p.category_id
         ORDER BY p.name LIMIT 1000'
    )->fetchAll();
    $accounts = $pdo->query(
        'SELECT id, name, account_type, account_number, opening_balance, active
         FROM cash_accounts ORDER BY name'
    )->fetchAll();
    $settings = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll() as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
    $staff = $pdo->query(
        "SELECT id, username, display_name, active, created_at
         FROM users WHERE role = 'Sales' ORDER BY display_name"
    )->fetchAll();
    $permissionStmt = $pdo->prepare(
        'SELECT permission_code FROM user_permissions WHERE user_id = ? AND allowed = 1'
    );
    foreach ($staff as &$member) {
        $permissionStmt->execute([$member['id']]);
        $member['permissions'] = $permissionStmt->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($member);

    echo json_encode([
        'success' => true,
        'data' => [
            'categories' => $categories,
            'products' => $products,
            'accounts' => $accounts,
            'staff' => $staff,
            'permissions' => pos_permission_catalog(),
            'settings' => $settings,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Admin data load failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load administration data']);
}
