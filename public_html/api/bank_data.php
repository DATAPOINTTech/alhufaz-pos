<?php

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/licensing.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pos_json_error(405, 'Method not allowed');
}
pos_require_admin();
pos_require_module(db(), 'bank');

try {
    $accountId = filter_var($_GET['account_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$accountId || $accountId < 1) {
        throw new InvalidArgumentException('Choose a bank account');
    }
    $start = (string) ($_GET['start'] ?? date('Y-m-01'));
    $end = (string) ($_GET['end'] ?? date('Y-m-d'));
    foreach ([$start, $end] as $date) {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Use YYYY-MM-DD dates');
        }
    }
    if ($end < $start) {
        throw new InvalidArgumentException('Period end must be on or after the start date');
    }

    $pdo = db();
    $accountStmt = $pdo->prepare(
        'SELECT id, name, account_number, opening_balance
         FROM cash_accounts WHERE id = ? AND account_type = ?'
    );
    $accountStmt->execute([$accountId, 'Bank']);
    $account = $accountStmt->fetch();
    if (!$account) {
        throw new InvalidArgumentException('Bank account was not found');
    }

    $linesStmt = $pdo->prepare(
        'SELECT id, transaction_date, description, reference, amount, match_status,
                matched_transaction_id
         FROM bank_statement_lines
         WHERE cash_account_id = ? AND transaction_date BETWEEN ? AND ?
         ORDER BY transaction_date DESC, id DESC'
    );
    $linesStmt->execute([$accountId, $start, $end]);

    $transactionsStmt = $pdo->prepare(
        "SELECT t.id, t.transaction_date, t.direction, t.amount, t.description, t.reference
         FROM account_transactions t
         WHERE t.cash_account_id = ? AND t.transaction_date BETWEEN ? AND ?
           AND NOT EXISTS (
             SELECT 1 FROM bank_statement_lines b
             WHERE b.matched_transaction_id = t.id AND b.match_status = 'matched'
           )
         ORDER BY t.transaction_date DESC, t.id DESC LIMIT 500"
    );
    $transactionsStmt->execute([$accountId, $start, $end]);

    $ledgerStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN direction = 'credit' THEN amount ELSE -amount END), 0)
         FROM account_transactions WHERE cash_account_id = ? AND transaction_date <= ?"
    );
    $ledgerStmt->execute([$accountId, $end]);
    $ledgerBalance = round((float) $account['opening_balance'] + (float) $ledgerStmt->fetchColumn(), 2);

    $historyStmt = $pdo->prepare(
        'SELECT id, period_start, period_end, statement_closing_balance,
                ledger_closing_balance, difference, status, reconciled_at
         FROM bank_reconciliations WHERE cash_account_id = ?
         ORDER BY period_end DESC LIMIT 20'
    );
    $historyStmt->execute([$accountId]);

    echo json_encode([
        'success' => true,
        'data' => [
            'account' => $account,
            'lines' => $linesStmt->fetchAll(),
            'transactions' => $transactionsStmt->fetchAll(),
            'ledger_balance' => $ledgerBalance,
            'reconciliations' => $historyStmt->fetchAll(),
        ],
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('Bank reconciliation data load failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load bank reconciliation data']);
}
