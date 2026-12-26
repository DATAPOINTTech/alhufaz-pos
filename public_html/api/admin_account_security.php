<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
$admin = pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid security request');
    }

    $action = (string) ($input['action'] ?? '');
    $pdo = db();

    if ($action === 'set_admin_active') {
        $targetId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $input['active'] ?? null;
        if (!$targetId || !is_bool($active)) {
            throw new InvalidArgumentException('Choose an administrator and valid status');
        }
        if ($targetId === (int) $admin['id'] && !$active) {
            throw new InvalidArgumentException('You cannot disable your own active administrator session');
        }

        $pdo->beginTransaction();
        $check = $pdo->prepare("SELECT id, active FROM users WHERE id = ? AND role = 'Admin' FOR UPDATE");
        $check->execute([$targetId]);
        $target = $check->fetch();
        if (!$target) {
            throw new InvalidArgumentException('Administrator account not found');
        }
        if (!$active) {
            $activeCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND active = 1")->fetchColumn();
            if ($activeCount <= 1 && (int) $target['active'] === 1) {
                throw new InvalidArgumentException('At least one active administrator account is required');
            }
        }
        $pdo->prepare("UPDATE users SET active = ? WHERE id = ? AND role = 'Admin'")
            ->execute([$active ? 1 : 0, $targetId]);
        $pdo->commit();
        echo json_encode(['success' => true]);
        exit;
    }

    $currentPassword = (string) ($input['current_password'] ?? '');
    if ($currentPassword === '') {
        throw new InvalidArgumentException('Enter your current password to confirm this change');
    }

    $selfStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $selfStmt->execute([(int) $admin['id']]);
    $selfHash = (string) ($selfStmt->fetchColumn() ?: '');
    if ($selfHash === '' || !password_verify($currentPassword, $selfHash)) {
        pos_json_error(403, 'Current password is incorrect');
    }

    if ($action === 'change_password') {
        $newPassword = (string) ($input['new_password'] ?? '');
        if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
            throw new InvalidArgumentException('New password must be 12–72 characters');
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $admin['id']]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'regenerate_recovery') {
        $recovery = pos_generate_recovery_code();
        $pdo->prepare('UPDATE users SET recovery_code_hash = ? WHERE id = ?')
            ->execute([$recovery['hash'], (int) $admin['id']]);
        echo json_encode(['success' => true, 'data' => ['recovery_code' => $recovery['code']]]);
        exit;
    }

    if ($action === 'create_backup_admin') {
        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['display_name'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $username)) {
            throw new InvalidArgumentException('Username must be 3–80 letters, numbers, dots, dashes or underscores');
        }
        if ($displayName === '' || strlen($displayName) > 150) {
            throw new InvalidArgumentException('Enter a display name up to 150 characters');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Backup admin password must be 12–72 characters');
        }

        $recovery = pos_generate_recovery_code();
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, display_name, password_hash, recovery_code_hash, role, active)
             VALUES (?, ?, ?, ?, 'Admin', 1)"
        );
        $stmt->execute([
            $username,
            $displayName,
            password_hash($password, PASSWORD_DEFAULT),
            $recovery['hash'],
        ]);

        echo json_encode([
            'success' => true,
            'data' => [
                'id' => (int) $pdo->lastInsertId(),
                'recovery_code' => $recovery['code'],
            ],
        ]);
        exit;
    }

    throw new InvalidArgumentException('Unsupported security action');
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    pos_json_error(422, $e->getMessage());
} catch (JsonException $e) {
    pos_json_error(400, 'Invalid JSON payload');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        pos_json_error(409, 'That username is already in use');
    }
    error_log('Admin security update failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to update administrator security');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin security update failed: ' . $e->getMessage());
    pos_json_error(500, 'Unable to update administrator security');
}
