<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../includes/stock.php';

final class SaleConflictException extends RuntimeException
{
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}
pos_require_permission('pos.use');
pos_require_module(db(), 'pos');
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid JSON payload');
    }

    $rawItems = $input['items'] ?? null;
    $rawDiscountType = $input['discount_type'] ?? 'percentage';
    $rawPaymentMethod = $input['payment_method'] ?? 'Cash';
    $rawNotes = $input['notes'] ?? '';
    if (!is_string($rawDiscountType) || !is_string($rawPaymentMethod) || !is_string($rawNotes)) {
        throw new InvalidArgumentException('Invalid sale details');
    }
    $discountType = strtolower(trim($rawDiscountType));
    $parseAmount = static function (string $key) use ($input): float {
        $rawValue = $input[$key] ?? 0;
        if (!is_numeric($rawValue)) {
            throw new InvalidArgumentException('Amounts must be valid numbers');
        }
        $value = (float) $rawValue;
        if (!is_finite($value) || $value < 0 || $value > 9999999999.99
            || abs($value * 100 - round($value * 100)) > 0.000001) {
            throw new InvalidArgumentException('Amounts must be non-negative with up to 2 decimal places');
        }
        return round($value, 2);
    };
    $discountValue = $parseAmount('discount_val');
    $additionalCharges = $parseAmount('additional_charges');
    $paidAmount = $parseAmount('paid_amount');
    $paymentMethod = trim($rawPaymentMethod);
    $rawCustomerId = $input['customer_id'] ?? 1;
    $customerId = filter_var($rawCustomerId, FILTER_VALIDATE_INT);
    $saleIntent = (string) ($input['status'] ?? 'Completed');
    $rawAccountId = $input['cash_account_id'] ?? null;
    $cashAccountId = ($rawAccountId === null || $rawAccountId === '')
        ? null
        : filter_var($rawAccountId, FILTER_VALIDATE_INT);
    $rawPaymentReference = $input['payment_reference'] ?? '';
    if (!is_string($rawPaymentReference)) {
        throw new InvalidArgumentException('Payment reference must be text');
    }
    $paymentReference = trim($rawPaymentReference);
    $notes = trim($rawNotes);
    $allowedMethods = ['Cash', 'Card', 'Mobile Money', 'Bank Transfer'];

    if ($saleIntent === 'Quotation') {
        pos_require_permission('quotations.manage');
    } elseif ($saleIntent === 'Completed') {
        pos_require_permission('sales.create');
    } else {
        throw new InvalidArgumentException('Choose Completed sale or Quotation');
    }
    if (!$customerId || $customerId < 1) {
        throw new InvalidArgumentException('Choose a valid customer');
    }
    if ($rawAccountId !== null && $rawAccountId !== '' && (!$cashAccountId || $cashAccountId < 1)) {
        throw new InvalidArgumentException('Choose a valid payment account');
    }
    if (!is_array($rawItems) || $rawItems === [] || count($rawItems) > 100) {
        throw new InvalidArgumentException('Add between 1 and 100 products to the cart');
    }
    if (!in_array($discountType, ['percentage', 'fixed'], true)) {
        throw new InvalidArgumentException('Choose a valid discount type');
    }
    if ($discountType === 'percentage' && $discountValue > 100) {
        throw new InvalidArgumentException('Percentage discount cannot exceed 100%');
    }
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        throw new InvalidArgumentException('Choose a valid payment method');
    }
    if (strlen($notes) > 5000) {
        throw new InvalidArgumentException('Notes are too long');
    }
    if (strlen($paymentReference) > 120) {
        throw new InvalidArgumentException('Payment reference is too long');
    }
    if ($saleIntent === 'Quotation' && $paidAmount > 0) {
        throw new InvalidArgumentException('A quotation cannot collect payment. Convert it to a sale first.');
    }
    if ($saleIntent === 'Completed' && $paidAmount > 0 && !$cashAccountId) {
        throw new InvalidArgumentException('Select the account receiving this payment');
    }

    $quantities = [];
    foreach ($rawItems as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException('Invalid cart item');
        }
        $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantityValue = $item['quantity'] ?? null;
        if (!$productId || !is_numeric($quantityValue)) {
            throw new InvalidArgumentException('Invalid product or quantity');
        }
        $quantity = (float) $quantityValue;
        if (!is_finite($quantity) || $quantity <= 0 || $quantity > 1000000
            || abs($quantity * 100 - round($quantity * 100)) > 0.000001) {
            throw new InvalidArgumentException('Quantity must be positive with up to 2 decimal places');
        }
        $quantities[(int) $productId] = ($quantities[(int) $productId] ?? 0) + $quantity;
        if ($quantities[(int) $productId] > 1000000) {
            throw new InvalidArgumentException('Quantity exceeds the allowed limit');
        }
    }
    ksort($quantities, SORT_NUMERIC);

    $pdo = db();
    $pdo->beginTransaction();
    $customerStmt = $pdo->prepare('SELECT id FROM customers WHERE id = ?');
    $customerStmt->execute([$customerId]);
    if (!$customerStmt->fetchColumn()) {
        throw new InvalidArgumentException('Customer was not found');
    }

    $productStmt = $pdo->prepare(
        'SELECT id, name, unit, price, batch_number, stock_qty
         FROM products WHERE id = ? FOR UPDATE'
    );
    $normalizedItems = [];
    $subtotal = 0.0;

    foreach ($quantities as $productId => $quantity) {
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch();
        if (!$product) {
            throw new SaleConflictException('A product in your cart no longer exists');
        }
        if ((float) $product['price'] <= 0) {
            throw new SaleConflictException('Set a sale price for ' . $product['name'] . ' before checkout');
        }
        if ($saleIntent !== 'Quotation' && (float) $product['stock_qty'] + 0.000001 < $quantity) {
            throw new SaleConflictException('Insufficient stock for ' . $product['name']);
        }

        $unitPrice = (float) $product['price'];
        $lineSubtotal = round($unitPrice * $quantity, 2);
        if (!is_finite($lineSubtotal) || $subtotal + $lineSubtotal > 9999999999.99) {
            throw new InvalidArgumentException('Sale subtotal exceeds the supported limit');
        }
        $subtotal += $lineSubtotal;
        $normalizedItems[] = [
            'product_id' => $productId,
            'name' => $product['name'],
            'quantity' => number_format($quantity, 2, '.', ''),
            'unit' => $product['unit'],
            'unit_price' => number_format($unitPrice, 2, '.', ''),
            'batch_number' => $product['batch_number'],
            'subtotal' => number_format($lineSubtotal, 2, '.', ''),
        ];
    }

    $subtotal = round($subtotal, 2);
    if ($discountType === 'percentage') {
        $discountAmount = round($subtotal * $discountValue / 100, 2);
    } else {
        if ($discountValue > $subtotal) {
            throw new InvalidArgumentException('Fixed discount cannot exceed the subtotal');
        }
        $discountAmount = round($discountValue, 2);
    }
    $discountValue = round($discountValue, 2);
    $additionalCharges = round($additionalCharges, 2);
    $totalAmount = round(max(0, $subtotal - $discountAmount + $additionalCharges), 2);
    $tenderedAmount = round($paidAmount, 2);
    if ($tenderedAmount > $totalAmount && $paymentMethod !== 'Cash') {
        throw new InvalidArgumentException('Only cash payments can include change');
    }
    if ($totalAmount === 0.0 && $tenderedAmount > 0) {
        throw new InvalidArgumentException('A zero-balance sale cannot accept payment');
    }
    $changeAmount = round(max(0, $tenderedAmount - $totalAmount), 2);
    $paidAmount = min($tenderedAmount, $totalAmount);
    if ($totalAmount > 9999999999.99) {
        throw new InvalidArgumentException('Sale total exceeds the supported limit');
    }

    $saleStatus = $saleIntent === 'Quotation'
        ? 'Quotation'
        : ($paidAmount + 0.000001 >= $totalAmount ? 'Completed' : 'Pending');
    if (strlen($paymentMethod) > 50) {
        throw new InvalidArgumentException('Payment method is too long');
    }
    if ($paidAmount > 0) {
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
        $accountStmt->execute([$cashAccountId, $accountTypes[$paymentMethod]]);
        if (!$accountStmt->fetchColumn()) {
            throw new InvalidArgumentException('Selected payment account is unavailable');
        }
    }

    $invoiceNo = 'AG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $saleStmt = $pdo->prepare(
        'INSERT INTO sales
         (invoice_no, customer_id, cash_account_id, sale_date, subtotal, discount_type, discount_val,
          discount_amount, additional_charges, total_amount, paid_amount, payment_method, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $saleStmt->execute([
        $invoiceNo,
        $customerId,
        $paidAmount > 0 ? $cashAccountId : null,
        date('Y-m-d'),
        number_format($subtotal, 2, '.', ''),
        $discountType,
        number_format($discountValue, 2, '.', ''),
        number_format($discountAmount, 2, '.', ''),
        number_format($additionalCharges, 2, '.', ''),
        number_format($totalAmount, 2, '.', ''),
        number_format($paidAmount, 2, '.', ''),
        $paymentMethod,
        $saleStatus,
        $notes ?: null,
    ]);
    $saleId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO sale_items
         (sale_id, product_id, quantity, unit, unit_price, batch_number, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $user = pos_current_user();
    $userId = $user ? (int) $user['id'] : null;

    foreach ($normalizedItems as $item) {
        $itemStmt->execute([
            $saleId,
            $item['product_id'],
            $item['quantity'],
            $item['unit'],
            $item['unit_price'],
            $item['batch_number'],
            $item['subtotal'],
        ]);
        if ($saleIntent !== 'Quotation') {
            try {
                pos_adjust_product_stock(
                    $pdo,
                    (int) $item['product_id'],
                    -(float) $item['quantity'],
                    'sale',
                    'sale',
                    $saleId,
                    'Sale ' . $invoiceNo,
                    $userId
                );
            } catch (RuntimeException $e) {
                throw new SaleConflictException('Stock changed during checkout. Please try again.');
            }
        }
    }

    if ($paidAmount > 0) {
        $paymentStmt = $pdo->prepare(
            'INSERT INTO payments
             (sale_id, customer_id, cash_account_id, amount, tendered_amount, change_amount,
              payment_method, reference, notes, received_at, received_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
        );
        $paymentStmt->execute([
            $saleId,
            $customerId,
            $cashAccountId,
            number_format($paidAmount, 2, '.', ''),
            number_format($tenderedAmount, 2, '.', ''),
            number_format($changeAmount, 2, '.', ''),
            $paymentMethod,
            $paymentReference ?: null,
            $notes ?: null,
            (int) pos_current_user()['id'],
        ]);
        $paymentId = (int) $pdo->lastInsertId();
        $transactionStmt = $pdo->prepare(
            'INSERT INTO account_transactions
             (cash_account_id, payment_id, transaction_date, direction, amount,
              description, reference, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $transactionStmt->execute([
            $cashAccountId,
            $paymentId,
            date('Y-m-d'),
            'credit',
            number_format($paidAmount, 2, '.', ''),
            'Sale ' . $invoiceNo,
            $paymentReference ?: $invoiceNo,
            (int) pos_current_user()['id'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'data' => [
            'sale_id' => $saleId,
            'invoice_no' => $invoiceNo,
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_val' => $discountValue,
            'discount_amount' => $discountAmount,
            'additional_charges' => $additionalCharges,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'outstanding_amount' => round($totalAmount - $paidAmount, 2),
            'change_amount' => $changeAmount,
            'status' => $saleStatus,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (SaleConflictException $e) {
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
    error_log('Sale save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save sale']);
}
