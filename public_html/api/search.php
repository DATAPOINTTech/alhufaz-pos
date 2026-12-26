<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

pos_require_permission('pos.use');
pos_require_module(db(), 'pos');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $query = trim((string) ($_GET['q'] ?? ''));
    $categoryId = max(0, (int) ($_GET['category_id'] ?? 0));
    $limit = min(max((int) ($_GET['limit'] ?? 200), 1), 500);
    $sql = "SELECT p.id, p.category_id, p.sku_barcode, p.name, p.unit, p.price,
                   p.batch_number, p.stock_qty, c.name AS category_name,
                   c.color_code AS category_color
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.price > 0 AND COALESCE(p.active, 1) = 1 AND COALESCE(p.product_kind, 'finished') = 'finished'";
    $params = [];

    if ($query !== '') {
        $sql .= ' AND (p.name LIKE :name OR p.sku_barcode LIKE :barcode
                       OR p.batch_number LIKE :batch)';
        $term = '%' . $query . '%';
        $params['name'] = $term;
        $params['barcode'] = $term;
        $params['batch'] = $term;
    }

    if ($categoryId > 0) {
        $sql .= ' AND p.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    $sql .= ' ORDER BY p.name ASC LIMIT ' . $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Product search failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to search products']);
}
