<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_permission('sales.view');
pos_require_module(db(), 'pos');

try {
    $customerId = filter_var($_GET['customer_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$customerId || $customerId < 1) {
        throw new InvalidArgumentException('Choose a valid customer');
    }

    $pdo = db();
    $custStmt = $pdo->prepare('SELECT id, name, phone, email, address, created_at FROM customers WHERE id = ?');
    $custStmt->execute([$customerId]);
    $customer = $custStmt->fetch();
    if (!$customer) {
        pos_json_error(404, 'Customer not found');
    }

    $salesStmt = $pdo->prepare(
        "SELECT id, invoice_no, sale_date, total_amount, COALESCE(returned_amount, 0) AS returned_amount,
                paid_amount, status, payment_method
         FROM sales
         WHERE customer_id = ?
         ORDER BY sale_date DESC, id DESC
         LIMIT 200"
    );
    $salesStmt->execute([$customerId]);
    $sales = $salesStmt->fetchAll();

    $paymentsStmt = $pdo->prepare(
        'SELECT p.id, p.sale_id, s.invoice_no, p.amount, p.tendered_amount, p.change_amount,
                p.payment_method, p.reference, p.received_at
         FROM payments p
         JOIN sales s ON s.id = p.sale_id
         WHERE p.customer_id = ?
         ORDER BY p.received_at DESC, p.id DESC
         LIMIT 200'
    );
    $paymentsStmt->execute([$customerId]);
    $payments = $paymentsStmt->fetchAll();

    $summary = [
        'total_billed' => 0.0,
        'total_returned' => 0.0,
        'total_paid' => 0.0,
        'balance_due' => 0.0,
        'quotation_count' => 0,
    ];
    foreach ($sales as $sale) {
        if ($sale['status'] === 'Quotation') {
            $summary['quotation_count']++;
            continue;
        }
        if ($sale['status'] === 'Draft') {
            continue;
        }
        $billed = (float) $sale['total_amount'];
        $returned = (float) $sale['returned_amount'];
        $paid = (float) $sale['paid_amount'];
        $summary['total_billed'] += $billed;
        $summary['total_returned'] += $returned;
        $summary['total_paid'] += $paid;
        $summary['balance_due'] += max(0.0, $billed - $returned - $paid);
    }

    foreach ($summary as $k => $v) {
        if (is_float($v)) {
            $summary[$k] = round($v, 2);
        }
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'customer' => $customer,
            'summary' => $summary,
            'sales' => $sales,
            'payments' => $payments,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    pos_json_error(422, $e->getMessage());
} catch (Throwable $e) {
    error_log('Customer ledger load failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to load customer ledger');
}
