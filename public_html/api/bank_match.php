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
        throw new InvalidArgumentException('Invalid matching request');
    }
    $action = (string) ($input['action'] ?? '');
    $lineId = filter_var($input['statement_line_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$lineId || $lineId < 1) {
        throw new InvalidArgumentException('Choose a statement line');
    }

    $pdo = db();
    $pdo->beginTransaction();
    $lineStmt = $pdo->prepare(
        'SELECT id, cash_account_id, amount, match_status
         FROM bank_statement_lines WHERE id = ? FOR UPDATE'
    );
    $lineStmt->execute([$lineId]);
    $line = $lineStmt->fetch();
    if (!$line || $line['match_status'] !== 'unmatched') {
        throw new InvalidArgumentException('Statement line is unavailable or already processed');
    }
    $closedStmt = $pdo->prepare(
        'SELECT reconciliation_id FROM bank_reconciliation_lines WHERE statement_line_id = ?'
    );
    $closedStmt->execute([$lineId]);
    if ($closedStmt->fetchColumn()) {
        throw new InvalidArgumentException('A finalized statement line cannot be changed');
    }

    if ($action === 'match') {
        $transactionId = filter_var($input['transaction_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$transactionId || $transactionId < 1) {
            throw new InvalidArgumentException('Choose a ledger transaction');
        }
        $transactionStmt = $pdo->prepare(
            'SELECT id, cash_account_id, direction, amount
             FROM account_transactions WHERE id = ? FOR UPDATE'
        );
        $transactionStmt->execute([$transactionId]);
        $transaction = $transactionStmt->fetch();
        if (!$transaction || (int) $transaction['cash_account_id'] !== (int) $line['cash_account_id']) {
            throw new InvalidArgumentException('Ledger transaction is unavailable for this account');
        }
        $signedAmount = (float) $transaction['amount']
            * ($transaction['direction'] === 'credit' ? 1 : -1);
        if (round($signedAmount, 2) !== round((float) $line['amount'], 2)) {
            throw new InvalidArgumentException('Statement and ledger amounts must match exactly');
        }
        $stmt = $pdo->prepare(
            "UPDATE bank_statement_lines
             SET matched_transaction_id = ?, match_status = 'matched' WHERE id = ?"
        );
        $stmt->execute([$transactionId, $lineId]);
    } elseif ($action === 'post_adjustment') {
        $direction = (float) $line['amount'] > 0 ? 'credit' : 'debit';
        $amount = abs((float) $line['amount']);
        $userId = (int) pos_current_user()['id'];
        $transactionStmt = $pdo->prepare(
            'INSERT INTO account_transactions
             (cash_account_id, transaction_date, direction, amount, description, reference, created_by)
             SELECT cash_account_id, transaction_date, ?, ?, description, reference, ?
             FROM bank_statement_lines WHERE id = ?'
        );
        $transactionStmt->execute([
            $direction,
            number_format($amount, 2, '.', ''),
            $userId,
            $lineId,
        ]);
        $transactionId = (int) $pdo->lastInsertId();
        $stmt = $pdo->prepare(
            "UPDATE bank_statement_lines
             SET matched_transaction_id = ?, match_status = 'matched' WHERE id = ?"
        );
        $stmt->execute([$transactionId, $lineId]);
    } elseif ($action === 'ignore') {
        $stmt = $pdo->prepare(
            "UPDATE bank_statement_lines SET match_status = 'ignored' WHERE id = ?"
        );
        $stmt->execute([$lineId]);
    } else {
        throw new InvalidArgumentException('Unsupported statement action');
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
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
        echo json_encode(['success' => false, 'error' => 'Ledger transaction is already matched']);
    } else {
        error_log('Bank statement matching failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to match statement line']);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Bank statement matching failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to match statement line']);
}
