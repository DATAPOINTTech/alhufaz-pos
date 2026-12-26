<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('payments.collect');
pos_require_module(db(), 'pos');
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid payment details');
    }
    $saleId = filter_var($input['sale_id'] ?? null, FILTER_VALIDATE_INT);
    $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
    $amountRaw = $input['amount'] ?? null;
    $amount = is_numeric($amountRaw) ? (float) $amountRaw : 0;
    $rawMethod = $input['payment_method'] ?? '';
    $rawReference = $input['reference'] ?? '';
    $rawNotes = $input['notes'] ?? '';
    if (!is_string($rawMethod) || !is_string($rawReference) || !is_string($rawNotes)) {
        throw new InvalidArgumentException('Payment details must be text');
    }
    $method = trim($rawMethod);
    $reference = trim($rawReference);
    $notes = trim($rawNotes);

    if (!$saleId || $saleId < 1 || !$accountId || $accountId < 1) {
        throw new InvalidArgumentException('Choose a sale and receiving account');
    }
    if (!is_finite($amount) || $amount <= 0 || $amount > 9999999999.99
        || abs($amount * 100 - round($amount * 100)) > 0.000001) {
        throw new InvalidArgumentException('Payment must be positive with up to 2 decimal places');
    }
    if (!in_array($method, ['Cash', 'Card', 'Mobile Money', 'Bank Transfer'], true)) {
        throw new InvalidArgumentException('Choose a valid payment method');
    }
    if (strlen($reference) > 120 || strlen($notes) > 500) {
        throw new InvalidArgumentException('Payment reference or notes are too long');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $saleStmt = $pdo->prepare(
        'SELECT id, customer_id, total_amount, COALESCE(returned_amount, 0) AS returned_amount, paid_amount, status
         FROM sales WHERE id = ? FOR UPDATE'
    );
    $saleStmt->execute([$saleId]);
    $sale = $saleStmt->fetch();
    if (!$sale || $sale['status'] === 'Quotation' || $sale['status'] === 'Draft' || $sale['status'] === 'Returned') {
        throw new InvalidArgumentException('This sale cannot receive a payment');
    }

    $netTotal = round(max(0.0, (float) $sale['total_amount'] - (float) $sale['returned_amount']), 2);
    $remaining = round($netTotal - (float) $sale['paid_amount'], 2);
    if ($remaining <= 0) {
        throw new InvalidArgumentException('This sale has no outstanding balance');
    }
    if ($amount > $remaining && $method !== 'Cash') {
        throw new InvalidArgumentException('Only cash payments can include change');
    }
    $changeAmount = round(max(0, $amount - $remaining), 2);
    $appliedAmount = min($amount, $remaining);

    $accountStmt = $pdo->prepare(
        'SELECT id FROM cash_accounts WHERE id = ? AND account_type = ? AND active = 1 FOR UPDATE'
    );
    $accountTypes = [
        'Cash' => 'Cash',
        'Card' => 'Card',
        'Mobile Money' => 'Mobile Money',
        'Bank Transfer' => 'Bank',
    ];
    $accountStmt->execute([$accountId, $accountTypes[$method]]);
    if (!$accountStmt->fetchColumn()) {
        throw new InvalidArgumentException('Receiving account is unavailable');
    }

    $user = pos_current_user();
    $paymentStmt = $pdo->prepare(
        'INSERT INTO payments
         (sale_id, customer_id, cash_account_id, amount, tendered_amount, change_amount,
          payment_method, reference, notes, received_at, received_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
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
        $notes ?: null,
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
        'Payment for ' . $saleId,
        $reference ?: null,
        (int) $user['id'],
    ]);

    $newPaid = round((float) $sale['paid_amount'] + $appliedAmount, 2);
    $newStatus = $newPaid + 0.000001 >= $netTotal ? 'Completed' : 'Pending';
    $update = $pdo->prepare(
        'UPDATE sales SET paid_amount = ?, status = ?, cash_account_id = ?, payment_method = ?
         WHERE id = ?'
    );
    $update->execute([
        number_format($newPaid, 2, '.', ''),
        $newStatus,
        $accountId,
        $method,
        $saleId,
    ]);
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'data' => [
            'paid_amount' => $newPaid,
            'outstanding_amount' => round(max(0.0, $netTotal - $newPaid), 2),
            'change_amount' => $changeAmount,
            'status' => $newStatus,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment collection failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to collect payment']);
}
