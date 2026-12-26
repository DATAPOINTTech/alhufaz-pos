<?php

declare(strict_types=1);

function pos_plans_catalog(): array
{
    return [
        'standard' => [
            'id' => 'standard',
            'name' => 'Standard',
            'monthly_pkr' => 4500,
            'yearly_pkr' => 45000,
            'modules' => ['overview', 'pos', 'procurement', 'bank', 'admin'],
            'badge_color' => '#2e7d32',
            'features' => [
                'Point of Sale (POS)',
                'Administration & Staff Access',
                'Purchase / Procurement',
                'Bank Reconciliation',
                'Normal & Dark Mode',
                'English, Sindhi & Urdu',
            ],
        ],
        'pro' => [
            'id' => 'pro',
            'name' => 'Pro',
            'monthly_pkr' => 9500,
            'yearly_pkr' => 95000,
            'modules' => ['overview', 'pos', 'procurement', 'bank', 'admin', 'processing', 'quality', 'packaging', 'inventory'],
            'badge_color' => '#00897b',
            'features' => [
                'Everything in Standard',
                'Processing & Milling',
                'Quality Control (HACCP logs)',
                'Packaging & Labeling',
                'Inventory & Storage',
            ],
        ],
        'enterprise' => [
            'id' => 'enterprise',
            'name' => 'Enterprise',
            'monthly_pkr' => 18000,
            'yearly_pkr' => 180000,
            'modules' => ['overview', 'pos', 'procurement', 'bank', 'admin', 'processing', 'quality', 'packaging', 'inventory', 'sales'],
            'badge_color' => '#c77c02',
            'features' => [
                'Everything in Pro',
                'Sales & Distribution Logistics',
                'Multi-branch License Insights',
                'Custom Branding & Priority Support',
                'Dedicated API & Audit History',
            ],
        ],
    ];
}

function pos_plan_price_pkr(string $tier, string $cycle): float
{
    $plans = pos_plans_catalog();
    $plan = $plans[$tier] ?? $plans['standard'];
    return $cycle === 'yearly' ? (float) $plan['yearly_pkr'] : (float) $plan['monthly_pkr'];
}

function pos_generate_license_key(string $tier): string
{
    $prefix = match ($tier) {
        'pro' => 'PRO',
        'enterprise' => 'ENT',
        default => 'STD',
    };
    $bytes = strtoupper(bin2hex(random_bytes(6)));
    return sprintf('UAP-%s-%s-%s-%s', $prefix, substr($bytes, 0, 4), substr($bytes, 4, 4), substr($bytes, 8, 4));
}

function pos_generate_installation_uid(): string
{
    $bytes = strtoupper(bin2hex(random_bytes(6)));
    return sprintf('INST-%s-%s-%s', substr($bytes, 0, 4), substr($bytes, 4, 4), substr($bytes, 8, 4));
}

function pos_get_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string) $value : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function pos_set_setting(PDO $pdo, string $key, string $value, ?int $userId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO app_settings (setting_key, setting_value, updated_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );
    $stmt->execute([$key, $value, $userId]);
}

function pos_log_license_event(PDO $pdo, int $installationId, string $eventType, string $details, string $actor = 'System'): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO license_events (installation_id, event_type, details, actor)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$installationId, $eventType, substr($details, 0, 500), substr($actor, 0, 120)]);
    } catch (Throwable $e) {
        error_log('License event log failed: ' . $e->getMessage());
    }
}

