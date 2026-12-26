<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$username = trim((string) ($argv[1] ?? ''));
$newPassword = (string) ($argv[2] ?? '');

if ($username === '' || $newPassword === '') {
    fwrite(STDERR, "Usage: php bin/reset_admin.php <admin_username> <new_password_12_to_72_chars>\n");
    exit(1);
}

if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
    fwrite(STDERR, "Error: Password must be 12 to 72 characters.\n");
    exit(1);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE username = ? AND role = 'Admin' LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        fwrite(STDERR, "Error: Administrator '{$username}' was not found.\n");
        exit(1);
    }

    $recovery = pos_generate_recovery_code();
    $update = $pdo->prepare(
        'UPDATE users SET password_hash = ?, recovery_code_hash = ?, active = 1 WHERE id = ?'
    );
    $update->execute([
        password_hash($newPassword, PASSWORD_DEFAULT),
        $recovery['hash'],
        (int) $user['id'],
    ]);

    echo "Administrator '{$user['username']}' password updated and account activated.\n";
    echo "New one-time emergency recovery code: {$recovery['code']}\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
