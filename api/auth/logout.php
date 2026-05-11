<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getAuthUser();

$db = getDB();
$stmt = $db->prepare("UPDATE users SET auth_token = NULL WHERE id = ?");
$stmt->execute([$user['id']]);

jsonResponse(['message' => 'Logged out successfully']);
