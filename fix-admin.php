<?php
// Run this once to fix the admin password
// Usage: php fix-admin.php
// Then place this file in C:\xampp\htdocs\mounibe2\ and visit:
// http://localhost/mounibe2/fix-admin.php

require_once __DIR__ . '/config/database.php';

$db = getDB();

$email = 'admin@print3d.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Delete old admin if exists, re-insert with correct hash
$db->exec("DELETE FROM users WHERE email = '$email'");
$stmt = $db->prepare("INSERT INTO users (email, password_hash, full_name, role) VALUES (?, ?, 'Admin', 'admin')");
$stmt->execute([$email, $hash]);

echo "Admin password fixed!<br>";
echo "Email: admin@print3d.com<br>";
echo "Password: admin123<br>";
echo "Hash: " . $hash . "<br>";
echo "<a href='public/login.html'>Go to Login</a>";
