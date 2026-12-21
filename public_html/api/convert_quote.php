<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('quotations.manage');
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid quotation conversion details');
    }
    $saleId = filter_var($input['sale_id'] ?? null, FILTER_VALIDATE_INT);
    $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
    $amountRaw = $input['paid_amount'] ?? 0;
    $amount = is_numeric($amountRaw) ? (float) $amountRaw : -1;
    $rawMethod = $input['payment_method'] ?? 'Cash';
    $rawReference = $input['reference'] ?? '';
    if (!is_string($rawMethod) || !is_string($rawReference)) {
        throw new InvalidArgumentException('Payment details are invalid');
    }
    $method = trim($rawMethod);
    $reference = trim($rawReference);

    if (!$saleId || $saleId < 1 || !is_finite($amount) || $amount < 0
        || $amount > 9999999999.99 || abs($amount * 100 - round($amount * 100)) > 0.000001) {
        throw new InvalidArgumentException('Choose a valid quotation and payment amount');
    }
    if ($amount > 0 && (!$accountId || $accountId < 1)) {
        throw new InvalidArgumentException('Select the account receiving this payment');
    }
    if (!in_array($method, ['Cash', 'Card', 'Mobile Money', 'Bank Transfer'], true)
        || strlen($reference) > 120) {
        throw new InvalidArgumentException('Payment details are invalid');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $saleStmt = $pdo->prepare(
        'SELECT id, invoice_no, customer_id, total_amount, status
         FROM sales WHERE id = ? FOR UPDATE'
    );
    $saleStmt->execute([$saleId]);
    $sale = $saleStmt->fetch();
    if (!$sale || $sale['status'] !== 'Quotation') {
        throw new InvalidArgumentException('Quotation was not found or has already been converted');
    }
    if ($amount > (float) $sale['total_amount']) {
        if ($method !== 'Cash') {
            throw new InvalidArgumentException('Only cash payments can include change');
        }
    }
    $changeAmount = round(max(0, $amount - (float) $sale['total_amount']), 2);
    $appliedAmount = min($amount, (float) $sale['total_amount']);
    if ($amount > 0 && $appliedAmount <= 0) {
        throw new InvalidArgumentException('A zero-balance quotation cannot accept payment');
    }

    if ($amount > 0) {
        $accountTypes = [
            'Cash' => 'Cash',
            'Card' => 'Card',
            'Mobile Money' => 'Mobile Money',
            'Bank Transfer' => 'Bank',
        ];
        $accountStmt = $pdo->prepare(
            'SELECT id FROM cash_accounts
             WHERE id = ? AND account_type = ? AND active = 1 FOR UPDATE'
        );
        $accountStmt->execute([$accountId, $accountTypes[$method]]);
        if (!$accountStmt->fetchColumn()) {
            throw new InvalidArgumentException('Receiving account is unavailable');
        }
    }

    $itemStmt = $pdo->prepare(
        'SELECT product_id, quantity FROM sale_items WHERE sale_id = ? ORDER BY product_id'
    );
    $itemStmt->execute([$saleId]);
    $items = $itemStmt->fetchAll();
    $productStmt = $pdo->prepare('SELECT name, stock_qty FROM products WHERE id = ? FOR UPDATE');
    $stockStmt = $pdo->prepare(
        'UPDATE products SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?'
    );
    foreach ($items as $item) {
        $productStmt->execute([$item['product_id']]);
        $product = $productStmt->fetch();
        if (!$product || (float) $product['stock_qty'] + 0.000001 < (float) $item['quantity']) {
            throw new RuntimeException('Insufficient stock for ' . ($product['name'] ?? 'a quoted product'));
        }
        $stockStmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
        if ($stockStmt->rowCount() !== 1) {
            throw new RuntimeException('Stock changed during conversion. Please try again.');
        }
    }

    $user = pos_current_user();
    if ($amount > 0) {
        $paymentStmt = $pdo->prepare(
            'INSERT INTO payments
             (sale_id, customer_id, cash_account_id, amount, tendered_amount, change_amount,
              payment_method, reference, received_at, received_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
        );
        $paymentStmt->execute([
            $saleId,
            $sale['customer_id'],
            $accountId,
            number_format($appliedAmount, 2, '.', ''),
            number_format($amount, 2, '.', ''),
            number_format($changeAmount, 2, '.', ''),
            $method,
            $reference ?: null,
            (int) $user['id'],
        ]);
        $paymentId = (int) $pdo->lastInsertId();
        $transactionStmt = $pdo->prepare(
            'INSERT INTO account_transactions
             (cash_account_id, payment_id, transaction_date, direction, amount,
              description, reference, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $transactionStmt->execute([
            $accountId,
            $paymentId,
            date('Y-m-d'),
            'credit',
            number_format($appliedAmount, 2, '.', ''),
            'Quotation converted ' . $sale['invoice_no'],
            $reference ?: $sale['invoice_no'],
            (int) $user['id'],
        ]);
    }

    $total = (float) $sale['total_amount'];
    $status = $appliedAmount + 0.000001 >= $total ? 'Completed' : 'Pending';
    $update = $pdo->prepare(
        'UPDATE sales SET status = ?, paid_amount = ?, cash_account_id = ?, payment_method = ?
         WHERE id = ?'
    );
    $update->execute([
        $status,
        number_format($appliedAmount, 2, '.', ''),
        $amount > 0 ? $accountId : null,
        $method,
        $saleId,
    ]);
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'data' => [
            'sale_id' => $saleId,
            'status' => $status,
            'paid_amount' => $appliedAmount,
            'outstanding_amount' => round($total - $appliedAmount, 2),
            'change_amount' => $changeAmount,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (RuntimeException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(409);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Quotation conversion failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to convert quotation']);
}
