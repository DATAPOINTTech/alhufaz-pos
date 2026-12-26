<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../includes/stock.php';

function po_unit_to_kg_factor(string $unit): float
{
    return match ($unit) {
        'tons' => 1000.0,
        'maund' => 40.0,
        default => 1.0,
    };
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    $user = pos_current_user();
    if (!$user) {
        pos_json_error(401, 'Please sign in to continue');
    }
    pos_require_module($pdo, 'procurement');

    if ($method === 'GET') {
        $suppliers = $pdo->query(
            "SELECT s.id, s.name, s.phone, s.email, s.address, s.materials_summary,
                    s.quality_score, s.tier_label, s.active,
                    COALESCE(SUM(CASE WHEN po.status = 'Received'
                                      THEN GREATEST(0, po.total_cost - po.paid_amount)
                                      ELSE 0 END), 0) AS payable_balance
             FROM suppliers s
             LEFT JOIN purchase_orders po ON po.supplier_id = s.id
             GROUP BY s.id, s.name, s.phone, s.email, s.address, s.materials_summary,
                      s.quality_score, s.tier_label, s.active
             ORDER BY s.active DESC, s.name ASC"
        )->fetchAll();

        $rawMaterials = $pdo->query(
            "SELECT id, name, sku_barcode, unit, purchase_price, stock_qty, location
             FROM products
             WHERE COALESCE(active, 1) = 1 AND COALESCE(product_kind, 'finished') = 'raw'
             ORDER BY name ASC"
        )->fetchAll();

        $orders = $pdo->query(
            "SELECT po.id, po.po_number, po.supplier_id, s.name AS supplier_name,
                    po.raw_product_id, p.name AS material_name, p.sku_barcode,
                    po.quantity, po.received_qty, po.weighbridge_ref, po.arrival_moisture,
                    po.unit, po.unit_cost, po.total_cost, po.paid_amount,
                    CASE WHEN po.status = 'Received'
                         THEN GREATEST(0, po.total_cost - po.paid_amount)
                         ELSE 0 END AS balance_due,
                    po.expected_date, po.status, po.notes, po.received_at, po.created_at
             FROM purchase_orders po
             JOIN suppliers s ON s.id = po.supplier_id
             JOIN products p ON p.id = po.raw_product_id
             ORDER BY po.id DESC
             LIMIT 200"
        )->fetchAll();

        $openOrders = array_filter($orders, static fn($o) => in_array($o['status'], ['Ordered', 'In transit'], true));
        $incomingKg = 0.0;
        $openSuppliers = [];
        foreach ($openOrders as $o) {
            $incomingKg += ((float) $o['quantity']) * po_unit_to_kg_factor((string) $o['unit']);
            $openSuppliers[$o['supplier_id']] = true;
        }

        $monthStart = date('Y-m-01') . ' 00:00:00';
        $monthSpendStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total_cost), 0)
             FROM purchase_orders
             WHERE status = 'Received' AND received_at >= ?"
        );
        $monthSpendStmt->execute([$monthStart]);
        $monthSpend = (float) $monthSpendStmt->fetchColumn();

        $totalPayables = (float) $pdo->query(
            "SELECT COALESCE(SUM(GREATEST(0, total_cost - paid_amount)), 0)
             FROM purchase_orders WHERE status = 'Received'"
        )->fetchColumn();

        $activeSuppliers = array_filter($suppliers, static fn($s) => (int) $s['active'] === 1);
        $avgQuality = count($activeSuppliers)
            ? round(array_sum(array_map(static fn($s) => (float) $s['quality_score'], $activeSuppliers)) / count($activeSuppliers), 1)
            : 0.0;

        echo json_encode([
            'success' => true,
            'data' => [
                'suppliers' => $suppliers,
                'raw_materials' => $rawMaterials,
                'orders' => $orders,
                'kpis' => [
                    'open_count' => count($openOrders),
                    'incoming_tons' => round($incomingKg / 1000.0, 2),
                    'supplier_count' => count($openSuppliers),
                    'month_spend_pkr' => round($monthSpend, 2),
                    'total_payables_pkr' => round($totalPayables, 2),
                    'avg_quality_score' => $avgQuality,
                ],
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
        throw new InvalidArgumentException('Invalid procurement payload');
    }
    $action = (string) ($input['action'] ?? '');

    if ($action === 'create_supplier' || $action === 'update_supplier') {
        $name = trim((string) ($input['name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $materials = trim((string) ($input['materials_summary'] ?? ''));
        $tier = in_array(($input['tier_label'] ?? ''), ['Preferred', 'Approved'], true)
            ? (string) $input['tier_label']
            : 'Approved';
        if ($name === '' || strlen($name) > 150) {
            throw new InvalidArgumentException('Supplier name is required');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid supplier email');
        }

        if ($action === 'update_supplier') {
            $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Choose a supplier to update');
            }
            $stmt = $pdo->prepare(
                'UPDATE suppliers
                 SET name = ?, phone = ?, email = ?, address = ?, materials_summary = ?, tier_label = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $phone ?: null,
                $email ?: null,
                $address ? substr($address, 0, 255) : null,
                $materials ? substr($materials, 0, 200) : null,
                $tier,
                $id,
            ]);
            echo json_encode(['success' => true, 'data' => ['id' => $id]]);
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO suppliers (name, phone, email, address, materials_summary, tier_label)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $phone ?: null,
            $email ?: null,
            $address ? substr($address, 0, 255) : null,
            $materials ? substr($materials, 0, 200) : null,
            $tier,
        ]);
        echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId()]]);
        exit;
    }

    if ($action === 'set_supplier_active') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $input['active'] ?? null;
        if (!$id || !is_bool($active)) {
            throw new InvalidArgumentException('Choose a supplier and valid state');
        }
        $pdo->prepare('UPDATE suppliers SET active = ? WHERE id = ?')->execute([$active ? 1 : 0, $id]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'create_po') {
        $supplierId = filter_var($input['supplier_id'] ?? null, FILTER_VALIDATE_INT);
        $productId = filter_var($input['raw_product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = is_numeric($input['quantity'] ?? null) ? round((float) $input['quantity'], 2) : 0.0;
        $unit = strtolower(trim((string) ($input['unit'] ?? 'kg')));
        $unitCost = is_numeric($input['unit_cost'] ?? 0) ? round((float) $input['unit_cost'], 2) : 0.0;
        $expectedDate = trim((string) ($input['expected_date'] ?? date('Y-m-d')));
        $notes = trim((string) ($input['notes'] ?? ''));

        if (!$supplierId || !$productId || !is_finite($qty) || $qty <= 0) {
            throw new InvalidArgumentException('Choose supplier, raw material, and positive quantity');
        }
        if (!in_array($unit, ['kg', 'tons', 'maund'], true)) {
            throw new InvalidArgumentException('Unit must be kg, maund, or tons');
        }
        if ($unitCost < 0 || !is_finite($unitCost)) {
            throw new InvalidArgumentException('Unit cost must be non-negative');
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $expectedDate);
        if (!$parsed || $parsed->format('Y-m-d') !== $expectedDate) {
            throw new InvalidArgumentException('Use YYYY-MM-DD expected date');
        }

        $supCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id = ? AND active = 1');
        $supCheck->execute([$supplierId]);
        if (!$supCheck->fetchColumn()) {
            throw new InvalidArgumentException('Selected supplier is inactive or missing');
        }

        $totalCost = round($qty * $unitCost, 2);
        $poNo = 'PO-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $stmt = $pdo->prepare(
            'INSERT INTO purchase_orders
             (po_number, supplier_id, raw_product_id, quantity, unit, unit_cost, total_cost, expected_date, status, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $poNo,
            $supplierId,
            $productId,
            number_format($qty, 2, '.', ''),
            $unit,
            number_format($unitCost, 2, '.', ''),
            number_format($totalCost, 2, '.', ''),
            $expectedDate,
            'Ordered',
            $notes !== '' ? substr($notes, 0, 500) : null,
            (int) $user['id'],
        ]);
        echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId(), 'po_number' => $poNo]]);
        exit;
    }

    $poId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$poId || $poId < 1) {
        throw new InvalidArgumentException('Valid purchase order id is required');
    }

    if ($action === 'mark_in_transit') {
        $stmt = $pdo->prepare("UPDATE purchase_orders SET status = 'In transit' WHERE id = ? AND status = 'Ordered'");
        $stmt->execute([$poId]);
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('Only Ordered POs can be marked in transit');
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'cancel_po') {
        $stmt = $pdo->prepare(
            "UPDATE purchase_orders SET status = 'Cancelled' WHERE id = ? AND status IN ('Ordered', 'In transit')"
        );
        $stmt->execute([$poId]);
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('Only Ordered or In-transit POs can be cancelled');
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'receive') {
        $paidAmount = is_numeric($input['paid_amount'] ?? 0) ? round((float) $input['paid_amount'], 2) : 0.0;
        $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
        $weighbridgeRef = trim((string) ($input['weighbridge_ref'] ?? ''));
        $moistureRaw = $input['arrival_moisture'] ?? '';
        $arrivalMoisture = ($moistureRaw !== '' && $moistureRaw !== null && is_numeric($moistureRaw))
            ? round((float) $moistureRaw, 2)
            : null;

        if ($paidAmount < 0 || !is_finite($paidAmount)) {
            throw new InvalidArgumentException('Paid amount must be non-negative');
        }
        if ($paidAmount > 0 && (!$accountId || $accountId < 1)) {
            throw new InvalidArgumentException('Select a payment account for supplier payment');
        }
        if ($arrivalMoisture !== null && (!is_finite($arrivalMoisture) || $arrivalMoisture < 0 || $arrivalMoisture > 100)) {
            throw new InvalidArgumentException('Arrival moisture must be between 0% and 100%');
        }
        if (strlen($weighbridgeRef) > 120) {
            throw new InvalidArgumentException('Weighbridge reference is too long');
        }

        $pdo->beginTransaction();
        $poStmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE');
        $poStmt->execute([$poId]);
        $po = $poStmt->fetch();
        if (!$po || !in_array($po['status'], ['Ordered', 'In transit'], true)) {
            throw new InvalidArgumentException('Purchase order is unavailable for receipt');
        }

        $receivedQty = (isset($input['received_qty']) && $input['received_qty'] !== '' && is_numeric($input['received_qty']))
            ? round((float) $input['received_qty'], 2)
            : (float) $po['quantity'];
        if (!is_finite($receivedQty) || $receivedQty <= 0) {
            throw new InvalidArgumentException('Actual received quantity must be positive');
        }

        $unitCost = (isset($input['unit_cost']) && $input['unit_cost'] !== '' && is_numeric($input['unit_cost']))
            ? round((float) $input['unit_cost'], 2)
            : (float) $po['unit_cost'];
        if (!is_finite($unitCost) || $unitCost < 0) {
            throw new InvalidArgumentException('Unit cost must be non-negative');
        }

        $totalCost = round($receivedQty * $unitCost, 2);
        if ($totalCost > 0 && $paidAmount > $totalCost + 0.005) {
            throw new InvalidArgumentException('Initial payment cannot exceed total received cost');
        }

        $factor = po_unit_to_kg_factor((string) $po['unit']);
        $stockDelta = round($receivedQty * $factor, 2);

        pos_adjust_product_stock(
            $pdo,
            (int) $po['raw_product_id'],
            $stockDelta,
            'purchase_receipt',
            'purchase_order',
            $poId,
            'GRN ' . $po['po_number'] . ($weighbridgeRef !== '' ? " ({$weighbridgeRef})" : ''),
            (int) $user['id']
        );

        if ($unitCost > 0) {
            $perKgCost = $unitCost / $factor;
            $pdo->prepare('UPDATE products SET purchase_price = ? WHERE id = ?')
                ->execute([number_format($perKgCost, 2, '.', ''), (int) $po['raw_product_id']]);
        }

        if ($paidAmount > 0) {
            $accStmt = $pdo->prepare('SELECT id FROM cash_accounts WHERE id = ? AND active = 1 FOR UPDATE');
            $accStmt->execute([$accountId]);
            if (!$accStmt->fetchColumn()) {
                throw new InvalidArgumentException('Selected payment account is inactive or missing');
            }
            $pdo->prepare(
                'INSERT INTO supplier_payments
                 (purchase_order_id, supplier_id, cash_account_id, amount, reference, notes, paid_at, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)'
            )->execute([
                $poId,
                (int) $po['supplier_id'],
                $accountId,
                number_format($paidAmount, 2, '.', ''),
                $weighbridgeRef !== '' ? $weighbridgeRef : $po['po_number'],
                'Payment on GRN ' . $po['po_number'],
                (int) $user['id'],
            ]);
            $pdo->prepare(
                'INSERT INTO account_transactions
                 (cash_account_id, transaction_date, direction, amount, description, reference, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $accountId,
                date('Y-m-d'),
                'debit',
                number_format($paidAmount, 2, '.', ''),
                'Supplier payment ' . $po['po_number'],
                $weighbridgeRef !== '' ? $weighbridgeRef : $po['po_number'],
                (int) $user['id'],
            ]);
        }

        $pdo->prepare(
            "UPDATE purchase_orders
             SET status = 'Received',
                 received_qty = ?,
                 weighbridge_ref = ?,
                 arrival_moisture = ?,
                 unit_cost = ?,
                 total_cost = ?,
                 paid_amount = ?,
                 cash_account_id = ?,
                 received_at = NOW()
             WHERE id = ?"
        )->execute([
            number_format($receivedQty, 2, '.', ''),
            $weighbridgeRef !== '' ? $weighbridgeRef : null,
            $arrivalMoisture !== null ? number_format($arrivalMoisture, 2, '.', '') : null,
            number_format($unitCost, 2, '.', ''),
            number_format($totalCost, 2, '.', ''),
            number_format($paidAmount, 2, '.', ''),
            $paidAmount > 0 ? $accountId : null,
            $poId,
        ]);
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'data' => [
                'received_kg' => $stockDelta,
                'total_cost' => $totalCost,
                'balance_due' => round(max(0.0, $totalCost - $paidAmount), 2),
            ],
        ]);
        exit;
    }

    if ($action === 'pay_supplier') {
        $amount = is_numeric($input['amount'] ?? null) ? round((float) $input['amount'], 2) : 0.0;
        $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
        $reference = trim((string) ($input['reference'] ?? ''));

        if (!is_finite($amount) || $amount <= 0) {
            throw new InvalidArgumentException('Enter a positive payment amount');
        }
        if (!$accountId || $accountId < 1) {
            throw new InvalidArgumentException('Select the account paying the supplier');
        }
        if (strlen($reference) > 120) {
            throw new InvalidArgumentException('Payment reference is too long');
        }

        $pdo->beginTransaction();
        $poStmt = $pdo->prepare('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE');
        $poStmt->execute([$poId]);
        $po = $poStmt->fetch();
        if (!$po || $po['status'] !== 'Received') {
            throw new InvalidArgumentException('Payments can only be recorded on received purchase orders');
        }

        $remaining = round((float) $po['total_cost'] - (float) $po['paid_amount'], 2);
        if ($remaining <= 0) {
            throw new InvalidArgumentException('This purchase order has no remaining balance');
        }
        if ($amount > $remaining + 0.005) {
            throw new InvalidArgumentException('Payment cannot exceed payable balance of ' . number_format($remaining, 2));
        }

        $accStmt = $pdo->prepare('SELECT id FROM cash_accounts WHERE id = ? AND active = 1 FOR UPDATE');
        $accStmt->execute([$accountId]);
        if (!$accStmt->fetchColumn()) {
            throw new InvalidArgumentException('Selected payment account is inactive or missing');
        }

        $pdo->prepare(
            'INSERT INTO supplier_payments
             (purchase_order_id, supplier_id, cash_account_id, amount, reference, notes, paid_at, created_by)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)'
        )->execute([
            $poId,
            (int) $po['supplier_id'],
            $accountId,
            number_format($amount, 2, '.', ''),
            $reference !== '' ? $reference : $po['po_number'],
            'Balance payment for ' . $po['po_number'],
            (int) $user['id'],
        ]);

        $pdo->prepare(
            'INSERT INTO account_transactions
             (cash_account_id, transaction_date, direction, amount, description, reference, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $accountId,
            date('Y-m-d'),
            'debit',
            number_format($amount, 2, '.', ''),
            'Supplier payment ' . $po['po_number'],
            $reference !== '' ? $reference : $po['po_number'],
            (int) $user['id'],
        ]);

        $newPaid = round((float) $po['paid_amount'] + $amount, 2);
        $pdo->prepare('UPDATE purchase_orders SET paid_amount = ? WHERE id = ?')
            ->execute([number_format($newPaid, 2, '.', ''), $poId]);
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'data' => [
                'paid_amount' => $newPaid,
                'balance_due' => round(max(0.0, (float) $po['total_cost'] - $newPaid), 2),
            ],
        ]);
        exit;
    }

    throw new InvalidArgumentException('Unknown procurement action');
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        pos_json_error(409, 'Duplicate supplier or PO record');
    }
    error_log('Procurement API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process procurement request');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Procurement API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process procurement request');
}
