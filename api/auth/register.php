<?php
require_once __DIR__ . '/../_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);

$fullName = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$fullName || !$email || !$password) {
    jsonResponse(['error' => 'All fields are required'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['error' => 'Invalid email'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['error' => 'Password must be at least 6 characters'], 400);
}

$db = getDB();

$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(['error' => 'Email already registered'], 400);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$token = bin2hex(random_bytes(32));

$stmt = $db->prepare("INSERT INTO users (email, password_hash, full_name, role, auth_token) VALUES (?, ?, ?, 'customer', ?)");
$stmt->execute([$email, $hash, $fullName, $token]);

jsonResponse([
    'message' => 'Registration successful',
    'token' => $token,
    'user' => [
        'id' => $db->lastInsertId(),
        'email' => $email,
        'full_name' => $fullName,
        'role' => 'customer'
    ]
], 201);
