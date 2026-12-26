<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    pos_require_permission('sales.view');
    pos_require_module($pdo, 'sales');

    if ($method === 'GET') {
        $dispatches = $pdo->query(
            'SELECT d.*, s.invoice_no
             FROM dispatches d
             LEFT JOIN sales s ON s.id = d.sale_id
             ORDER BY d.id DESC
             LIMIT 100'
        )->fetchAll();

        $sales = $pdo->query(
            "SELECT s.id, s.invoice_no, c.name AS customer_name
             FROM sales s
             JOIN customers c ON c.id = s.customer_id
             WHERE s.status IN ('Completed', 'Pending')
             ORDER BY s.id DESC LIMIT 50"
        )->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => [
                'dispatches' => $dispatches,
                'sales' => $sales,
            ],
        ]);
        exit;
    }

    if ($method !== 'POST') {
        pos_json_error(405, 'Method not allowed');
    }

    pos_require_csrf();
    $user = pos_current_user();
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid dispatch payload');
    }
    $action = (string) ($input['action'] ?? 'create');

    if ($action === 'advance') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            throw new InvalidArgumentException('Valid dispatch ID required');
        }
        $stmt = $pdo->prepare('SELECT status FROM dispatches WHERE id = ?');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        if (!$current || $current === 'Delivered') {
            throw new InvalidArgumentException('Dispatch is already delivered or missing');
        }
        $next = $current === 'Ready' ? 'In transit' : 'Delivered';
        $pdo->prepare('UPDATE dispatches SET status = ? WHERE id = ?')->execute([$next, $id]);
        echo json_encode(['success' => true, 'data' => ['status' => $next]]);
        exit;
    }

    $saleId = filter_var($input['sale_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $customerName = trim((string) ($input['customer_name'] ?? ''));
    $routeName = trim((string) ($input['route_name'] ?? ''));
    $orderCount = max(1, (int) ($input['order_count'] ?? 1));
    $departure = trim((string) ($input['departure_time'] ?? 'Today'));

    if ($saleId && $customerName === '') {
        $sStmt = $pdo->prepare('SELECT c.name FROM sales s JOIN customers c ON c.id = s.customer_id WHERE s.id = ?');
        $sStmt->execute([$saleId]);
        $customerName = (string) ($sStmt->fetchColumn() ?: '');
    }
    if ($customerName === '' || $routeName === '') {
        throw new InvalidArgumentException('Customer and delivery route are required');
    }

    $code = 'DSP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $stmt = $pdo->prepare(
        'INSERT INTO dispatches
         (dispatch_code, sale_id, customer_name, route_name, order_count, departure_time, status, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $code,
        $saleId,
        substr($customerName, 0, 150),
        substr($routeName, 0, 120),
        $orderCount,
        substr($departure ?: 'Today', 0, 40),
        'Ready',
        $user ? (int) $user['id'] : null,
    ]);

    echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId(), 'dispatch_code' => $code]]);
} catch (InvalidArgumentException $e) {
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (Throwable $e) {
    error_log('Distribution API failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to process dispatch request');
}
