<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../includes/stock.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    $user = pos_current_user();
    if (!$user) {
        pos_json_error(401, 'Please sign in to continue');
    }
    pos_require_module($pdo, 'inventory');

    if ($method === 'GET') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $kind = trim((string) ($_GET['kind'] ?? 'all'));
        $location = trim((string) ($_GET['location'] ?? 'all'));

        $sql = "SELECT p.id, p.sku_barcode, p.name, COALESCE(p.product_kind, 'finished') AS product_kind,
                       p.unit, p.stock_qty, COALESCE(p.reorder_level, 0) AS reorder_level,
                       COALESCE(p.location, 'Finished Goods') AS location,
                       p.purchase_price, p.price, p.batch_number, c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE COALESCE(p.active, 1) = 1";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (p.name LIKE :q_name OR p.sku_barcode LIKE :q_sku OR p.location LIKE :q_loc)';
            $term = '%' . $q . '%';
            $params['q_name'] = $term;
            $params['q_sku'] = $term;
            $params['q_loc'] = $term;
        }
        if (in_array($kind, ['raw', 'finished', 'packaging'], true)) {
            $sql .= " AND COALESCE(p.product_kind, 'finished') = :kind";
            $params['kind'] = $kind;
        }
        if ($location !== '' && $location !== 'all') {
            $sql .= " AND COALESCE(p.location, 'Finished Goods') = :loc";
            $params['loc'] = $location;
        }
        $sql .= ' ORDER BY p.product_kind ASC, p.name ASC LIMIT 500';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $movements = [];
        try {
            $movements = $pdo->query(
                'SELECT m.id, m.product_id, p.name AS product_name, p.unit, m.movement_type,
                        m.quantity_delta, m.balance_after, m.notes, m.created_at
                 FROM stock_movements m
                 JOIN products p ON p.id = m.product_id
                 ORDER BY m.id DESC
                 LIMIT 40'
            )->fetchAll();
        } catch (Throwable $e) {
            // Optional if stock_movements not yet present
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'items' => $items,
                'movements' => $movements,
            ],
        ]);
        exit;
    }

    if ($method !== 'POST') {
        pos_json_error(405, 'Method not allowed');
    }

    pos_require_csrf();
    $user = pos_require_admin();
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid adjustment payload');
    }

    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $deltaRaw = $input['quantity_delta'] ?? null;
    $delta = is_numeric($deltaRaw) ? round((float) $deltaRaw, 2) : 0.0;
    $reason = trim((string) ($input['reason'] ?? ''));

    if (!$productId || $productId < 1 || !is_finite($delta) || abs($delta) < 0.005) {
        throw new InvalidArgumentException('Select an item and enter a non-zero quantity adjustment');
    }
    if ($reason === '' || strlen($reason) > 255) {
        throw new InvalidArgumentException('Enter an adjustment reason up to 255 characters');
    }

    $pdo->beginTransaction();
    $newStock = pos_adjust_product_stock(
        $pdo,
        $productId,
        $delta,
        'adjustment',
        'manual',
        null,
        $reason,
        (int) $user['id']
    );
    $pdo->commit();

    echo json_encode(['success' => true, 'data' => ['stock_qty' => $newStock]]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    pos_json_error(422, $e->getMessage());
} catch (RuntimeException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    pos_json_error(409, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Inventory API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to update inventory');
}
