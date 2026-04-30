-- ============================================
-- ADD THIS TO YOUR EXISTING parking_system DB
-- Run this in phpMyAdmin → SQL tab
-- ============================================

USE parking_system;

-- Users table: linked to a vehicle via vehicle_number
CREATE TABLE IF NOT EXISTS users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,       -- stored as SHA2 hash
    vehicle_number VARCHAR(20)  NOT NULL,       -- must match vehicles table
    contact        VARCHAR(15)  NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample user (password: user123)
-- SHA2('user123', 256) = the hash below
INSERT INTO users (full_name, email, password, vehicle_number, contact)
VALUES (
    'Rahul Sharma',
    'rahul@example.com',
    SHA2('user123', 256),
    'MH04AB1234',
    '9876543210'
);
