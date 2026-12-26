<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid setup details');
    }
    $username = trim((string) ($input['username'] ?? ''));
    $displayName = trim((string) ($input['display_name'] ?? ''));
    $password = $input['password'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $username)) {
        throw new InvalidArgumentException('Username must be 3–80 letters, numbers, dots, dashes or underscores');
    }
    if ($displayName === '' || strlen($displayName) > 150) {
        throw new InvalidArgumentException('Enter a display name up to 150 characters');
    }
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Admin password must be 12–72 characters');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $state = $pdo->query(
        'SELECT setup_complete FROM installation_state WHERE id = 1 FOR UPDATE'
    )->fetchColumn();
    if ((int) $state === 1) {
        $pdo->rollBack();
        pos_json_error(409, 'Administrator setup is already complete');
    }

    $recovery = pos_generate_recovery_code();
    $stmt = $pdo->prepare(
        'INSERT INTO users (username, display_name, password_hash, recovery_code_hash, role)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $username,
        $displayName,
        password_hash($password, PASSWORD_DEFAULT),
        $recovery['hash'],
        'Admin',
    ]);
    $userId = (int) $pdo->lastInsertId();
    $pdo->exec('UPDATE installation_state SET setup_complete = 1 WHERE id = 1');
    $pdo->commit();

    pos_login_user([
        'id' => $userId,
        'username' => $username,
        'display_name' => $displayName,
        'role' => 'Admin',
    ]);
    echo json_encode([
        'success' => true,
        'data' => [
            'role' => 'Admin',
            'recovery_code' => $recovery['code'],
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Initial admin setup failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to create the administrator account']);
}
