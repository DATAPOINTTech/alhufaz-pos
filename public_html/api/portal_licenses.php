<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

$admin = pos_portal_require_auth();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();
    if (!pos_licensing_tables_exist($pdo)) {
        pos_json_error(500, 'Licensing migration has not been imported yet. Run migrations/20261221_licensing_plans_i18n.sql.');
    }

    if ($method === 'GET') {
        // Ensure local installation appears in the registry
        pos_ensure_local_installation($pdo);

        $rows = $pdo->query(
            'SELECT * FROM license_installations ORDER BY created_at DESC, id DESC'
        )->fetchAll();

        $nowTs = time();
        $stats = [
            'total' => 0,
            'active' => 0,
            'disabled' => 0,
            'expired' => 0,
            'monthly_pkr' => 0.0,
            'yearly_pkr' => 0.0,
            'total_pkr' => 0.0,
        ];

        $installations = [];
        foreach ($rows as $row) {
            $expiresTs = strtotime((string) $row['expires_at']) ?: 0;
            $effectiveStatus = (string) $row['status'];
            if ($effectiveStatus === 'active' && $expiresTs > 0 && $expiresTs < $nowTs) {
                $effectiveStatus = 'expired';
            }
            $row['effective_status'] = $effectiveStatus;
            $row['price_pkr'] = (float) $row['price_pkr'];
            $row['days_remaining'] = $expiresTs > 0 ? max(0, (int) ceil(($expiresTs - $nowTs) / 86400)) : 0;

            $stats['total']++;
            $stats[$effectiveStatus] = ($stats[$effectiveStatus] ?? 0) + 1;
            if ($effectiveStatus === 'active') {
                if ($row['billing_cycle'] === 'yearly') {
                    $stats['yearly_pkr'] += $row['price_pkr'];
                } else {
                    $stats['monthly_pkr'] += $row['price_pkr'];
                }
                $stats['total_pkr'] += $row['price_pkr'];
            }
            $installations[] = $row;
        }

        $events = $pdo->query(
            'SELECT e.*, i.company_name, i.license_key
             FROM license_events e
             INNER JOIN license_installations i ON i.id = e.installation_id
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT 30'
        )->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'installations' => $installations,
                'events' => $events,
                'plans' => array_values(pos_plans_catalog()),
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
        throw new InvalidArgumentException('Invalid JSON payload');
    }
    $action = (string) ($input['action'] ?? '');
    $actor = (string) $admin['username'];

    if ($action === 'create') {
        $company = trim((string) ($input['company_name'] ?? ''));
        $host = trim((string) ($input['domain_host'] ?? ''));
        $contactName = trim((string) ($input['contact_name'] ?? ''));
        $contactPhone = trim((string) ($input['contact_phone'] ?? ''));
        $contactEmail = trim((string) ($input['contact_email'] ?? ''));
        $tier = (string) ($input['plan_tier'] ?? 'standard');
        $cycle = (string) ($input['billing_cycle'] ?? 'monthly');
        $notes = trim((string) ($input['notes'] ?? ''));

        if ($company === '' || strlen($company) > 150) {
            throw new InvalidArgumentException('Enter a valid company / branch name');
        }
        if (!in_array($tier, ['standard', 'pro', 'enterprise'], true)) {
            throw new InvalidArgumentException('Invalid plan tier');
        }
        if (!in_array($cycle, ['monthly', 'yearly'], true)) {
            throw new InvalidArgumentException('Invalid billing cycle');
        }

        $defaultPrice = pos_plan_price_pkr($tier, $cycle);
        $price = isset($input['price_pkr']) && is_numeric($input['price_pkr'])
            ? max(0.0, (float) $input['price_pkr'])
            : $defaultPrice;

        $uid = pos_generate_installation_uid();
        $licenseKey = pos_generate_license_key($tier);
        $now = new DateTimeImmutable();
        $expires = $cycle === 'yearly' ? $now->modify('+1 year') : $now->modify('+1 month');

        $stmt = $pdo->prepare(
            'INSERT INTO license_installations
             (installation_uid, company_name, domain_host, contact_name, contact_phone, contact_email, license_key, plan_tier, billing_cycle, price_pkr, status, activated_at, expires_at, app_version, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $uid,
            $company,
            $host !== '' ? $host : null,
            $contactName !== '' ? $contactName : null,
            $contactPhone !== '' ? $contactPhone : null,
            $contactEmail !== '' ? $contactEmail : null,
            $licenseKey,
            $tier,
            $cycle,
            $price,
            'active',
            $now->format('Y-m-d H:i:s'),
            $expires->format('Y-m-d H:i:s'),
            '2.0.0',
            $notes !== '' ? $notes : null,
        ]);
        $newId = (int) $pdo->lastInsertId();
        pos_log_license_event($pdo, $newId, 'issued', "Issued {$tier} ({$cycle}) license for {$company} — PKR " . number_format($price, 0), $actor);

        echo json_encode(['success' => true, 'data' => ['id' => $newId, 'license_key' => $licenseKey, 'installation_uid' => $uid]]);
        exit;
    }

    $id = (int) ($input['id'] ?? 0);
    if ($id <= 0) {
        throw new InvalidArgumentException('Valid installation ID is required');
    }

    $stmt = $pdo->prepare('SELECT * FROM license_installations WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        pos_json_error(404, 'Installation not found');
    }

    if ($action === 'activate') {
        $now = new DateTimeImmutable();
        $expiresTs = strtotime((string) $row['expires_at']) ?: 0;
        $newExpires = $expiresTs < time()
            ? ($row['billing_cycle'] === 'yearly' ? $now->modify('+1 year') : $now->modify('+1 month'))->format('Y-m-d H:i:s')
            : (string) $row['expires_at'];

        $update = $pdo->prepare('UPDATE license_installations SET status = ?, expires_at = ?, activated_at = COALESCE(activated_at, ?) WHERE id = ?');
        $update->execute(['active', $newExpires, $now->format('Y-m-d H:i:s'), $id]);
        pos_log_license_event($pdo, $id, 'activated', "License activated (expires {$newExpires})", $actor);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'disable') {
        $update = $pdo->prepare('UPDATE license_installations SET status = ? WHERE id = ?');
        $update->execute(['disabled', $id]);
        pos_log_license_event($pdo, $id, 'disabled', 'License disabled by company portal', $actor);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'renew') {
        $cycle = in_array((string) ($input['billing_cycle'] ?? ''), ['monthly', 'yearly'], true)
            ? (string) $input['billing_cycle']
            : (string) $row['billing_cycle'];
        $tier = (string) $row['plan_tier'];
        $baseTs = max(time(), strtotime((string) $row['expires_at']) ?: time());
        $baseDate = (new DateTimeImmutable())->setTimestamp($baseTs);
        $newExpires = ($cycle === 'yearly' ? $baseDate->modify('+1 year') : $baseDate->modify('+1 month'))->format('Y-m-d H:i:s');
        $price = pos_plan_price_pkr($tier, $cycle);

        $update = $pdo->prepare('UPDATE license_installations SET status = ?, billing_cycle = ?, price_pkr = ?, expires_at = ? WHERE id = ?');
        $update->execute(['active', $cycle, $price, $newExpires, $id]);
        pos_log_license_event($pdo, $id, 'renewed', "Renewed ({$cycle}) until {$newExpires} — PKR " . number_format($price, 0), $actor);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'change_plan') {
        $tier = (string) ($input['plan_tier'] ?? $row['plan_tier']);
        $cycle = (string) ($input['billing_cycle'] ?? $row['billing_cycle']);
        if (!in_array($tier, ['standard', 'pro', 'enterprise'], true)) {
            throw new InvalidArgumentException('Invalid plan tier');
        }
        if (!in_array($cycle, ['monthly', 'yearly'], true)) {
            throw new InvalidArgumentException('Invalid billing cycle');
        }
        $price = pos_plan_price_pkr($tier, $cycle);
        $update = $pdo->prepare('UPDATE license_installations SET plan_tier = ?, billing_cycle = ?, price_pkr = ? WHERE id = ?');
        $update->execute([$tier, $cycle, $price, $id]);
        pos_log_license_event($pdo, $id, 'plan_changed', "Plan updated to {$tier} ({$cycle}) — PKR " . number_format($price, 0), $actor);
        echo json_encode(['success' => true]);
        exit;
    }

    throw new InvalidArgumentException('Unknown license action');
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    error_log('Portal license management failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to process license request']);
}
