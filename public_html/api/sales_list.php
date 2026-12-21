<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('sales.view');

try {
    $stmt = db()->query(
        'SELECT s.id, s.invoice_no, s.sale_date, s.total_amount, s.paid_amount,
                s.status, c.name AS customer_name
         FROM sales s JOIN customers c ON c.id = s.customer_id
         ORDER BY s.id DESC LIMIT 100'
    );
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log('Sales list load failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load sales']);
}
