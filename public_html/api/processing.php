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
    pos_require_module($pdo, 'processing');

    if ($method === 'GET') {
        $rawMaterials = $pdo->query(
            "SELECT id, name, sku_barcode, unit, stock_qty
             FROM products WHERE COALESCE(product_kind, 'finished') = 'raw'
             ORDER BY name ASC"
        )->fetchAll();
        $finishedGoods = $pdo->query(
            "SELECT id, name, sku_barcode, unit, stock_qty
             FROM products WHERE COALESCE(product_kind, 'finished') = 'finished'
             ORDER BY name ASC"
        )->fetchAll();

        $batches = $pdo->query(
            'SELECT b.*, pin.name AS input_name, pout.name AS output_name,
                    pby.name AS byproduct_name
             FROM processing_batches b
             JOIN products pin ON pin.id = b.input_product_id
             JOIN products pout ON pout.id = b.output_product_id
             LEFT JOIN products pby ON pby.id = b.byproduct_product_id
             ORDER BY b.id DESC
             LIMIT 100'
        )->fetchAll();

        $activeCount = 0;
        $todayInput = 0.0;
        $yieldSum = 0.0;
        $yieldCount = 0;
        $todayPrefix = date('Y-m-d');
        foreach ($batches as $b) {
            if ($b['status'] === 'In progress') {
                $activeCount++;
            }
            if (strpos((string) $b['started_at'], $todayPrefix) === 0) {
                $todayInput += (float) $b['input_qty'];
            }
            if ($b['status'] === 'Completed' && (float) $b['yield_pct'] > 0) {
                $yieldSum += (float) $b['yield_pct'];
                $yieldCount++;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'raw_materials' => $rawMaterials,
                'finished_goods' => $finishedGoods,
                'batches' => $batches,
                'kpis' => [
                    'active_count' => $activeCount,
                    'today_input_tons' => round($todayInput / 1000.0, 2),
                    'avg_yield_pct' => $yieldCount ? round($yieldSum / $yieldCount, 1) : 82.0,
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
        throw new InvalidArgumentException('Invalid processing payload');
    }
    $action = (string) ($input['action'] ?? '');

    if ($action === 'start') {
        $inId = filter_var($input['input_product_id'] ?? null, FILTER_VALIDATE_INT);
        $outId = filter_var($input['output_product_id'] ?? null, FILTER_VALIDATE_INT);
        $byId = filter_var($input['byproduct_product_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $qty = is_numeric($input['input_qty'] ?? null) ? round((float) $input['input_qty'], 2) : 0.0;
        $yieldPct = is_numeric($input['yield_pct'] ?? 82) ? round((float) $input['yield_pct'], 2) : 82.0;
        $lineName = trim((string) ($input['line_name'] ?? 'Mill line 01'));

        if (!$inId || !$outId || $qty <= 0 || !is_finite($qty)) {
            throw new InvalidArgumentException('Select raw material, output product, and positive input quantity');
        }
        if ($yieldPct <= 0 || $yieldPct > 100) {
            throw new InvalidArgumentException('Expected yield must be between 1% and 100%');
        }
        if ($lineName === '' || strlen($lineName) > 80) {
            $lineName = 'Mill line 01';
        }

        $pdo->beginTransaction();
        $code = 'MB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        pos_adjust_product_stock(
            $pdo,
            $inId,
            -$qty,
            'processing_in',
            'processing_batch',
            null,
            'Milling batch ' . $code,
            (int) $user['id']
        );

        $stmt = $pdo->prepare(
            'INSERT INTO processing_batches
             (batch_code, input_product_id, output_product_id, byproduct_product_id, line_name, input_qty, yield_pct, progress_pct, status, started_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, 15, ?, ?)'
        );
        $stmt->execute([
            $code,
            $inId,
            $outId,
            $byId,
            $lineName,
            number_format($qty, 2, '.', ''),
            number_format($yieldPct, 2, '.', ''),
            'In progress',
            (int) $user['id'],
        ]);
        $batchId = (int) $pdo->lastInsertId();
        $pdo->commit();

        echo json_encode(['success' => true, 'data' => ['id' => $batchId, 'batch_code' => $code]]);
        exit;
    }

    if ($action === 'advance') {
        $batchId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$batchId || $batchId < 1) {
            throw new InvalidArgumentException('Valid batch ID is required');
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM processing_batches WHERE id = ? FOR UPDATE');
        $stmt->execute([$batchId]);
        $batch = $stmt->fetch();
        if (!$batch || $batch['status'] !== 'In progress') {
            throw new InvalidArgumentException('Batch is unavailable or already completed');
        }

        $nextProgress = min(100, (int) $batch['progress_pct'] + 30);
        if ($nextProgress >= 100) {
            $yieldPct = is_numeric($input['yield_pct'] ?? null)
                ? max(1.0, min(100.0, round((float) $input['yield_pct'], 2)))
                : (float) $batch['yield_pct'];
            $outputQty = round((float) $batch['input_qty'] * $yieldPct / 100.0, 2);
            $byproductQty = $batch['byproduct_product_id']
                ? round(max(0.0, (float) $batch['input_qty'] - $outputQty) * 0.85, 2)
                : 0.0;

            pos_adjust_product_stock(
                $pdo,
                (int) $batch['output_product_id'],
                $outputQty,
                'processing_out',
                'processing_batch',
                $batchId,
                'Completed batch ' . $batch['batch_code'],
                (int) $user['id']
            );
            if ($batch['byproduct_product_id'] && $byproductQty > 0) {
                pos_adjust_product_stock(
                    $pdo,
                    (int) $batch['byproduct_product_id'],
                    $byproductQty,
                    'processing_out',
                    'processing_batch',
                    $batchId,
                    'By-product from ' . $batch['batch_code'],
                    (int) $user['id']
                );
            }

            $pdo->prepare(
                "UPDATE processing_batches
                 SET progress_pct = 100, status = 'Completed', yield_pct = ?,
                     output_qty = ?, byproduct_qty = ?, completed_at = NOW()
                 WHERE id = ?"
            )->execute([
                number_format($yieldPct, 2, '.', ''),
                number_format($outputQty, 2, '.', ''),
                number_format($byproductQty, 2, '.', ''),
                $batchId,
            ]);
        } else {
            $pdo->prepare('UPDATE processing_batches SET progress_pct = ? WHERE id = ?')
                ->execute([$nextProgress, $batchId]);
        }
        $pdo->commit();

        echo json_encode(['success' => true, 'data' => ['progress_pct' => $nextProgress]]);
        exit;
    }

    throw new InvalidArgumentException('Unknown processing action');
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
    error_log('Processing API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process milling request');
}
