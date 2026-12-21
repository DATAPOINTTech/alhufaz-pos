<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid staff details');
    }

    $action = (string) ($input['action'] ?? 'save');
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    $pdo = db();

    if ($action === 'set_active') {
        if (!$id || $id < 1 || !is_bool($input['active'] ?? null)) {
            throw new InvalidArgumentException('Choose a staff member and valid account state');
        }
        $stmt = $pdo->prepare("UPDATE users SET active = ? WHERE id = ? AND role = 'Sales'");
        $stmt->execute([$input['active'] ? 1 : 0, $id]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Sales'");
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Sales staff member was not found');
            }
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $rawUsername = $input['username'] ?? '';
    $rawDisplayName = $input['display_name'] ?? '';
    $password = $input['password'] ?? '';
    $permissions = $input['permissions'] ?? [];
    if (!is_string($rawUsername) || !is_string($rawDisplayName) || !is_string($password)) {
        throw new InvalidArgumentException('Username, display name and password must be text');
    }
    $username = trim($rawUsername);
    $displayName = trim($rawDisplayName);
    if (!is_array($permissions)) {
        throw new InvalidArgumentException('Choose staff permissions');
    }
    $knownPermissions = pos_permission_catalog();
    foreach ($permissions as $permission) {
        if (!is_string($permission) || !array_key_exists($permission, $knownPermissions)) {
            throw new InvalidArgumentException('An unsupported staff permission was selected');
        }
    }
    $permissions = array_values(array_unique($permissions));
    if ($permissions === []) {
        throw new InvalidArgumentException('Select at least one permission');
    }
    if ((in_array('sales.create', $permissions, true) || in_array('quotations.manage', $permissions, true))
        && (!in_array('pos.use', $permissions, true) || !in_array('sales.view', $permissions, true))) {
        throw new InvalidArgumentException('Sales and quotation access requires POS use and sales viewing permissions');
    }
    if (in_array('payments.collect', $permissions, true) && !in_array('sales.view', $permissions, true)) {
        throw new InvalidArgumentException('Payment collection requires sales viewing permission');
    }

    if ($displayName === '' || strlen($displayName) > 150) {
        throw new InvalidArgumentException('Enter a display name up to 150 characters');
    }
    if (strlen($username) > 80 || !preg_match('/^[a-zA-Z0-9._-]{3,80}$/', $username)) {
        throw new InvalidArgumentException('Username must be 3–80 letters, numbers, dots, dashes or underscores');
    }
    if ($action === 'create' && (!is_string($password) || strlen($password) < 12 || strlen($password) > 72)) {
        throw new InvalidArgumentException('Staff password must be 12–72 characters');
    }
    if ($action !== 'create' && $action !== 'update') {
        throw new InvalidArgumentException('Unsupported staff action');
    }
    if ($action === 'update' && (!$id || $id < 1)) {
        throw new InvalidArgumentException('Choose a staff member to update');
    }
    if ($password !== '' && (!is_string($password) || strlen($password) < 12 || strlen($password) > 72)) {
        throw new InvalidArgumentException('Password reset must be 12–72 characters');
    }

    $pdo->beginTransaction();
    if ($action === 'create') {
        $stmt = $pdo->prepare(
            "INSERT INTO users (username, display_name, password_hash, role)
             VALUES (?, ?, ?, 'Sales')"
        );
        $stmt->execute([$username, $displayName, password_hash($password, PASSWORD_DEFAULT)]);
        $staffId = (int) $pdo->lastInsertId();
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Sales' FOR UPDATE");
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException('Sales staff member was not found');
        }
        $staffId = $id;
        if ($password !== '') {
            $stmt = $pdo->prepare(
                'UPDATE users SET username = ?, display_name = ?, password_hash = ? WHERE id = ?'
            );
            $stmt->execute([
                $username,
                $displayName,
                password_hash($password, PASSWORD_DEFAULT),
                $staffId,
            ]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username = ?, display_name = ? WHERE id = ?');
            $stmt->execute([$username, $displayName, $staffId]);
        }
        $pdo->prepare('DELETE FROM user_permissions WHERE user_id = ?')->execute([$staffId]);
    }

    $permissionStmt = $pdo->prepare(
        'INSERT INTO user_permissions (user_id, permission_code, allowed) VALUES (?, ?, 1)'
    );
    foreach ($permissions as $permission) {
        $permissionStmt->execute([$staffId, $permission]);
    }
    $pdo->commit();

    echo json_encode(['success' => true, 'data' => ['id' => $staffId]]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'That username is already in use']);
    } else {
        error_log('Staff save failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to save staff member']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Staff save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save staff member']);
}
