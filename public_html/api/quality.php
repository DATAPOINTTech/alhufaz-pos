<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    $user = pos_current_user();
    if (!$user) {
        pos_json_error(401, 'Please sign in to continue');
    }
    pos_require_module($pdo, 'quality');

    if ($method === 'GET') {
        $inspections = $pdo->query(
            'SELECT q.*, p.name AS product_name, b.batch_code
             FROM quality_inspections q
             JOIN products p ON p.id = q.product_id
             LEFT JOIN processing_batches b ON b.id = q.batch_id
             ORDER BY q.id DESC
             LIMIT 150'
        )->fetchAll();

        $batches = $pdo->query(
            'SELECT b.id, b.batch_code, p.name AS product_name, b.output_product_id
             FROM processing_batches b
             JOIN products p ON p.id = b.output_product_id
             ORDER BY b.id DESC LIMIT 60'
        )->fetchAll();

        $products = $pdo->query(
            'SELECT id, name, sku_barcode FROM products ORDER BY name ASC LIMIT 200'
        )->fetchAll();

        $today = date('Y-m-d');
        $todayCount = 0;
        $holdCount = 0;
        $passedCount = 0;
        foreach ($inspections as $row) {
            if ($row['inspected_date'] === $today) {
                $todayCount++;
            }
            if ($row['result'] === 'On hold') {
                $holdCount++;
            }
            if ($row['result'] === 'Passed') {
                $passedCount++;
            }
        }
        $firstPass = count($inspections) ? round(($passedCount / count($inspections)) * 100, 1) : 100.0;

        echo json_encode([
            'success' => true,
            'data' => [
                'inspections' => $inspections,
                'batches' => $batches,
                'products' => $products,
                'kpis' => [
                    'today_count' => $todayCount,
                    'first_pass_rate' => $firstPass,
                    'hold_count' => $holdCount,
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
        throw new InvalidArgumentException('Invalid quality payload');
    }
    $action = (string) ($input['action'] ?? 'create');

    if ($action === 'update_result') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $result = (string) ($input['result'] ?? '');
        if (!$id || !in_array($result, ['Passed', 'On hold', 'Rejected'], true)) {
            throw new InvalidArgumentException('Invalid inspection or result');
        }
        $stmt = $pdo->prepare('UPDATE quality_inspections SET result = ? WHERE id = ?');
        $stmt->execute([$result, $id]);
        echo json_encode(['success' => true]);
        exit;
    }

    $batchId = filter_var($input['batch_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $lotRef = trim((string) ($input['lot_reference'] ?? ''));
    $moisture = is_numeric($input['moisture_pct'] ?? null) ? round((float) $input['moisture_pct'], 2) : -1.0;
    $grade = (string) ($input['grade'] ?? 'Grade A');
    $result = (string) ($input['result'] ?? 'Passed');
    $inspector = trim((string) ($input['inspector_name'] ?? $user['display_name']));
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($batchId && !$productId) {
        $bStmt = $pdo->prepare('SELECT output_product_id, batch_code FROM processing_batches WHERE id = ?');
        $bStmt->execute([$batchId]);
        $bRow = $bStmt->fetch();
        if ($bRow) {
            $productId = (int) $bRow['output_product_id'];
            if ($lotRef === '') {
                $lotRef = (string) $bRow['batch_code'];
            }
        }
    }
    if (!$productId || $lotRef === '') {
        throw new InvalidArgumentException('Select a product/batch and lot reference');
    }
    if (!is_finite($moisture) || $moisture < 0 || $moisture > 100) {
        throw new InvalidArgumentException('Moisture must be between 0% and 100%');
    }
    if (!in_array($grade, ['Grade A', 'Grade B', 'Grade C'], true)
        || !in_array($result, ['Passed', 'On hold', 'Rejected'], true)) {
        throw new InvalidArgumentException('Choose a valid grade and inspection result');
    }
    if ($inspector === '' || strlen($inspector) > 120) {
        throw new InvalidArgumentException('Inspector name is required');
    }

    $code = 'QC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $stmt = $pdo->prepare(
        'INSERT INTO quality_inspections
         (inspection_code, batch_id, lot_reference, product_id, moisture_pct, grade, result, inspector_name, notes, inspected_date, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $code,
        $batchId,
        substr($lotRef, 0, 80),
        $productId,
        number_format($moisture, 2, '.', ''),
        $grade,
        $result,
        $inspector,
        $notes !== '' ? substr($notes, 0, 500) : null,
        date('Y-m-d'),
        (int) $user['id'],
    ]);

    echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId(), 'inspection_code' => $code]]);
} catch (InvalidArgumentException $e) {
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (Throwable $e) {
    error_log('Quality API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process quality inspection');
}
