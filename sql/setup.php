<?php
// Run this once to create the database and tables.
// Usage: php sql/setup.php

$host = '127.0.0.1';
$port = '3306';
$user = 'root';
$pass = '';

try {
    // Connect without database to create it
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS print3d CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE print3d");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'customer',
            auth_token VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS filaments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(100) NOT NULL,
            color VARCHAR(100) NOT NULL,
            stock_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
            price_per_kg DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS calculations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            filament_id INT NOT NULL,
            input_values JSON NOT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (filament_id) REFERENCES filaments(id)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->execute(['machine_cost_per_hour', '5.00']);
    $stmt->execute(['labor_cost_per_hour', '10.00']);
    $stmt->execute(['default_margin', '20']);
    $stmt->execute(['cost_per_minute', '0.25']);
    $stmt->execute(['machine_cost_per_minute', '0.08']);

    // Seed admin (password: admin123)
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (email, password_hash, full_name, role) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['admin@print3d.com', $hash, 'Admin']);

    // Seed filaments
    $stmt = $pdo->prepare("INSERT IGNORE INTO filaments (id, type, color, stock_kg, price_per_kg) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([1, 'PLA', '#ffffff', 10.00, 25.00]);
    $stmt->execute([2, 'PLA', '#222222', 8.50, 25.00]);
    $stmt->execute([3, 'PETG', '#e0e0e0', 5.00, 35.00]);

    echo "Database setup complete!\n";
    echo "Admin: admin@print3d.com / admin123\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
