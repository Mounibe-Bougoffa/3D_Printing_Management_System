<?php
require_once __DIR__ . '/../_helpers.php';

$user = getAuthUser();
if ($user['role'] !== 'admin') {
    jsonResponse(['error' => 'Forbidden'], 403);
}

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// GET - list all filaments
if ($method === 'GET') {
    $stmt = $db->query("SELECT * FROM filaments ORDER BY type, color");
    jsonResponse(['filaments' => $stmt->fetchAll()]);
}

// POST - create filament
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $type = trim($data['type'] ?? '');
    $color = trim($data['color'] ?? '');
    $stock = (float)($data['stock_kg'] ?? 0);
    $price = (float)($data['price_per_kg'] ?? 0);

    if (!$type || !$color || $price <= 0) {
        jsonResponse(['error' => 'Type, color, and price are required'], 400);
    }

    $stmt = $db->prepare("INSERT INTO filaments (type, color, stock_kg, price_per_kg) VALUES (?, ?, ?, ?)");
    $stmt->execute([$type, $color, $stock, $price]);

    jsonResponse([
        'message' => 'Filament created',
        'id' => $db->lastInsertId()
    ], 201);
}

// PUT - update filament
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int)($data['id'] ?? 0);

    if (!$id) {
        jsonResponse(['error' => 'ID is required'], 400);
    }

    $fields = [];
    $params = [];

    if (isset($data['type'])) {
        $fields[] = 'type = ?';
        $params[] = trim($data['type']);
    }
    if (isset($data['color'])) {
        $fields[] = 'color = ?';
        $params[] = trim($data['color']);
    }
    if (isset($data['stock_kg'])) {
        $fields[] = 'stock_kg = ?';
        $params[] = (float)$data['stock_kg'];
    }
    if (isset($data['price_per_kg'])) {
        $fields[] = 'price_per_kg = ?';
        $params[] = (float)$data['price_per_kg'];
    }

    if (empty($fields)) {
        jsonResponse(['error' => 'No fields to update'], 400);
    }

    $params[] = $id;
    $stmt = $db->prepare("UPDATE filaments SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);

    jsonResponse(['message' => 'Filament updated']);
}

// DELETE - delete filament
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);

    if (!$id) {
        jsonResponse(['error' => 'ID is required'], 400);
    }

    $stmt = $db->prepare("DELETE FROM filaments WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(['error' => 'Filament not found'], 404);
    }

    jsonResponse(['message' => 'Filament deleted']);
}

jsonResponse(['error' => 'Method not allowed'], 405);
