<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_module(db(), 'bank');
pos_require_csrf();

function statement_date(string $value): string
{
    $value = trim($value);
    foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
        $date = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
            return $date->format('Y-m-d');
        }
    }
    throw new InvalidArgumentException('Invalid statement date. Use YYYY-MM-DD or DD/MM/YYYY.');
}

function statement_amount(string $value): float
{
    $value = trim(str_replace(',', '', $value));
    if (!is_numeric($value)) {
        throw new InvalidArgumentException('Statement amount must be a signed number');
    }
    $amount = (float) $value;
    if (!is_finite($amount) || $amount == 0 || abs($amount) > 9999999999.99
        || abs($amount * 100 - round($amount * 100)) > 0.000001) {
        throw new InvalidArgumentException('Statement amount must be non-zero with up to 2 decimals');
    }
    return round($amount, 2);
}

try {
    $mode = (string) ($_POST['mode'] ?? '');
    $accountId = filter_var($_POST['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$accountId || $accountId < 1) {
        throw new InvalidArgumentException('Choose a bank account');
    }

    $pdo = db();
    $accountStmt = $pdo->prepare(
        'SELECT id FROM cash_accounts WHERE id = ? AND account_type = ? AND active = 1'
    );
    $accountStmt->execute([$accountId, 'Bank']);
    if (!$accountStmt->fetchColumn()) {
        throw new InvalidArgumentException('Active bank account was not found');
    }

    if ($mode === 'manual') {
        $date = statement_date((string) ($_POST['transaction_date'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $reference = trim((string) ($_POST['reference'] ?? ''));
        $amount = statement_amount((string) ($_POST['amount'] ?? ''));
        if ($description === '' || strlen($description) > 255 || strlen($reference) > 120) {
            throw new InvalidArgumentException('Enter a description up to 255 characters');
        }
        $pdo->beginTransaction();
        $lockAccount = $pdo->prepare(
            'SELECT id FROM cash_accounts WHERE id = ? AND account_type = ? AND active = 1 FOR UPDATE'
        );
        $lockAccount->execute([$accountId, 'Bank']);
        if (!$lockAccount->fetchColumn()) {
            throw new InvalidArgumentException('Active bank account was not found');
        }
        $closed = $pdo->prepare(
            'SELECT COUNT(*) FROM bank_reconciliations
             WHERE cash_account_id = ? AND period_start <= ? AND period_end >= ?'
        );
        $closed->execute([$accountId, $date, $date]);
        if ((int) $closed->fetchColumn() > 0) {
            throw new InvalidArgumentException('This date is part of a finalized reconciliation period');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO bank_statement_lines
             (cash_account_id, transaction_date, description, reference, amount, created_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $accountId,
            $date,
            $description,
            $reference ?: null,
            number_format($amount, 2, '.', ''),
            (int) pos_current_user()['id'],
        ]);
        $pdo->commit();
        echo json_encode(['success' => true, 'data' => ['imported' => 1]]);
        exit;
    }

    if ($mode !== 'csv') {
        throw new InvalidArgumentException('Choose CSV import or manual entry');
    }
    $file = $_FILES['statement_file'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Choose a valid CSV statement file');
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('CSV file must be smaller than 2 MB');
    }
    $handle = fopen((string) $file['tmp_name'], 'rb');
    if ($handle === false) {
        throw new InvalidArgumentException('Unable to read the uploaded CSV');
    }

    $header = fgetcsv($handle);
    if (!is_array($header)) {
        fclose($handle);
        throw new InvalidArgumentException('CSV must have a header row');
    }
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
    $columns = array_flip(array_map(
        static fn($column) => strtolower(trim((string) $column)),
        $header
    ));
    foreach (['date', 'description', 'reference', 'amount'] as $required) {
        if (!array_key_exists($required, $columns)) {
            fclose($handle);
            throw new InvalidArgumentException('CSV headers must include date, description, reference, amount');
        }
    }

    $rows = [];
    $rowNumber = 1;
    while (($row = fgetcsv($handle)) !== false) {
        $rowNumber++;
        if ($row === [null] || $row === []) {
            continue;
        }
        if (count($rows) >= 5000) {
            fclose($handle);
            throw new InvalidArgumentException('CSV is limited to 5,000 transactions per upload');
        }
        try {
            $date = statement_date((string) ($row[$columns['date']] ?? ''));
            $description = trim((string) ($row[$columns['description']] ?? ''));
            $reference = trim((string) ($row[$columns['reference']] ?? ''));
            $amount = statement_amount((string) ($row[$columns['amount']] ?? ''));
            if ($description === '' || strlen($description) > 255 || strlen($reference) > 120) {
                throw new InvalidArgumentException('Description or reference length is invalid');
            }
            $rows[] = [$date, $description, $reference ?: null, number_format($amount, 2, '.', '')];
        } catch (InvalidArgumentException $e) {
            fclose($handle);
            throw new InvalidArgumentException('CSV row ' . $rowNumber . ': ' . $e->getMessage());
        }
    }
    fclose($handle);

    if (!$rows) {
        throw new InvalidArgumentException('CSV contains no transaction rows');
    }

    $pdo->beginTransaction();
    $lockAccount = $pdo->prepare(
        'SELECT id FROM cash_accounts WHERE id = ? AND account_type = ? AND active = 1 FOR UPDATE'
    );
    $lockAccount->execute([$accountId, 'Bank']);
    if (!$lockAccount->fetchColumn()) {
        throw new InvalidArgumentException('Active bank account was not found');
    }
    $userId = (int) pos_current_user()['id'];
    $filename = basename((string) ($file['name'] ?? 'bank-statement.csv'));
    $filename = substr(preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename), 0, 255);
    $importStmt = $pdo->prepare(
        'INSERT INTO statement_imports (cash_account_id, filename, file_hash, imported_by)
         VALUES (?, ?, ?, ?)'
    );
    $fileHash = hash_file('sha256', (string) $file['tmp_name']);
    if (!is_string($fileHash)) {
        throw new RuntimeException('Unable to verify uploaded CSV file');
    }
    $importStmt->execute([$accountId, $filename, $fileHash, $userId]);
    $importId = (int) $pdo->lastInsertId();
    $closed = $pdo->prepare(
        'SELECT COUNT(*) FROM bank_reconciliations
         WHERE cash_account_id = ? AND period_start <= ? AND period_end >= ?'
    );
    $lineStmt = $pdo->prepare(
        'INSERT INTO bank_statement_lines
         (cash_account_id, import_id, transaction_date, description, reference, amount, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($rows as $row) {
        $closed->execute([$accountId, $row[0], $row[0]]);
        if ((int) $closed->fetchColumn() > 0) {
            throw new InvalidArgumentException('CSV includes a date from a finalized reconciliation period: ' . $row[0]);
        }
        $lineStmt->execute([$accountId, $importId, $row[0], $row[1], $row[2], $row[3], $userId]);
    }
    $pdo->commit();

    echo json_encode(['success' => true, 'data' => ['imported' => count($rows)]]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'This exact CSV file was already imported for the selected account']);
    } else {
        error_log('Bank statement import failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to import statement']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Bank statement import failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to import statement']);
}
