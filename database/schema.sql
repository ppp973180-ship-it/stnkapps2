-- SAMSAT STNK Application Database Schema
-- Database: stnk_apps

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS stnk_apps;
USE stnk_apps;

-- Users table for authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'operator') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default users (password: admin123 for both)
INSERT INTO users (username, password_hash, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'operator');

-- Customers table for vehicle owners
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    whatsapp_number VARCHAR(20) NOT NULL,
	address VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Vehicles table
CREATE TABLE vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    motorcycle_brand VARCHAR(100) NOT NULL,
    motorcycle_type VARCHAR(100) NOT NULL,
    motorcycle_year INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- SAMSAT records table
CREATE TABLE samsat_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_id INT NOT NULL,
    samsat_type ENUM('annual','five_year','name_transfer','mutation','etle_block','color_change','duplicate_stnk','other') NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('active', 'upcoming', 'overdue', 'completed', 'process') DEFAULT 'active',
    samsat_cost DECIMAL(12,2) DEFAULT 0,
    service_fee DECIMAL(12,2) DEFAULT 0,
    down_payment DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);

-- Create indexes for better performance
CREATE INDEX idx_customer_name ON customers(name);
CREATE INDEX idx_customer_whatsapp ON customers(whatsapp_number);
CREATE INDEX idx_vehicle_license ON vehicles(license_plate);
CREATE INDEX idx_vehicle_brand ON vehicles(motorcycle_brand);
CREATE INDEX idx_vehicle_year ON vehicles(motorcycle_year);
CREATE INDEX idx_samsat_due_date ON samsat_records(due_date);
CREATE INDEX idx_samsat_status ON samsat_records(status);
CREATE INDEX idx_samsat_type ON samsat_records(samsat_type);
CREATE INDEX idx_samsat_vehicle ON samsat_records(vehicle_id);

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    samsat_record_id INT NOT NULL,
    operator_id INT NULL,
    status ENUM('process','completed') NOT NULL DEFAULT 'process',
    samsat_cost DECIMAL(12,2) DEFAULT 0,
    service_fee DECIMAL(12,2) DEFAULT 0,
    down_payment DECIMAL(12,2) DEFAULT 0,
    payment_method ENUM('cash','bank_transfer','qris') NULL,
    note_number VARCHAR(50) NULL,
    total DECIMAL(12,2) GENERATED ALWAYS AS (samsat_cost + service_fee - down_payment) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (samsat_record_id) REFERENCES samsat_records(id) ON DELETE CASCADE,
    FOREIGN KEY (operator_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE INDEX idx_transactions_record ON transactions(samsat_record_id);
CREATE INDEX idx_transactions_status ON transactions(status);
CREATE INDEX idx_transactions_created_at ON transactions(created_at);
ALTER TABLE vehicles ADD COLUMN motorcycle_color VARCHAR(50) NULL AFTER motorcycle_year;
ALTER TABLE customers MODIFY COLUMN address VARCHAR(255) NOT NULL DEFAULT '-';
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method ENUM('cash','bank_transfer','qris') NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);
CREATE INDEX idx_payments_tx ON payments(transaction_id);
