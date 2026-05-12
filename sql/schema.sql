-- Run this in phpMyAdmin or MySQL CLI to set up the database

CREATE DATABASE IF NOT EXISTS print3d CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE print3d;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer',
    auth_token VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS filaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(100) NOT NULL,
    color VARCHAR(100) NOT NULL,
    stock_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
    price_per_kg DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS calculations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    filament_id INT NOT NULL,
    input_values JSON NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (filament_id) REFERENCES filaments(id)
);

-- Seed admin (password: admin123)
INSERT IGNORE INTO users (email, password_hash, full_name, role)
VALUES ('admin@print3d.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin');
-- NOTE: If login fails, run fix-admin.php to generate the correct password hash

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('machine_price', '2150'),
('machine_lifespan_years', '4'),
('hours_per_year', '2000'),
('power_kw', '0.6'),
('electricity_price_per_kwh', '0.472'),
('overhead_pct', '20'),
('margin_pct', '50');

-- Seed filaments
INSERT IGNORE INTO filaments (id, type, color, stock_kg, price_per_kg) VALUES
(1, 'PLA', '#ffffff', 10.00, 25.00),
(2, 'PLA', '#222222', 8.50, 25.00),
(3, 'PETG', '#e0e0e0', 5.00, 35.00);
