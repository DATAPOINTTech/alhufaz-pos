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
        throw new InvalidArgumentException('Invalid category details');
    }
    $action = (string) ($input['action'] ?? 'save');
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    $pdo = db();

    if ($action === 'delete') {
        if (!$id || $id < 1) {
            throw new InvalidArgumentException('Choose a category to remove');
        }
        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('Category was not found');
        }
        echo json_encode(['success' => true]);
        exit;
    }

    $name = trim((string) ($input['name'] ?? ''));
    $color = trim((string) ($input['color_code'] ?? '#3b82f6'));
    if ($name === '' || strlen($name) > 100) {
        throw new InvalidArgumentException('Category name is required and must be 100 characters or fewer');
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        throw new InvalidArgumentException('Choose a valid 6-digit category color');
    }

    if ($id) {
        $stmt = $pdo->prepare('UPDATE categories SET name = ?, color_code = ? WHERE id = ?');
        $stmt->execute([$name, $color, $id]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) {
                throw new InvalidArgumentException('Category was not found');
            }
        }
        $categoryId = $id;
    } else {
        $stmt = $pdo->prepare('INSERT INTO categories (name, color_code) VALUES (?, ?)');
        $stmt->execute([$name, $color]);
        $categoryId = (int) $pdo->lastInsertId();
    }

    echo json_encode(['success' => true, 'data' => ['id' => $categoryId]]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'A category with this name already exists']);
    } else {
        error_log('Category save failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Unable to save category']);
    }
} catch (Throwable $e) {
    error_log('Category save failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save category']);
}
