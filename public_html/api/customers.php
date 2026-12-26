<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('pos.use');
pos_require_module(db(), 'pos');

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    $limit = min(max((int) ($_GET['limit'] ?? 200), 1), 500);

    $sql = "SELECT c.id, c.name, c.phone, c.email, c.address,
                   COALESCE(SUM(CASE WHEN s.status IN ('Completed', 'Pending', 'Returned')
                                     THEN GREATEST(0, s.total_amount - COALESCE(s.returned_amount, 0))
                                     ELSE 0 END), 0) AS total_billed,
                   COALESCE(SUM(CASE WHEN s.status IN ('Completed', 'Pending', 'Returned')
                                     THEN s.paid_amount ELSE 0 END), 0) AS total_paid,
                   COALESCE(SUM(CASE WHEN s.status = 'Pending'
                                     THEN GREATEST(0, s.total_amount - COALESCE(s.returned_amount, 0) - s.paid_amount)
                                     ELSE 0 END), 0) AS balance_due
            FROM customers c
            LEFT JOIN sales s ON s.customer_id = c.id";
    $params = [];
    if ($query !== '') {
        $sql .= ' WHERE (c.name LIKE :q_name OR c.phone LIKE :q_phone OR c.email LIKE :q_email)';
        $term = '%' . $query . '%';
        $params['q_name'] = $term;
        $params['q_phone'] = $term;
        $params['q_email'] = $term;
    }
    $sql .= ' GROUP BY c.id, c.name, c.phone, c.email, c.address
              ORDER BY (c.id = 1) DESC, c.name ASC
              LIMIT ' . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log('Customer list failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to load customers');
}
