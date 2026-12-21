<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_csrf();
pos_session_start();

if ((int) ($_SESSION['login_failures'] ?? 0) >= 5
    && time() - (int) ($_SESSION['login_last_failure'] ?? 0) < 900) {
    pos_json_error(429, 'Too many sign-in attempts. Wait 15 minutes and try again.');
}

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input) || !is_string($input['username'] ?? null)
        || !is_string($input['password'] ?? null)) {
        throw new InvalidArgumentException('Enter your username and password');
    }

    $stmt = db()->prepare(
        'SELECT id, username, display_name, password_hash, role
         FROM users WHERE username = ? AND active = 1 LIMIT 1'
    );
    $stmt->execute([trim($input['username'])]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($input['password'], $user['password_hash'])) {
        $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;
        $_SESSION['login_last_failure'] = time();
        pos_json_error(401, 'Incorrect username or password');
    }

    unset($_SESSION['login_failures'], $_SESSION['login_last_failure']);
    pos_login_user($user);
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => (int) $user['id'],
            'display_name' => $user['display_name'],
            'role' => $user['role'],
        ],
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Sign-in failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to sign in']);
}
