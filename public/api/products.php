<?php
declare(strict_types=1);

/**
 * ITCS333 A5 –— products CRUD API.
 * Uses db() from src/db.php and prepared statements for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function respond(int $code, $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function findProduct(PDO $pdo, int $id)
{
    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function validate(array $input): array
{
    $errors = [];

    $name = isset($input['name']) ? trim((string) $input['name']) : '';
    if ($name === '' || strlen($name) > 100) {
        $errors['name'] = 'name is required (1-100 chars)';
    }

    if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
        $errors['price'] = 'price must be a number >= 0';
    }

    if (isset($input['stock']) && (filter_var($input['stock'], FILTER_VALIDATE_INT) === false || $input['stock'] < 0)) {
        $errors['stock'] = 'stock must be an integer >= 0';
    }

    return $errors;
}

// id is only valid if it's a positive integer, anything else is treated as not found
$id = null;
if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        respond(404, ['error' => 'not found']);
    }
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($method) {
    case 'GET':
        if ($id === null) {
            $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products ORDER BY id');
            $stmt->execute();
            respond(200, $stmt->fetchAll());
        }
        $product = findProduct($pdo, $id);
        if (!$product) {
            respond(404, ['error' => 'not found']);
        }
        respond(200, $product);

    case 'POST':
        $errors = validate($input);
        if ($errors) {
            respond(422, ['error' => 'validation', 'fields' => $errors]);
        }
        $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
        $stmt->execute([trim($input['name']), (float) $input['price'], (int) ($input['stock'] ?? 0)]);
        respond(201, findProduct($pdo, (int) $pdo->lastInsertId()));

    case 'PUT':
        if ($id === null || !findProduct($pdo, $id)) {
            respond(404, ['error' => 'not found']);
        }
        $errors = validate($input);
        if ($errors) {
            respond(422, ['error' => 'validation', 'fields' => $errors]);
        }
        $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
        $stmt->execute([trim($input['name']), (float) $input['price'], (int) ($input['stock'] ?? 0), $id]);
        respond(200, findProduct($pdo, $id));

    case 'DELETE':
        if ($id === null || !findProduct($pdo, $id)) {
            respond(404, ['error' => 'not found']);
        }
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        respond(200, ['deleted' => true]);

    default:
        respond(405, ['error' => 'method not allowed']);
}
