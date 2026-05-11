<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getAuthUser();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    jsonResponse(['error' => 'ID is required'], 400);
}

$db = getDB();
$stmt = $db->prepare("DELETE FROM calculations WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user['id']]);

if ($stmt->rowCount() === 0) {
    jsonResponse(['error' => 'Calculation not found'], 404);
}

jsonResponse(['message' => 'Deleted']);
