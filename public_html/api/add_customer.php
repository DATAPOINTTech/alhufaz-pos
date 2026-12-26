<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}
pos_require_permission('customers.manage');
pos_require_module(db(), 'pos');
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid JSON payload');
    }

    $rawFields = [
        $input['name'] ?? '',
        $input['phone'] ?? '',
        $input['email'] ?? '',
        $input['address'] ?? '',
    ];
    foreach ($rawFields as $field) {
        if (!is_string($field)) {
            throw new InvalidArgumentException('Customer details must be text');
        }
    }
    [$rawName, $rawPhone, $rawEmail, $rawAddress] = $rawFields;
    $name = trim($rawName);
    $phone = trim($rawPhone);
    $email = trim($rawEmail);
    $address = trim($rawAddress);

    if ($name === '') {
        throw new InvalidArgumentException('Customer name is required');
    }
    if (strlen($name) > 150 || strlen($phone) > 20 || strlen($email) > 100) {
        throw new InvalidArgumentException('Customer details exceed the allowed length');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address');
    }

    $pdo = db();
    if ($phone !== '') {
        $existing = $pdo->prepare(
            'SELECT id FROM customers WHERE phone = ? AND id <> 1 ORDER BY id LIMIT 1'
        );
        $existing->execute([$phone]);
        $existingId = $existing->fetchColumn();
        if ($existingId !== false) {
            $update = $pdo->prepare(
                'UPDATE customers SET name = ?, email = ?, address = ? WHERE id = ?'
            );
            $update->execute([$name, $email ?: null, $address ?: null, $existingId]);

            echo json_encode(['success' => true, 'data' => ['id' => (int) $existingId]]);
            exit;
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $phone ?: null, $email ?: null, $address ?: null]);

    echo json_encode(['success' => true, 'data' => ['id' => (int) $pdo->lastInsertId()]]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Customer save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save customer']);
}
