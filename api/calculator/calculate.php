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
$quantity = max(1, (int)($data['quantity'] ?? 1));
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

$settings = getSettings();
$machinePrice = (float)($settings['machine_price'] ?? 2150);
$lifespanYears = (float)($settings['machine_lifespan_years'] ?? 4);
$hoursPerYear = (float)($settings['hours_per_year'] ?? 2000);
$powerKW = (float)($settings['power_kw'] ?? 0.6);
$electricityPrice = (float)($settings['electricity_price_per_kwh'] ?? 0.472);
$overheadPct = (float)($settings['overhead_pct'] ?? 20);
$marginPct = (float)($settings['margin_pct'] ?? 50);

// Étape 1: Coûts de Base
$materialCost = ($weight / 1000) * $filament['price_per_kg'];
$machineHourlyRate = $machinePrice / ($lifespanYears * $hoursPerYear);
$machineCost = $machineHourlyRate * $time;
$electricityCost = $powerKW * $time * $electricityPrice;
$baseTotal = $materialCost + $machineCost + $electricityCost;

// Étape 2: Frais Généraux
$totalWithOverhead = $baseTotal * (1 + $overheadPct / 100);

// Étape 3: Prix de Vente
$costPerPiece = $totalWithOverhead / $quantity;
$finalPrice = round($costPerPiece * (1 + $marginPct / 100), 3);

$inputValues = json_encode([
    'weight_g' => $weight,
    'time_hrs' => $time,
    'quantity' => $quantity
]);

$calcId = null;
if ($saveFavorite) {
    $stmt = $db->prepare("INSERT INTO calculations (user_id, filament_id, input_values, total_price) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user['id'], $filamentId, $inputValues, $finalPrice]);
    $calcId = $db->lastInsertId();
}

jsonResponse([
    'id' => $calcId,
    'filament_id' => $filament['id'],
    'filament' => $filament['type'] . ' - ' . $filament['color'],
    'filament_price_per_kg' => (float)$filament['price_per_kg'],
    'weight_g' => $weight,
    'time_hrs' => $time,
    'quantity' => $quantity,
    // Step 1
    'material_cost' => round($materialCost, 3),
    'machine_hourly_rate' => round($machineHourlyRate, 3),
    'machine_cost' => round($machineCost, 3),
    'electricity_cost' => round($electricityCost, 3),
    'base_total' => round($baseTotal, 3),
    // Step 2
    'overhead_pct' => $overheadPct,
    'total_with_overhead' => round($totalWithOverhead, 3),
    // Step 3
    'cost_per_piece' => round($costPerPiece, 3),
    'margin_pct' => $marginPct,
    'final_price' => $finalPrice,
    'saved' => $saveFavorite
]);
