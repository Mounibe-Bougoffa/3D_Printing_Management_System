<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getAuthUser();
$data = json_decode(file_get_contents('php://input'), true);

$filamentId = (int)($data['filament_id'] ?? 0);
$weight = (float)($data['weight'] ?? 0);
$time = (float)($data['time'] ?? 0);
$saveFavorite = !empty($data['save']);

if (!$filamentId || $weight <= 0) {
    jsonResponse(['error' => 'Filament and weight are required'], 400);
}

$db = getDB();

$stmt = $db->prepare("SELECT id, type, color, price_per_kg, stock_kg FROM filaments WHERE id = ?");
$stmt->execute([$filamentId]);
$filament = $stmt->fetch();

if (!$filament) {
    jsonResponse(['error' => 'Filament not found'], 404);
}

$materialCost = ($weight / 1000) * $filament['price_per_kg'];
$printCost = $time * 2;
$totalPrice = round($materialCost + $printCost, 2);

$inputValues = json_encode([
    'weight_g' => $weight,
    'time_hrs' => $time
]);

$calcId = null;
if ($saveFavorite) {
    $stmt = $db->prepare("INSERT INTO calculations (user_id, filament_id, input_values, total_price) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user['id'], $filamentId, $inputValues, $totalPrice]);
    $calcId = $db->lastInsertId();
}

jsonResponse([
    'id' => $calcId,
    'filament_id' => $filament['id'],
    'filament' => $filament['type'] . ' - ' . $filament['color'],
    'weight_g' => $weight,
    'time_hrs' => $time,
    'material_cost' => round($materialCost, 2),
    'print_cost' => round($printCost, 2),
    'total_price' => $totalPrice,
    'saved' => $saveFavorite
]);
