<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getAuthUser();

$db = getDB();
$stmt = $db->prepare("
    SELECT c.id, c.input_values, c.total_price, c.created_at,
           f.type AS filament_type, f.color AS filament_color, f.price_per_kg
    FROM calculations c
    JOIN filaments f ON f.id = c.filament_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user['id']]);
$calculations = $stmt->fetchAll();

// Recalculate with current prices
foreach ($calculations as &$calc) {
    $inputs = json_decode($calc['input_values'], true);
    $weight = $inputs['weight_g'] ?? 0;
    $time = $inputs['time_hrs'] ?? 0;
    $calc['current_price'] = round(($weight / 1000) * $calc['price_per_kg'] + $time * 2, 2);
}
unset($calc);

jsonResponse(['calculations' => $calculations]);
