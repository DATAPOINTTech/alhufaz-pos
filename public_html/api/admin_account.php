<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid account details');
    }
    $action = (string) ($input['action'] ?? 'create');
    $pdo = db();

    if ($action === 'set_active') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !is_bool($input['active'] ?? null)) {
            throw new InvalidArgumentException('Choose a valid account and state');
        }
        $stmt = $pdo->prepare('UPDATE cash_accounts SET active = ? WHERE id = ?');
        $stmt->execute([$input['active'] ? 1 : 0, $id]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM cash_accounts WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Account was not found');
            }
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $name = trim((string) ($input['name'] ?? ''));
    $type = (string) ($input['account_type'] ?? '');
    $accountNumber = trim((string) ($input['account_number'] ?? ''));
    $openingRaw = $input['opening_balance'] ?? 0;
    if ($name === '' || strlen($name) > 120 || strlen($accountNumber) > 80) {
        throw new InvalidArgumentException('Enter an account name and a valid account number');
    }
    if (!in_array($type, ['Cash', 'Bank', 'Card', 'Mobile Money'], true)) {
        throw new InvalidArgumentException('Choose a valid account type');
    }
    if (!is_numeric($openingRaw)) {
        throw new InvalidArgumentException('Opening balance must be a number');
    }
    $opening = (float) $openingRaw;
    if (!is_finite($opening) || abs($opening) > 9999999999.99
        || abs($opening * 100 - round($opening * 100)) > 0.000001) {
        throw new InvalidArgumentException('Opening balance must have up to 2 decimal places');
    }

    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'update' || $id) {
        if (!$id || $id < 1) {
            throw new InvalidArgumentException('Choose an account to update');
        }
        $stmt = $pdo->prepare(
            'UPDATE cash_accounts
             SET name = ?, account_type = ?, account_number = ?, opening_balance = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $name,
            $type,
            $accountNumber ?: null,
            number_format($opening, 2, '.', ''),
            $id,
        ]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM cash_accounts WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Account was not found');
            }
        }
        echo json_encode(['success' => true, 'data' => ['id' => $id]]);
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO cash_accounts (name, account_type, account_number, opening_balance)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $name,
        $type,
        $accountNumber ?: null,
        number_format($opening, 2, '.', ''),
    ]);

    echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId()]]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Cash account save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save account']);
}
