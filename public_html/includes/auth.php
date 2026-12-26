<?php

declare(strict_types=1);

function pos_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function pos_csrf_token(): string
{
    pos_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function pos_require_csrf(): void
{
    pos_session_start();
    $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
        pos_json_error(403, 'Request security check failed. Refresh the page and try again.');
    }
}

function pos_json_error(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

function pos_login_user(array $user): void
{
    pos_session_start();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => (string) $user['username'],
        'display_name' => (string) $user['display_name'],
        'role' => (string) $user['role'],
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function pos_current_user(): ?array
{
    pos_session_start();
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

function pos_require_permission(string $permission): array
{
    require_once __DIR__ . '/../config/db.php';
    $user = pos_current_user();
    if (!$user) {
        pos_json_error(401, 'Please sign in to continue');
    }

    try {
        $stmt = db()->prepare('SELECT role, active FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $current = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('Session authorization failed: ' . $e->getMessage());
        pos_json_error(500, 'Unable to verify your account');
    }

    if (!$current || (int) $current['active'] !== 1) {
        pos_session_start();
        $_SESSION = [];
        session_destroy();
        pos_json_error(401, 'Your account is inactive. Please contact an administrator.');
    }

    $user['role'] = (string) $current['role'];
    if ($user['role'] !== 'Admin') {
        try {
            $permissionStmt = db()->prepare(
                'SELECT allowed FROM user_permissions WHERE user_id = ? AND permission_code = ?'
            );
            $permissionStmt->execute([$user['id'], $permission]);
            if ((int) $permissionStmt->fetchColumn() !== 1) {
                pos_json_error(403, 'You do not have permission to perform this action');
            }
        } catch (Throwable $e) {
            error_log('Permission lookup failed: ' . $e->getMessage());
            pos_json_error(500, 'Unable to verify your permissions');
        }
    }

    return $user;
}

function pos_require_admin(): array
{
    $user = pos_require_permission('staff.manage');
    if ($user['role'] !== 'Admin') {
        pos_json_error(403, 'Administrator access is required');
    }
    return $user;
}

function pos_normalize_recovery_code(string $code): string
{
    return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code) ?? '');
}

function pos_generate_recovery_code(): array
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $len = strlen($alphabet);
    $raw = '';
    for ($i = 0; $i < 16; $i++) {
        $raw .= $alphabet[random_int(0, $len - 1)];
    }
    $formatted = implode('-', str_split($raw, 4));
    $hash = password_hash($raw, PASSWORD_DEFAULT);
    return ['code' => $formatted, 'hash' => $hash];
}

