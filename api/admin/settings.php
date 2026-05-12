<?php
require_once __DIR__ . '/../_helpers.php';

$user = getAuthUser();
if ($user['role'] !== 'admin') {
    jsonResponse(['error' => 'Forbidden'], 403);
}

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings ORDER BY id");
    $rows = $stmt->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    jsonResponse(['settings' => $settings]);
}

if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data)) {
        jsonResponse(['error' => 'No settings provided'], 400);
    }

    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    foreach ($data as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    jsonResponse(['message' => 'Settings saved']);
}

jsonResponse(['error' => 'Method not allowed'], 405);
