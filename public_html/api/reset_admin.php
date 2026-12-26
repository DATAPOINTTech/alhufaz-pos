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

if ((int) ($_SESSION['recovery_failures'] ?? 0) >= 5
    && time() - (int) ($_SESSION['recovery_last_failure'] ?? 0) < 900) {
    pos_json_error(429, 'Too many recovery attempts. Wait 15 minutes and try again.');
}

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid recovery details');
    }

    $username = trim((string) ($input['username'] ?? ''));
    $rawCode = (string) ($input['recovery_code'] ?? '');
    $newPassword = (string) ($input['new_password'] ?? '');
    $normalizedCode = pos_normalize_recovery_code($rawCode);

    if ($username === '' || $normalizedCode === '') {
        throw new InvalidArgumentException('Enter your administrator username and recovery code');
    }
    if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
        throw new InvalidArgumentException('New password must be 12–72 characters');
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        "SELECT id, username, display_name, recovery_code_hash, role
         FROM users
         WHERE username = ? AND role = 'Admin' AND active = 1
         LIMIT 1"
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || empty($user['recovery_code_hash'])
        || !password_verify($normalizedCode, (string) $user['recovery_code_hash'])) {
        $_SESSION['recovery_failures'] = (int) ($_SESSION['recovery_failures'] ?? 0) + 1;
        $_SESSION['recovery_last_failure'] = time();
        pos_json_error(401, 'Invalid username or recovery code');
    }

    $nextRecovery = pos_generate_recovery_code();
    $update = $pdo->prepare(
        'UPDATE users SET password_hash = ?, recovery_code_hash = ? WHERE id = ?'
    );
    $update->execute([
        password_hash($newPassword, PASSWORD_DEFAULT),
        $nextRecovery['hash'],
        (int) $user['id'],
    ]);

    unset(
        $_SESSION['recovery_failures'],
        $_SESSION['recovery_last_failure'],
        $_SESSION['login_failures'],
        $_SESSION['login_last_failure']
    );

    pos_login_user($user);

    echo json_encode([
        'success' => true,
        'data' => [
            'role' => 'Admin',
            'recovery_code' => $nextRecovery['code'],
        ],
    ]);
} catch (InvalidArgumentException $e) {
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (Throwable $e) {
    error_log('Admin recovery failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to reset administrator password');
}
