<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('sales.view');
pos_require_module(db(), 'pos');

try {
    $q = trim((string) ($_GET['q'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? 'all'));
    $limit = min(max((int) ($_GET['limit'] ?? 150), 1), 500);

    $sql = 'SELECT s.id, s.invoice_no, s.sale_date, s.total_amount,
                   COALESCE(s.returned_amount, 0) AS returned_amount,
                   s.paid_amount, s.status, s.customer_id, c.name AS customer_name,
                   c.phone AS customer_phone
            FROM sales s
            JOIN customers c ON c.id = s.customer_id
            WHERE 1=1';
    $params = [];

    if ($q !== '') {
        $sql .= ' AND (s.invoice_no LIKE :q_inv OR c.name LIKE :q_cust OR c.phone LIKE :q_phone)';
        $term = '%' . $q . '%';
        $params['q_inv'] = $term;
        $params['q_cust'] = $term;
        $params['q_phone'] = $term;
    }
    if ($status !== '' && $status !== 'all') {
        $sql .= ' AND s.status = :status';
        $params['status'] = $status;
    }

    $sql .= ' ORDER BY s.id DESC LIMIT ' . $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log('Sales list load failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load sales']);
}
