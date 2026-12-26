<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../includes/stock.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    pos_require_permission('sales.view');
    pos_require_module(db(), 'pos');
    $saleId = filter_var($_GET['sale_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$saleId || $saleId < 1) {
        pos_json_error(422, 'Valid sale_id is required');
    }

    try {
        $pdo = db();
        $saleStmt = $pdo->prepare(
            'SELECT s.id, s.invoice_no, s.sale_date, s.total_amount, COALESCE(s.returned_amount, 0) AS returned_amount,
                    s.paid_amount, s.status, c.name AS customer_name
             FROM sales s
             JOIN customers c ON c.id = s.customer_id
             WHERE s.id = ?'
        );
        $saleStmt->execute([$saleId]);
        $sale = $saleStmt->fetch();
        if (!$sale) {
            pos_json_error(404, 'Sale not found');
        }

        $itemsStmt = $pdo->prepare(
            'SELECT si.id AS sale_item_id, si.product_id, p.name, p.sku_barcode, si.unit,
                    si.quantity, si.unit_price, si.subtotal,
                    COALESCE((SELECT SUM(sri.quantity) FROM sale_return_items sri WHERE sri.sale_item_id = si.id), 0) AS returned_qty
             FROM sale_items si
             JOIN products p ON p.id = si.product_id
             WHERE si.sale_id = ?
             ORDER BY si.id'
        );
        $itemsStmt->execute([$saleId]);
        $items = $itemsStmt->fetchAll();

        $returnsStmt = $pdo->prepare(
            'SELECT id, return_no, return_date, total_amount, refund_amount, payment_method, reason, created_at
             FROM sale_returns
             WHERE sale_id = ?
             ORDER BY id DESC'
        );
        $returnsStmt->execute([$saleId]);

        echo json_encode([
            'success' => true,
            'data' => [
                'sale' => $sale,
                'items' => $items,
                'returns' => $returnsStmt->fetchAll(),
            ],
        ]);
        exit;
    } catch (Throwable $e) {
        error_log('Sale details failed: ' . $e->getMessage());
        pos_json_error(500, 'Unable to load sale details');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}

pos_require_permission('sales.create');
pos_require_module(db(), 'pos');
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid return payload');
    }

    $saleId = filter_var($input['sale_id'] ?? null, FILTER_VALIDATE_INT);
    $rawItems = $input['items'] ?? [];
    $refundRaw = $input['refund_amount'] ?? 0;
    $refundAmount = is_numeric($refundRaw) ? round((float) $refundRaw, 2) : -1;
    $method = trim((string) ($input['payment_method'] ?? 'Cash'));
    $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim((string) ($input['reason'] ?? ''));

    if (!$saleId || $saleId < 1) {
        throw new InvalidArgumentException('Choose a valid sale');
    }
    if (!is_array($rawItems) || $rawItems === []) {
        throw new InvalidArgumentException('Select at least one item to return');
    }
    if (!is_finite($refundAmount) || $refundAmount < 0 || $refundAmount > 9999999999.99) {
        throw new InvalidArgumentException('Refund amount must be non-negative');
    }
    if ($refundAmount > 0) {
        if (!$accountId || $accountId < 1) {
            throw new InvalidArgumentException('Select the account issuing this refund');
        }
        if (!in_array($method, ['Cash', 'Card', 'Mobile Money', 'Bank Transfer'], true)) {
            throw new InvalidArgumentException('Choose a valid refund payment method');
        }
    }
    if (strlen($reason) > 500) {
        throw new InvalidArgumentException('Return reason is too long');
    }

    $requested = [];
    foreach ($rawItems as $entry) {
        if (!is_array($entry)) {
            throw new InvalidArgumentException('Invalid return item');
        }
        $saleItemId = filter_var($entry['sale_item_id'] ?? null, FILTER_VALIDATE_INT);
        $qtyRaw = $entry['quantity'] ?? 0;
        $qty = is_numeric($qtyRaw) ? round((float) $qtyRaw, 2) : 0.0;
        if (!$saleItemId || $saleItemId < 1 || !is_finite($qty) || $qty <= 0) {
            throw new InvalidArgumentException('Return quantities must be positive');
        }
        $requested[$saleItemId] = round(($requested[$saleItemId] ?? 0.0) + $qty, 2);
    }

    $pdo = db();
    $pdo->beginTransaction();

    $saleStmt = $pdo->prepare(
        'SELECT id, invoice_no, customer_id, subtotal, discount_amount, total_amount,
                COALESCE(returned_amount, 0) AS returned_amount, paid_amount, status
         FROM sales WHERE id = ? FOR UPDATE'
    );
    $saleStmt->execute([$saleId]);
    $sale = $saleStmt->fetch();
    if (!$sale || !in_array($sale['status'], ['Completed', 'Pending'], true)) {
        throw new InvalidArgumentException('Only completed or pending sales can be returned');
    }

    $saleItemsStmt = $pdo->prepare(
        'SELECT si.id, si.product_id, si.quantity, si.unit_price,
                COALESCE((SELECT SUM(sri.quantity) FROM sale_return_items sri WHERE sri.sale_item_id = si.id), 0) AS already_returned
         FROM sale_items si WHERE si.sale_id = ? FOR UPDATE'
    );
    $saleItemsStmt->execute([$saleId]);
    $saleItemsById = [];
    foreach ($saleItemsStmt->fetchAll() as $row) {
        $saleItemsById[(int) $row['id']] = $row;
    }

    $returnTotal = 0.0;
    $normalizedLines = [];
    foreach ($requested as $saleItemId => $qty) {
        if (!isset($saleItemsById[$saleItemId])) {
            throw new InvalidArgumentException('Returned item does not belong to this sale');
        }
        $line = $saleItemsById[$saleItemId];
        $returnable = round((float) $line['quantity'] - (float) $line['already_returned'], 2);
        if ($qty > $returnable + 0.000001) {
            throw new InvalidArgumentException('Return quantity exceeds remaining returnable quantity');
        }
        $lineSub = round($qty * (float) $line['unit_price'], 2);
        $returnTotal = round($returnTotal + $lineSub, 2);
        $normalizedLines[] = [
            'sale_item_id' => $saleItemId,
            'product_id' => (int) $line['product_id'],
            'quantity' => $qty,
            'unit_price' => (float) $line['unit_price'],
            'subtotal' => $lineSub,
        ];
    }

    // Cap credit value to remaining net sale total
    $maxReturnableValue = round(max(0.0, (float) $sale['total_amount'] - (float) $sale['returned_amount']), 2);
    $returnCredit = min($returnTotal, $maxReturnableValue);
    $netAfterReturn = round(max(0.0, (float) $sale['total_amount'] - (float) $sale['returned_amount'] - $returnCredit), 2);
    $overpaid = round(max(0.0, (float) $sale['paid_amount'] - $netAfterReturn), 2);
    if ($refundAmount > $overpaid + 0.000001) {
        throw new InvalidArgumentException('Refund cannot exceed the overpaid balance of ' . number_format($overpaid, 2));
    }

    if ($refundAmount > 0) {
        $accountTypes = [
            'Cash' => 'Cash',
            'Card' => 'Card',
            'Mobile Money' => 'Mobile Money',
            'Bank Transfer' => 'Bank',
        ];
        $accStmt = $pdo->prepare(
            'SELECT id FROM cash_accounts WHERE id = ? AND account_type = ? AND active = 1 FOR UPDATE'
        );
        $accStmt->execute([$accountId, $accountTypes[$method]]);
        if (!$accStmt->fetchColumn()) {
            throw new InvalidArgumentException('Selected refund account is unavailable');
        }
    }

    $user = pos_current_user();
    $userId = $user ? (int) $user['id'] : null;
    $returnNo = 'RET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $retStmt = $pdo->prepare(
        'INSERT INTO sale_returns
         (sale_id, return_no, return_date, total_amount, refund_amount, cash_account_id, payment_method, reason, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $retStmt->execute([
        $saleId,
        $returnNo,
        date('Y-m-d'),
        number_format($returnCredit, 2, '.', ''),
        number_format($refundAmount, 2, '.', ''),
        $refundAmount > 0 ? $accountId : null,
        $refundAmount > 0 ? $method : null,
        $reason !== '' ? $reason : null,
        $userId,
    ]);
    $returnId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO sale_return_items (return_id, sale_item_id, product_id, quantity, unit_price, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($normalizedLines as $line) {
        $itemStmt->execute([
            $returnId,
            $line['sale_item_id'],
            $line['product_id'],
            number_format($line['quantity'], 2, '.', ''),
            number_format($line['unit_price'], 2, '.', ''),
            number_format($line['subtotal'], 2, '.', ''),
        ]);
        pos_adjust_product_stock(
            $pdo,
            $line['product_id'],
            $line['quantity'],
            'return',
            'sale_return',
            $returnId,
            'Return ' . $returnNo . ' for ' . $sale['invoice_no'],
            $userId
        );
    }

    if ($refundAmount > 0) {
        $txStmt = $pdo->prepare(
            'INSERT INTO account_transactions
             (cash_account_id, transaction_date, direction, amount, description, reference, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $txStmt->execute([
            $accountId,
            date('Y-m-d'),
            'debit',
            number_format($refundAmount, 2, '.', ''),
            'Refund ' . $returnNo . ' (' . $sale['invoice_no'] . ')',
            $returnNo,
            $userId,
        ]);
    }

    $newReturned = round((float) $sale['returned_amount'] + $returnCredit, 2);
    $newPaid = round(max(0.0, (float) $sale['paid_amount'] - $refundAmount), 2);
    $allReturned = ($netAfterReturn <= 0.005);
    $newStatus = $allReturned
        ? 'Returned'
        : ($newPaid + 0.005 >= $netAfterReturn ? 'Completed' : 'Pending');

    $updateSale = $pdo->prepare(
        'UPDATE sales SET returned_amount = ?, paid_amount = ?, status = ? WHERE id = ?'
    );
    $updateSale->execute([
        number_format($newReturned, 2, '.', ''),
        number_format($newPaid, 2, '.', ''),
        $newStatus,
        $saleId,
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'data' => [
            'return_id' => $returnId,
            'return_no' => $returnNo,
            'return_amount' => $returnCredit,
            'refund_amount' => $refundAmount,
            'new_status' => $newStatus,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Sale return failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process sale return');
}
