<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();

    if ($method === 'GET') {
        $admin = pos_portal_current_admin();
        echo json_encode([
            'success' => true,
            'data' => [
                'configured' => pos_portal_is_configured($pdo),
                'tables_ready' => pos_licensing_tables_exist($pdo),
                'admin' => $admin,
                'csrf_token' => pos_csrf_token(),
            ],
        ]);
        exit;
    }

    if ($method !== 'POST') {
        pos_json_error(405, 'Method not allowed');
    }

    pos_require_csrf();
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid request payload');
    }
    $action = (string) ($input['action'] ?? 'login');

    if ($action === 'logout') {
        pos_session_start();
        unset($_SESSION['license_portal_admin']);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'setup') {
        if (pos_portal_is_configured($pdo)) {
            pos_json_error(409, 'Company license portal administrator is already configured.');
        }
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $username)) {
            throw new InvalidArgumentException('Username must be 3–80 letters, numbers, dots, dashes or underscores');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Portal password must be 12–72 characters');
        }
        pos_set_setting($pdo, 'company_portal_admin_user', $username);
        pos_set_setting($pdo, 'company_portal_admin_hash', password_hash($password, PASSWORD_DEFAULT));

        pos_session_start();
        session_regenerate_id(true);
        $_SESSION['license_portal_admin'] = ['username' => $username];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        echo json_encode([
            'success' => true,
            'data' => ['admin' => $_SESSION['license_portal_admin'], 'csrf_token' => $_SESSION['csrf_token']],
        ]);
        exit;
    }

    if ($action === 'login') {
        pos_session_start();
        if ((int) ($_SESSION['portal_login_failures'] ?? 0) >= 5
            && time() - (int) ($_SESSION['portal_login_last_failure'] ?? 0) < 900) {
            pos_json_error(429, 'Too many sign-in attempts. Wait 15 minutes and try again.');
        }

        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $storedUser = pos_get_setting($pdo, 'company_portal_admin_user');
        $storedHash = pos_get_setting($pdo, 'company_portal_admin_hash');

        if ($storedHash === '' || !hash_equals($storedUser, $username) || !password_verify($password, $storedHash)) {
            $_SESSION['portal_login_failures'] = (int) ($_SESSION['portal_login_failures'] ?? 0) + 1;
            $_SESSION['portal_login_last_failure'] = time();
            pos_json_error(401, 'Incorrect portal username or password');
        }

        unset($_SESSION['portal_login_failures'], $_SESSION['portal_login_last_failure']);
        session_regenerate_id(true);
        $_SESSION['license_portal_admin'] = ['username' => $storedUser];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        echo json_encode([
            'success' => true,
            'data' => ['admin' => $_SESSION['license_portal_admin'], 'csrf_token' => $_SESSION['csrf_token']],
        ]);
        exit;
    }

    throw new InvalidArgumentException('Unknown portal auth action');
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Portal auth failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to process portal authentication']);
}
