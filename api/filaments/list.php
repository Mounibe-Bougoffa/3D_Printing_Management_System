<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$db = getDB();
$stmt = $db->query("SELECT id, type, color, stock_kg, price_per_kg FROM filaments ORDER BY type, color");
$filaments = $stmt->fetchAll();

jsonResponse(['filaments' => $filaments]);