function pos_licensing_tables_exist(PDO $pdo): bool
{
    try {
        $pdo->query('SELECT 1 FROM license_installations LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function pos_ensure_local_installation(PDO $pdo): ?array
{
    if (!pos_licensing_tables_exist($pdo)) {
        return null;
    }

    $uid = pos_get_setting($pdo, 'installation_uid');
    $company = pos_get_setting($pdo, 'company_name', 'USMAN AGRO PROCESSING');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $row = null;
    if ($uid !== '') {
        $stmt = $pdo->prepare('SELECT * FROM license_installations WHERE installation_uid = ? LIMIT 1');
        $stmt->execute([$uid]);
        $row = $stmt->fetch() ?: null;
    }

    if (!$row) {
        $uid = $uid !== '' ? $uid : pos_generate_installation_uid();
        $licenseKey = pos_generate_license_key('standard');
        $expiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
        $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $price = pos_plan_price_pkr('standard', 'monthly');

        $stmt = $pdo->prepare(
            'INSERT INTO license_installations
             (installation_uid, company_name, domain_host, license_key, plan_tier, billing_cycle, price_pkr, status, activated_at, expires_at, last_seen_at, app_version, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $uid,
            $company,
            $host,
            $licenseKey,
            'standard',
            'monthly',
            $price,
            'active',
            $now,
            $expiresAt,
            $now,
            '2.0.0',
            'Initial local installation (30-day Standard trial)',
        ]);
        $id = (int) $pdo->lastInsertId();
        pos_set_setting($pdo, 'installation_uid', $uid);
        pos_set_setting($pdo, 'active_license_key', $licenseKey);
        pos_log_license_event($pdo, $id, 'installed', "Initial installation registered on {$host} (Standard Monthly trial)", 'System');

        $stmt = $pdo->prepare('SELECT * FROM license_installations WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch() ?: null;
    } else {
        $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $update = $pdo->prepare('UPDATE license_installations SET last_seen_at = ?, domain_host = ? WHERE id = ?');
        $update->execute([$now, $host, (int) $row['id']]);
        $row['last_seen_at'] = $now;
    }

    return $row;
}

function pos_license_status_payload(PDO $pdo): array
{
    $plans = pos_plans_catalog();
    $install = pos_ensure_local_installation($pdo);

    if (!$install) {
        return [
            'tables_ready' => false,
            'installation_uid' => 'UNREGISTERED',
            'license_key' => '',
            'plan_tier' => 'standard',
            'plan_name' => 'Standard',
            'billing_cycle' => 'monthly',
            'price_pkr' => 4500,
            'status' => 'active',
            'is_active' => true,
            'is_expired' => false,
            'expires_at' => null,
            'days_remaining' => 30,
            'modules' => $plans['standard']['modules'],
            'plans' => array_values($plans),
        ];
    }

    $expiresTs = strtotime((string) $install['expires_at']) ?: 0;
    $nowTs = time();
    $isExpired = $expiresTs > 0 && $expiresTs < $nowTs;
    $effectiveStatus = (string) $install['status'];
    if ($effectiveStatus === 'active' && $isExpired) {
        $effectiveStatus = 'expired';
    }
    $tier = (string) $install['plan_tier'];
    if (!isset($plans[$tier])) {
        $tier = 'standard';
    }
    $daysRemaining = $expiresTs > 0 ? (int) ceil(($expiresTs - $nowTs) / 86400) : 0;

    return [
        'tables_ready' => true,
        'id' => (int) $install['id'],
        'installation_uid' => (string) $install['installation_uid'],
        'company_name' => (string) $install['company_name'],
        'domain_host' => (string) ($install['domain_host'] ?? ''),
        'license_key' => (string) $install['license_key'],
        'plan_tier' => $tier,
        'plan_name' => $plans[$tier]['name'],
        'billing_cycle' => (string) $install['billing_cycle'],
        'price_pkr' => (float) $install['price_pkr'],
        'status' => $effectiveStatus,
        'is_active' => $effectiveStatus === 'active',
        'is_expired' => $isExpired,
        'activated_at' => $install['activated_at'],
        'expires_at' => $install['expires_at'],
        'last_seen_at' => $install['last_seen_at'],
        'days_remaining' => max(0, $daysRemaining),
        'modules' => $plans[$tier]['modules'],
        'plans' => array_values($plans),
    ];
}

function pos_portal_current_admin(): ?array
{
    pos_session_start();
    return isset($_SESSION['license_portal_admin']) && is_array($_SESSION['license_portal_admin'])
        ? $_SESSION['license_portal_admin']
        : null;
}

function pos_portal_require_auth(): array
{
    $admin = pos_portal_current_admin();
    if (!$admin) {
        pos_json_error(401, 'Company license portal sign-in required');
    }
    return $admin;
}

function pos_portal_is_configured(PDO $pdo): bool
{
    return pos_get_setting($pdo, 'company_portal_admin_hash') !== '';
}

function pos_require_module(PDO $pdo, string $module): array
{
    $status = pos_license_status_payload($pdo);
    if (in_array($module, ['admin', 'overview'], true)) {
        return $status;
    }
    if (!$status['is_active']) {
        pos_json_error(403, 'Your software license is ' . strtoupper((string) $status['status']) . '. Activate or renew your license in Administration.');
    }
    if (!in_array($module, $status['modules'], true)) {
        pos_json_error(403, 'The ' . $module . ' module is not included in your ' . $status['plan_name'] . ' plan.');
    }
    return $status;
}
