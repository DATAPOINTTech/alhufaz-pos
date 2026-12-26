<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid product details');
    }

    $action = (string) ($input['action'] ?? 'save');
    if ($action === 'set_active') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $input['active'] ?? null;
        if (!$id || $id < 1 || !is_bool($active)) {
            throw new InvalidArgumentException('Choose a product and valid state');
        }
        $stmt = db()->prepare('UPDATE products SET active = ? WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $id]);
        if ($stmt->rowCount() === 0) {
            $check = db()->prepare('SELECT id FROM products WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Product was not found');
            }
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $name = trim((string) ($input['name'] ?? ''));
    $sku = trim((string) ($input['sku_barcode'] ?? ''));
    $unit = trim((string) ($input['unit'] ?? 'KG'));
    $batch = trim((string) ($input['batch_number'] ?? ''));
    $category = $input['category_id'] ?? '';
    $productKind = (string) ($input['product_kind'] ?? 'finished');
    $location = trim((string) ($input['location'] ?? ($productKind === 'raw' ? 'Warehouse A' : 'Finished Goods')));
    $reorderRaw = $input['reorder_level'] ?? 0;
    $priceRaw = $input['price'] ?? null;
    $purchasePriceRaw = $input['purchase_price'] ?? null;
    $stockRaw = $input['stock_qty'] ?? null;
    $price = is_numeric($priceRaw) ? (float) $priceRaw : -1;
    $purchasePrice = is_numeric($purchasePriceRaw) ? (float) $purchasePriceRaw : -1;
    $stock = is_numeric($stockRaw) ? (float) $stockRaw : -1;
    $reorder = is_numeric($reorderRaw) ? (float) $reorderRaw : 0.0;

    if (!in_array($productKind, ['raw', 'finished', 'packaging'], true)) {
        throw new InvalidArgumentException('Choose a valid product type');
    }
    if ($location === '' || strlen($location) > 80) {
        $location = 'Finished Goods';
    }
    if (!is_finite($reorder) || $reorder < 0 || $reorder > 9999999999.99) {
        throw new InvalidArgumentException('Reorder level must be non-negative');
    }

    if ($name === '' || strlen($name) > 150 || $sku === '' || strlen($sku) > 50) {
        throw new InvalidArgumentException('Product name and unique SKU/barcode are required');
    }
    if ($unit === '' || strlen($unit) > 50 || strlen($batch) > 50) {
        throw new InvalidArgumentException('Unit and batch fields are invalid');
    }
    if (!is_finite($price) || $price < 0 || $price > 9999999999.99
        || abs($price * 100 - round($price * 100)) > 0.000001) {
        throw new InvalidArgumentException('Sale price must be non-negative with up to 2 decimal places');
    }
    if (!is_finite($purchasePrice) || $purchasePrice < 0 || $purchasePrice > 9999999999.99
        || abs($purchasePrice * 100 - round($purchasePrice * 100)) > 0.000001) {
        throw new InvalidArgumentException('Purchase price must be non-negative with up to 2 decimal places');
    }
    if (!is_finite($stock) || $stock < 0 || $stock > 9999999999.99
        || abs($stock * 100 - round($stock * 100)) > 0.000001) {
        throw new InvalidArgumentException('Stock must be non-negative with up to 2 decimal places');
    }

    $categoryId = null;
    if ($category !== '' && $category !== null) {
        $categoryId = filter_var($category, FILTER_VALIDATE_INT);
        if (!$categoryId || $categoryId < 1) {
            throw new InvalidArgumentException('Choose a valid category');
        }
        $check = db()->prepare('SELECT id FROM categories WHERE id = ?');
        $check->execute([$categoryId]);
        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException('Selected category does not exist');
        }
    }

    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = db()->prepare(
            'UPDATE products SET category_id = ?, product_kind = ?, sku_barcode = ?, name = ?, unit = ?,
             price = ?, purchase_price = ?, batch_number = ?, stock_qty = ?, location = ?, reorder_level = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $categoryId,
            $productKind,
            $sku,
            $name,
            $unit,
            number_format($price, 2, '.', ''),
            number_format($purchasePrice, 2, '.', ''),
            $batch ?: null,
            number_format($stock, 2, '.', ''),
            $location,
            number_format($reorder, 2, '.', ''),
            $id,
        ]);
        if ($stmt->rowCount() === 0) {
            $check = db()->prepare('SELECT id FROM products WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Product was not found');
            }
        }
        $productId = $id;
    } else {
        $stmt = db()->prepare(
            'INSERT INTO products
             (category_id, product_kind, sku_barcode, name, unit, price, purchase_price, batch_number, stock_qty, location, reorder_level)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $categoryId,
            $productKind,
            $sku,
            $name,
            $unit,
            number_format($price, 2, '.', ''),
            number_format($purchasePrice, 2, '.', ''),
            $batch ?: null,
            number_format($stock, 2, '.', ''),
            $location,
            number_format($reorder, 2, '.', ''),
        ]);
        $productId = (int) db()->lastInsertId();
    }

    echo json_encode(['success' => true, 'data' => ['id' => $productId]]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'This SKU/barcode is already in use']);
    } else {
        error_log('Product save failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to save product']);
    }
} catch (Throwable $e) {
    error_log('Product save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save product']);
}
