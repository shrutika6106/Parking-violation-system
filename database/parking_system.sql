-- ============================================
-- Parking Violation Management System
-- Database Setup SQL File
-- ============================================

-- Create and select the database
CREATE DATABASE IF NOT EXISTS parking_system;
USE parking_system;

-- ============================================
-- Table: vehicles
-- Stores vehicle owner info
-- ============================================
CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_name VARCHAR(100) NOT NULL,
    vehicle_number VARCHAR(20) NOT NULL UNIQUE,
    vehicle_type VARCHAR(50) NOT NULL,
    contact VARCHAR(15) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Table: violations
-- Stores each recorded violation
-- ============================================
CREATE TABLE IF NOT EXISTS violations (
    violation_id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    violation_type VARCHAR(100) NOT NULL,
    violation_date DATE NOT NULL,
    location VARCHAR(200) NOT NULL,
    fine_amount DECIMAL(10,2) NOT NULL,
    status ENUM('Unpaid','Paid') DEFAULT 'Unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE
);

-- ============================================
-- Table: payments
-- Stores payment records for violations
-- ============================================
CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    violation_id INT NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (violation_id) REFERENCES violations(violation_id) ON DELETE CASCADE
);

-- ============================================
-- Sample Data (Optional - for testing)
-- ============================================
INSERT INTO vehicles (owner_name, vehicle_number, vehicle_type, contact) VALUES
('Rahul Sharma', 'MH04AB1234', 'Car', '9876543210'),
('Priya Patil', 'MH12CD5678', 'Bike', '9123456780'),
('Amit Joshi', 'MH43EF9012', 'Truck', '9988776655');

INSERT INTO violations (vehicle_id, violation_type, violation_date, location, fine_amount, status) VALUES
(1, 'Wrong Parking', '2024-12-01', 'Station Road, Bhiwandi', 300.00, 'Paid'),
(2, 'No Helmet', '2024-12-05', 'Market Square, Thane', 500.00, 'Unpaid'),
(3, 'Signal Break', '2024-12-10', 'Highway Junction, Mumbai', 1000.00, 'Unpaid');

INSERT INTO payments (violation_id, amount_paid, payment_date, payment_method) VALUES
(1, 300.00, '2024-12-03', 'Cash');
