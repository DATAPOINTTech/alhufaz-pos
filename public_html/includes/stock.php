<?php

declare(strict_types=1);

/**
 * Atomically adjusts product stock_qty and records an audit row in stock_movements.
 * Caller must already hold an active PDO transaction.
 */
function pos_adjust_product_stock(
    PDO $pdo,
    int $productId,
    float $delta,
    string $movementType,
    ?string $referenceType = null,
    ?int $referenceId = null,
    ?string $notes = null,
    ?int $userId = null
): float {
    $stmt = $pdo->prepare('SELECT id, name, stock_qty FROM products WHERE id = ? FOR UPDATE');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        throw new RuntimeException('Product not found for stock adjustment');
    }

    $current = (float) $product['stock_qty'];
    $next = round($current + $delta, 2);
    if ($next < -0.000001) {
        throw new RuntimeException('Insufficient stock for ' . $product['name']);
    }
    $next = max(0.0, $next);

    $update = $pdo->prepare('UPDATE products SET stock_qty = ? WHERE id = ?');
    $update->execute([number_format($next, 2, '.', ''), $productId]);

    try {
        $log = $pdo->prepare(
            'INSERT INTO stock_movements
             (product_id, movement_type, quantity_delta, balance_after, reference_type, reference_id, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $log->execute([
            $productId,
            $movementType,
            number_format($delta, 2, '.', ''),
            number_format($next, 2, '.', ''),
            $referenceType,
            $referenceId,
            $notes !== null ? substr($notes, 0, 255) : null,
            $userId,
        ]);
    } catch (Throwable $e) {
        // If stock_movements table hasn't been migrated yet, fail gracefully only if table is absent
        if (strpos($e->getMessage(), 'stock_movements') === false) {
            throw $e;
        }
    }

    return $next;
}
