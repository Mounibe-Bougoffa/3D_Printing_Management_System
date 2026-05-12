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

$settings = getSettings();
$machinePrice = (float)($settings['machine_price'] ?? 2150);
$lifespanYears = (float)($settings['machine_lifespan_years'] ?? 4);
$hoursPerYear = (float)($settings['hours_per_year'] ?? 2000);
$powerKW = (float)($settings['power_kw'] ?? 0.6);
$electricityPrice = (float)($settings['electricity_price_per_kwh'] ?? 0.472);
$overheadPct = (float)($settings['overhead_pct'] ?? 20);
$marginPct = (float)($settings['margin_pct'] ?? 50);

foreach ($calculations as &$calc) {
    $inputs = json_decode($calc['input_values'], true);
    $weight = $inputs['weight_g'] ?? 0;
    $time = $inputs['time_hrs'] ?? 0;
    $quantity = max(1, (int)($inputs['quantity'] ?? 1));
    $matCost = ($weight / 1000) * $calc['price_per_kg'];
    $machineHourlyRate = $machinePrice / ($lifespanYears * $hoursPerYear);
    $machCost = $machineHourlyRate * $time;
    $elecCost = $powerKW * $time * $electricityPrice;
    $base = $matCost + $machCost + $elecCost;
    $withOverhead = $base * (1 + $overheadPct / 100);
    $costPerPiece = $withOverhead / $quantity;
    $calc['current_price'] = round($costPerPiece * (1 + $marginPct / 100), 3);
}
unset($calc);

jsonResponse(['calculations' => $calculations]);
