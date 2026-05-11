<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getAuthUser();
if ($user['role'] !== 'admin') {
    jsonResponse(['error' => 'Forbidden'], 403);
}

$db = getDB();

$usersCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$calcCount = $db->query("SELECT COUNT(*) FROM calculations")->fetchColumn();
$revenue = $db->query("SELECT COALESCE(SUM(total_price), 0) FROM calculations")->fetchColumn();
$stock = $db->query("SELECT COALESCE(SUM(stock_kg), 0) FROM filaments")->fetchColumn();

$mostUsed = $db->query("
    SELECT f.type, f.color, COUNT(*) as cnt
    FROM calculations c
    JOIN filaments f ON f.id = c.filament_id
    GROUP BY f.id
    ORDER BY cnt DESC
    LIMIT 1
")->fetch();

jsonResponse([
    'users_count' => (int)$usersCount,
    'calculations_count' => (int)$calcCount,
    'revenue' => round((float)$revenue, 2),
    'remaining_stock' => (float)$stock,
    'most_used_filament' => $mostUsed ? $mostUsed['type'] . ' - ' . $mostUsed['color'] : 'N/A'
]);
