<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
pos_require_permission('sales.view');
pos_require_module(db(), 'pos');

$saleId = filter_var($_GET['sale_id'] ?? null, FILTER_VALIDATE_INT);
if (!$saleId || $saleId < 1) {
    http_response_code(400);
    exit('Invalid sale');
}

try {
    $pdo = db();
    $saleStmt = $pdo->prepare(
        'SELECT s.*, c.name AS customer_name, c.phone AS customer_phone,
                c.email AS customer_email, c.address AS customer_address
         FROM sales s
         JOIN customers c ON c.id = s.customer_id
         WHERE s.id = ?'
    );
    $saleStmt->execute([$saleId]);
    $sale = $saleStmt->fetch();
    if (!$sale) {
        http_response_code(404);
        exit('Receipt not found');
    }

    $itemStmt = $pdo->prepare(
        'SELECT p.name, p.sku_barcode, si.quantity, si.unit, si.unit_price,
                si.batch_number, si.subtotal
         FROM sale_items si
         JOIN products p ON p.id = si.product_id
         WHERE si.sale_id = ? ORDER BY si.id'
    );
    $itemStmt->execute([$saleId]);
    $items = $itemStmt->fetchAll();
    $paymentsStmt = $pdo->prepare(
        'SELECT amount, tendered_amount, change_amount, payment_method, reference, received_at
         FROM payments WHERE sale_id = ? ORDER BY id'
    );
    $paymentsStmt->execute([$saleId]);
    $payments = $paymentsStmt->fetchAll();
    $returnedAmount = (float) ($sale['returned_amount'] ?? 0);
    $netDue = max(0.0, (float) $sale['total_amount'] - $returnedAmount);
    $settings = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll() as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (Throwable $e) {
    error_log('Receipt load failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load receipt');
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float $amount): string
{
    return number_format($amount, 2);
}

$discountLabel = $sale['discount_type'] === 'percentage'
    ? money((float) $sale['discount_val']) . '%'
    : money((float) $sale['discount_val']);
$companyName = (string) ($settings['company_name'] ?? 'USMAN AGRO PROCESSING');
$printerWidth = in_array($settings['printer_width'] ?? '80', ['58', '80'], true)
    ? $settings['printer_width']
    : '80';
$receiptTitle = $sale['status'] === 'Quotation' ? 'Sales quotation' : 'Sales receipt';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($receiptTitle) ?> <?= h((string) $sale['invoice_no']) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { width: <?= h($printerWidth) ?>mm; margin: 0 auto; padding: 3mm; color: #111; font: 11px/1.35 Arial, sans-serif; }
    .center { text-align: center; }
    h1 { margin: 3px 0; font-size: 19px; }
    .muted { color: #444; }
    .rule { border: 0; border-top: 1px dashed #555; margin: 8px 0; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 4px 0; text-align: left; vertical-align: top; }
    th:last-child, td:last-child { text-align: right; }
    .item-name { font-weight: 700; }
    .item-detail { font-size: 10px; }
    .totals td { padding: 3px 0; }
    .grand td { border-top: 1px dashed #555; padding-top: 7px; font-size: 14px; font-weight: 700; }
    .notes { white-space: pre-wrap; overflow-wrap: anywhere; }
    @media print {
      @page { size: <?= h($printerWidth) ?>mm auto; margin: 0; }
      body { width: <?= h($printerWidth) ?>mm; padding: 3mm; }
    }
  </style>
</head>
<body onload="window.print()">
  <header class="center">
    <h1><?= h($companyName) ?></h1>
    <div><?= h($receiptTitle) ?></div>
    <?php if (!empty($settings['receipt_address'])): ?><div class="muted"><?= h($settings['receipt_address']) ?></div><?php endif; ?>
    <?php if (!empty($settings['receipt_phone'])): ?><div class="muted"><?= h($settings['receipt_phone']) ?></div><?php endif; ?>
  </header>
  <hr class="rule">
  <div>Invoice: <strong><?= h((string) $sale['invoice_no']) ?></strong></div>
  <div>Date: <?= h((string) $sale['sale_date']) ?></div>
  <div>Customer: <?= h((string) $sale['customer_name']) ?></div>
  <?php if (!empty($sale['customer_phone'])): ?>
    <div>Phone: <?= h((string) $sale['customer_phone']) ?></div>
  <?php endif; ?>
  <hr class="rule">
  <table>
    <thead><tr><th>Product</th><th>Amount</th></tr></thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td>
            <div class="item-name"><?= h((string) $item['name']) ?></div>
            <div class="item-detail"><?= h((string) $item['sku_barcode']) ?> · Batch <?= h((string) ($item['batch_number'] ?? '—')) ?></div>
            <div class="item-detail"><?= money((float) $item['quantity']) ?> <?= h((string) $item['unit']) ?> × <?= money((float) $item['unit_price']) ?></div>
          </td>
          <td><?= money((float) $item['subtotal']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <hr class="rule">
  <table class="totals">
    <tr><td>Subtotal</td><td><?= money((float) $sale['subtotal']) ?></td></tr>
    <tr><td>Discount (<?= h($discountLabel) ?>)</td><td>− <?= money((float) $sale['discount_amount']) ?></td></tr>
    <tr><td>Additional charges</td><td><?= money((float) $sale['additional_charges']) ?></td></tr>
    <tr class="grand"><td>Total due</td><td><?= money((float) $sale['total_amount']) ?></td></tr>
    <?php if ($returnedAmount > 0): ?>
      <tr><td>Returned credit</td><td>− <?= money($returnedAmount) ?></td></tr>
      <tr><td>Net payable</td><td><?= money($netDue) ?></td></tr>
    <?php endif; ?>
    <tr><td>Received to date</td><td><?= money((float) $sale['paid_amount']) ?></td></tr>
    <tr><td>Balance due</td><td><?= money(max(0, $netDue - (float) $sale['paid_amount'])) ?></td></tr>
    <?php if ((float) $sale['paid_amount'] > (float) $sale['total_amount']): ?>
      <tr><td>Change</td><td><?= money((float) $sale['paid_amount'] - (float) $sale['total_amount']) ?></td></tr>
    <?php endif; ?>
  </table>
  <?php if ($payments): ?>
    <hr class="rule">
    <div><strong>Payments received</strong></div>
    <?php foreach ($payments as $payment): ?>
      <div><?= h((string) $payment['received_at']) ?> · <?= h((string) $payment['payment_method']) ?> · Applied <?= money((float) $payment['amount']) ?><?= (float) $payment['change_amount'] > 0 ? ' · Tendered ' . money((float) $payment['tendered_amount']) . ' · Change ' . money((float) $payment['change_amount']) : '' ?><?= $payment['reference'] ? ' · ' . h((string) $payment['reference']) : '' ?></div>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php if (!empty($sale['notes'])): ?>
    <hr class="rule">
    <div class="notes">Note: <?= h((string) $sale['notes']) ?></div>
  <?php endif; ?>
  <hr class="rule">
  <p class="center"><?= h((string) ($settings['receipt_footer'] ?? 'Thank you for your business.')) ?></p>
</body>
</html>
