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
    pos_require_module($pdo, 'packaging');

    if ($method === 'GET') {
        $products = $pdo->query(
            "SELECT id, sku_barcode, name, unit, stock_qty, COALESCE(reorder_level, 0) AS reorder_level
             FROM products WHERE COALESCE(product_kind, 'finished') = 'finished'
             ORDER BY name ASC"
        )->fetchAll();

        $runs = $pdo->query(
            'SELECT r.*, pt.name AS target_name, pt.sku_barcode AS target_sku,
                    ps.name AS source_name, b.batch_code
             FROM packaging_runs r
             JOIN products pt ON pt.id = r.target_product_id
             LEFT JOIN products ps ON ps.id = r.source_product_id
             LEFT JOIN processing_batches b ON b.id = r.batch_id
             ORDER BY r.id DESC
             LIMIT 100'
        )->fetchAll();

        $batches = $pdo->query(
            'SELECT b.id, b.batch_code, p.name AS output_name, b.output_product_id
             FROM processing_batches b
             JOIN products p ON p.id = b.output_product_id
             ORDER BY b.id DESC LIMIT 60'
        )->fetchAll();

        $today = date('Y-m-d');
        $packsToday = 0;
        foreach ($runs as $r) {
            if (strpos((string) $r['created_at'], $today) === 0) {
                $packsToday += (int) $r['pack_count'];
            }
        }
        $finishedKg = 0.0;
        foreach ($products as $p) {
            $finishedKg += (float) $p['stock_qty'];
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'products' => $products,
                'runs' => $runs,
                'batches' => $batches,
                'kpis' => [
                    'packs_today' => $packsToday,
                    'finished_stock_tons' => round($finishedKg / 1000.0, 2),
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
        throw new InvalidArgumentException('Invalid packaging payload');
    }

    $batchId = filter_var($input['batch_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $sourceId = filter_var($input['source_product_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $targetId = filter_var($input['target_product_id'] ?? null, FILTER_VALIDATE_INT);
    $packSizeKg = is_numeric($input['pack_size_kg'] ?? 1) ? round((float) $input['pack_size_kg'], 2) : 0.0;
    $packCount = filter_var($input['pack_count'] ?? null, FILTER_VALIDATE_INT);
    $line = trim((string) ($input['packaging_line'] ?? 'Pack line A'));
    $operator = trim((string) ($input['operator_name'] ?? $user['display_name']));

    if (!$targetId || !$packCount || $packCount < 1 || $packSizeKg <= 0) {
        throw new InvalidArgumentException('Select target product, pack size, and positive pack count');
    }
    if ($operator === '' || strlen($operator) > 120) {
        throw new InvalidArgumentException('Operator name is required');
    }

    $pdo->beginTransaction();

    if ($batchId) {
        $qcStmt = $pdo->prepare(
            "SELECT result FROM quality_inspections WHERE batch_id = ? ORDER BY id DESC LIMIT 1"
        );
        $qcStmt->execute([$batchId]);
        $latestQc = $qcStmt->fetchColumn();
        if ($latestQc === 'On hold' || $latestQc === 'Rejected') {
            throw new InvalidArgumentException("Source batch is currently {$latestQc} in Quality Control and cannot be packaged");
        }
    }

    $runCode = 'PR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $totalKg = round($packCount * $packSizeKg, 2);

    if ($sourceId && $sourceId !== $targetId) {
        pos_adjust_product_stock(
            $pdo,
            $sourceId,
            -$totalKg,
            'packaging',
            'packaging_run',
            null,
            'Consumed for ' . $runCode,
            (int) $user['id']
        );
    }

    $tStmt = $pdo->prepare('SELECT unit FROM products WHERE id = ?');
    $tStmt->execute([$targetId]);
    $targetUnit = strtoupper((string) ($tStmt->fetchColumn() ?: 'KG'));
    $targetDelta = $targetUnit === 'KG' ? $totalKg : (float) $packCount;

    pos_adjust_product_stock(
        $pdo,
        $targetId,
        $targetDelta,
        'packaging',
        'packaging_run',
        null,
        'Packaged ' . $runCode,
        (int) $user['id']
    );

    $stmt = $pdo->prepare(
        'INSERT INTO packaging_runs
         (run_code, batch_id, source_product_id, target_product_id, pack_size_kg, pack_count, packaging_line, operator_name, status, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $runCode,
        $batchId,
        $sourceId,
        $targetId,
        number_format($packSizeKg, 2, '.', ''),
        $packCount,
        substr($line ?: 'Pack line A', 0, 80),
        $operator,
        'Complete',
        (int) $user['id'],
    ]);
    $runId = (int) $pdo->lastInsertId();
    $pdo->commit();

    echo json_encode(['success' => true, 'data' => ['id' => $runId, 'run_code' => $runCode]]);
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
    error_log('Packaging API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process packaging run');
}
