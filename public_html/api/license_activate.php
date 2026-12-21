<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
$user = pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $key = strtoupper(trim((string) ($input['license_key'] ?? '')));
    if ($key === '' || strlen($key) > 64) {
        throw new InvalidArgumentException('Enter a valid license key');
    }

    $pdo = db();
    if (!pos_licensing_tables_exist($pdo)) {
        pos_json_error(500, 'Licensing migration has not been imported yet');
    }

    $stmt = $pdo->prepare('SELECT * FROM license_installations WHERE license_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $license = $stmt->fetch();

    if (!$license) {
        pos_json_error(404, 'License key not found. Contact the company license portal to issue a key.');
    }
    if ((string) $license['status'] === 'disabled') {
        pos_json_error(403, 'This license has been disabled by the company portal.');
    }

    $expiresTs = strtotime((string) $license['expires_at']) ?: 0;
    if ($expiresTs > 0 && $expiresTs < time()) {
        pos_json_error(403, 'This license has expired. Renew it in the company portal.');
    }

    $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $update = $pdo->prepare(
        'UPDATE license_installations SET last_seen_at = ?, domain_host = ?, activated_at = COALESCE(activated_at, ?) WHERE id = ?'
    );
    $update->execute([$now, $host, $now, (int) $license['id']]);

    pos_set_setting($pdo, 'installation_uid', (string) $license['installation_uid'], (int) $user['id']);
    pos_set_setting($pdo, 'active_license_key', (string) $license['license_key'], (int) $user['id']);
    pos_log_license_event($pdo, (int) $license['id'], 'activated', "Activated on {$host} by {$user['username']}", $user['username']);

    echo json_encode([
        'success' => true,
        'data' => pos_license_status_payload($pdo),
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('License activation failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to activate license']);
}
