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

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        throw new InvalidArgumentException('Invalid reconciliation details');
    }
    $accountId = filter_var($input['cash_account_id'] ?? null, FILTER_VALIDATE_INT);
    $start = (string) ($input['period_start'] ?? '');
    $end = (string) ($input['period_end'] ?? '');
    $closingRaw = $input['statement_closing_balance'] ?? null;
    $notes = trim((string) ($input['notes'] ?? ''));
    if (!$accountId || $accountId < 1) {
        throw new InvalidArgumentException('Choose a bank account');
    }
    foreach ([$start, $end] as $date) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Use YYYY-MM-DD dates');
        }
    }
    if ($end < $start) {
        throw new InvalidArgumentException('Period end must be on or after the start date');
    }
    if (!is_numeric($closingRaw)) {
        throw new InvalidArgumentException('Statement closing balance must be a number');
    }
    $closing = (float) $closingRaw;
    if (!is_finite($closing) || abs($closing) > 9999999999.99
        || abs($closing * 100 - round($closing * 100)) > 0.000001 || strlen($notes) > 1000) {
        throw new InvalidArgumentException('Closing balance or notes are invalid');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $accountStmt = $pdo->prepare(
        'SELECT id, opening_balance FROM cash_accounts WHERE id = ? AND account_type = ? FOR UPDATE'
    );
    $accountStmt->execute([$accountId, 'Bank']);
    $account = $accountStmt->fetch();
    if (!$account) {
        throw new InvalidArgumentException('Bank account was not found');
    }

    $overlapStmt = $pdo->prepare(
        'SELECT id FROM bank_reconciliations
         WHERE cash_account_id = ? AND period_start <= ? AND period_end >= ? LIMIT 1'
    );
    $overlapStmt->execute([$accountId, $end, $start]);
    if ($overlapStmt->fetchColumn()) {
        throw new InvalidArgumentException('This period overlaps a previously finalized reconciliation');
    }

    $unmatchedStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM bank_statement_lines
         WHERE cash_account_id = ? AND transaction_date BETWEEN ? AND ?
           AND match_status = 'unmatched'"
    );
    $unmatchedStmt->execute([$accountId, $start, $end]);
    if ((int) $unmatchedStmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('Match or explicitly ignore all statement lines before finalizing');
    }

    $ledgerStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END), 0)
         FROM account_transactions WHERE cash_account_id = ? AND transaction_date <= ?"
    );
    $ledgerStmt->execute([$accountId, $end]);
    $ledger = round((float) $account['opening_balance'] + (float) $ledgerStmt->fetchColumn(), 2);
    $difference = round($closing - $ledger, 2);
    $status = abs($difference) < 0.005 ? 'Balanced' : 'Variance';
    if ($status === 'Variance' && $notes === '') {
        throw new InvalidArgumentException('Add a note explaining the variance before finalizing');
    }

    $userId = (int) pos_current_user()['id'];
    $stmt = $pdo->prepare(
        'INSERT INTO bank_reconciliations
         (cash_account_id, period_start, period_end, statement_closing_balance,
          ledger_closing_balance, difference, status, notes, reconciled_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $accountId,
        $start,
        $end,
        number_format($closing, 2, '.', ''),
        number_format($ledger, 2, '.', ''),
        number_format($difference, 2, '.', ''),
        $status,
        $notes ?: null,
        $userId,
    ]);
    $reconciliationId = (int) $pdo->lastInsertId();
    $lines = $pdo->prepare(
        'INSERT INTO bank_reconciliation_lines (reconciliation_id, statement_line_id)
         SELECT ?, id FROM bank_statement_lines
         WHERE cash_account_id = ? AND transaction_date BETWEEN ? AND ?'
    );
    $lines->execute([$reconciliationId, $accountId, $start, $end]);
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $reconciliationId,
            'status' => $status,
            'ledger_closing_balance' => $ledger,
            'difference' => $difference,
        ],
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Bank reconciliation finalization failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to finalize bank reconciliation']);
}
