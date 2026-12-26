<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_csrf();

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid settings');
    }
    $companyName = trim((string) ($input['company_name'] ?? ''));
    $phone = trim((string) ($input['receipt_phone'] ?? ''));
    $address = trim((string) ($input['receipt_address'] ?? ''));
    $footer = trim((string) ($input['receipt_footer'] ?? ''));
    $width = (string) ($input['printer_width'] ?? '');
    $defaultLanguage = (string) ($input['default_language'] ?? 'en');
    $defaultTheme = (string) ($input['default_theme'] ?? 'light');

    if ($companyName === '' || strlen($companyName) > 150
        || strlen($phone) > 60 || strlen($address) > 250 || strlen($footer) > 250) {
        throw new InvalidArgumentException('Receipt settings are missing or exceed their allowed length');
    }
    if (!in_array($width, ['58', '80'], true)) {
        throw new InvalidArgumentException('Choose a supported 58mm or 80mm receipt width');
    }
    if (!in_array($defaultLanguage, ['en', 'ur', 'sd'], true)) {
        throw new InvalidArgumentException('Choose a supported default language');
    }
    if (!in_array($defaultTheme, ['light', 'dark'], true)) {
        throw new InvalidArgumentException('Choose a supported default theme');
    }

    $user = pos_current_user();
    $stmt = db()->prepare(
        'INSERT INTO app_settings (setting_key, setting_value, updated_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );
    foreach ([
        'company_name' => $companyName,
        'receipt_phone' => $phone,
        'receipt_address' => $address,
        'receipt_footer' => $footer,
        'printer_width' => $width,
        'default_language' => $defaultLanguage,
        'default_theme' => $defaultTheme,
    ] as $key => $value) {
        $stmt->execute([$key, $value, (int) $user['id']]);
    }

    echo json_encode(['success' => true]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Receipt setting save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save receipt settings']);
}
