<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}

$user = pos_current_user();
if (!$user) {
    pos_json_error(401, 'Please sign in to continue');
}

try {
    $pdo = db();
    $monthStart = date('Y-m-01');
    $prevMonthStart = date('Y-m-01', strtotime('-1 month'));
    $prevMonthEnd = date('Y-m-t', strtotime('-1 month'));
    $today = date('Y-m-d');

    $revStmt = $pdo->prepare(
        "SELECT
           COALESCE(SUM(CASE WHEN sale_date >= ? THEN GREATEST(0, total_amount - COALESCE(returned_amount, 0)) ELSE 0 END), 0) AS this_month,
           COALESCE(SUM(CASE WHEN sale_date BETWEEN ? AND ? THEN GREATEST(0, total_amount - COALESCE(returned_amount, 0)) ELSE 0 END), 0) AS last_month,
           COALESCE(SUM(CASE WHEN sale_date = ? THEN GREATEST(0, total_amount - COALESCE(returned_amount, 0)) ELSE 0 END), 0) AS today_sales,
           COALESCE(SUM(CASE WHEN status = 'Pending' THEN GREATEST(0, total_amount - COALESCE(returned_amount, 0) - paid_amount) ELSE 0 END), 0) AS receivables_due,
           COUNT(CASE WHEN status = 'Quotation' THEN 1 END) AS open_quotations
         FROM sales
         WHERE status IN ('Completed', 'Pending', 'Returned', 'Quotation')"
    );
    $revStmt->execute([$monthStart, $prevMonthStart, $prevMonthEnd, $today]);
    $rev = $revStmt->fetch() ?: [];

    $cogsStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(si.quantity * p.purchase_price), 0) AS month_cogs
         FROM sale_items si
         JOIN sales s ON s.id = si.sale_id
         JOIN products p ON p.id = si.product_id
         WHERE s.sale_date >= ? AND s.status IN ('Completed', 'Pending')"
    );
    $cogsStmt->execute([$monthStart]);
    $monthCogs = (float) $cogsStmt->fetchColumn();
    $monthRev = (float) ($rev['this_month'] ?? 0);
    $lastRev = (float) ($rev['last_month'] ?? 0);
    $revTrendPct = $lastRev > 0 ? round((($monthRev - $lastRev) / $lastRev) * 100, 1) : 0.0;

    // Raw & finished stock summary
    $rawStockKg = 0.0;
    $finishedStockKg = 0.0;
    $lowStockItems = [];
    $prodStmt = $pdo->query(
        'SELECT id, name, sku_barcode, unit, stock_qty,
                COALESCE(reorder_level, 0) AS reorder_level,
                COALESCE(product_kind, "finished") AS product_kind,
                COALESCE(location, "Finished Goods") AS location
         FROM products ORDER BY stock_qty ASC'
    );
    foreach ($prodStmt->fetchAll() as $p) {
        $qty = (float) $p['stock_qty'];
        $reorder = (float) $p['reorder_level'];
        if ($p['product_kind'] === 'raw') {
            $rawStockKg += $qty;
        } elseif ($p['product_kind'] === 'finished') {
            $finishedStockKg += $qty;
        }
        if (($reorder > 0 && $qty <= $reorder) || ($reorder == 0 && $qty <= 10)) {
            $lowStockItems[] = [
                'id' => (int) $p['id'],
                'name' => $p['name'],
                'sku' => $p['sku_barcode'],
                'unit' => $p['unit'],
                'stock_qty' => $qty,
                'reorder_level' => $reorder > 0 ? $reorder : 10,
                'location' => $p['location'],
            ];
        }
    }

    // 7-day revenue series
    $seriesStmt = $pdo->prepare(
        "SELECT sale_date, COALESCE(SUM(GREATEST(0, total_amount - COALESCE(returned_amount, 0))), 0) AS revenue
         FROM sales
         WHERE sale_date >= ? AND status IN ('Completed', 'Pending', 'Returned')
         GROUP BY sale_date
         ORDER BY sale_date ASC"
    );
    $weekStart = date('Y-m-d', strtotime('-6 days'));
    $seriesStmt->execute([$weekStart]);
    $seriesByDate = [];
    foreach ($seriesStmt->fetchAll() as $row) {
        $seriesByDate[$row['sale_date']] = (float) $row['revenue'];
    }
    $chartSeries = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $chartSeries[] = [
            'date' => $d,
            'label' => date('D', strtotime($d)),
            'revenue' => round($seriesByDate[$d] ?? 0.0, 2),
            'production_kg' => 0.0,
        ];
    }

    // Operations tables (available after Phase 2/3 migrations)
    $processingThisMonthKg = 0.0;
    $activeBatches = [];
    $openOrdersCount = 0;
    $pendingDispatchesCount = 0;
    $pulse = [];

    $recentSalesStmt = $pdo->query(
        "SELECT s.invoice_no, s.total_amount, s.status, s.created_at, c.name AS customer_name
         FROM sales s JOIN customers c ON c.id = s.customer_id
         ORDER BY s.id DESC LIMIT 4"
    );
    foreach ($recentSalesStmt->fetchAll() as $s) {
        $pulse[] = [
            'kind' => 'sale',
            'title' => $s['status'] === 'Quotation' ? 'Quotation saved' : 'Sale recorded',
            'detail' => $s['invoice_no'] . ' · ' . $s['customer_name'],
            'metric' => number_format((float) $s['total_amount'], 0),
        ];
    }

    try {
        $batchOut = $pdo->prepare(
            "SELECT COALESCE(SUM(output_qty), 0) FROM processing_batches WHERE started_at >= ? AND status = 'Completed'"
        );
        $batchOut->execute([$monthStart . ' 00:00:00']);
        $processingThisMonthKg = (float) $batchOut->fetchColumn();

        $activeBatches = $pdo->query(
            "SELECT b.batch_code AS id, p.name AS material, b.line_name AS line,
                    b.progress_pct AS progress, b.status
             FROM processing_batches b
             JOIN products p ON p.id = b.input_product_id
             WHERE b.status <> 'Completed'
             ORDER BY b.id DESC LIMIT 5"
        )->fetchAll();

        $openOrdersCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM purchase_orders WHERE status IN ('Ordered', 'In transit')"
        )->fetchColumn();

        $prodSeriesStmt = $pdo->prepare(
            "SELECT DATE(started_at) AS d, COALESCE(SUM(output_qty), 0) AS qty
             FROM processing_batches
             WHERE started_at >= ?
             GROUP BY DATE(started_at)"
        );
        $prodSeriesStmt->execute([$weekStart . ' 00:00:00']);
        $prodByDate = [];
        foreach ($prodSeriesStmt->fetchAll() as $pr) {
            $prodByDate[$pr['d']] = (float) $pr['qty'];
        }
        foreach ($chartSeries as &$point) {
            $point['production_kg'] = round($prodByDate[$point['date']] ?? 0.0, 2);
        }
        unset($point);
    } catch (Throwable $e) {
        // Phase 2/3 tables optional before migration
    }

    try {
        $pendingDispatchesCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM dispatches WHERE status IN ('Ready', 'In transit')"
        )->fetchColumn();
    } catch (Throwable $e) {
        // Optional
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'month_revenue' => round($monthRev, 2),
            'today_sales' => round((float) ($rev['today_sales'] ?? 0), 2),
            'month_gross_profit' => round(max(0.0, $monthRev - $monthCogs), 2),
            'revenue_trend_pct' => $revTrendPct,
            'receivables_due' => round((float) ($rev['receivables_due'] ?? 0), 2),
            'open_quotations' => (int) ($rev['open_quotations'] ?? 0),
            'processing_month_tons' => round($processingThisMonthKg / 1000, 2),
            'raw_stock_tons' => round($rawStockKg / 1000, 2),
            'finished_stock_tons' => round($finishedStockKg / 1000, 2),
            'low_stock_count' => count($lowStockItems),
            'low_stock_items' => array_slice($lowStockItems, 0, 8),
            'open_purchase_orders' => $openOrdersCount,
            'pending_dispatches' => $pendingDispatchesCount,
            'active_batches' => $activeBatches,
            'chart_series' => $chartSeries,
            'pulse' => $pulse,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Dashboard metrics failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to load dashboard metrics');
}
