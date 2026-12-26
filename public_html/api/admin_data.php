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
        "SELECT p.id, p.category_id, COALESCE(p.product_kind, 'finished') AS product_kind,
                p.sku_barcode, p.name, p.unit, p.price, p.purchase_price,
                p.batch_number, p.stock_qty, COALESCE(p.location, 'Finished Goods') AS location,
                COALESCE(p.reorder_level, 0) AS reorder_level, COALESCE(p.active, 1) AS active,
                c.name AS category_name
         FROM products p LEFT JOIN categories c ON c.id = p.category_id
         ORDER BY COALESCE(p.active, 1) DESC, p.name ASC LIMIT 1000"
    )->fetchAll();
    $accounts = $pdo->query(
        "SELECT a.id, a.name, a.account_type, a.account_number, a.opening_balance, a.active,
                ROUND(a.opening_balance + COALESCE(SUM(CASE
                    WHEN t.direction = 'credit' THEN t.amount
                    WHEN t.direction = 'debit' THEN -t.amount
                    ELSE 0 END), 0), 2) AS current_balance
         FROM cash_accounts a
         LEFT JOIN account_transactions t ON t.cash_account_id = a.id
         GROUP BY a.id, a.name, a.account_type, a.account_number, a.opening_balance, a.active
         ORDER BY a.name"
    )->fetchAll();
    $settings = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll() as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
    $staff = $pdo->query(
        "SELECT id, username, display_name, active, created_at
         FROM users WHERE role = 'Sales' ORDER BY display_name"
    )->fetchAll();
    $admins = $pdo->query(
        "SELECT id, username, display_name, active, created_at,
                (recovery_code_hash IS NOT NULL) AS has_recovery_code
         FROM users WHERE role = 'Admin' ORDER BY id ASC"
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
            'admins' => $admins,
            'permissions' => pos_permission_catalog(),
            'settings' => $settings,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Admin data load failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load administration data']);
}
