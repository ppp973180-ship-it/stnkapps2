-- Sample data for SAMSAT STNK Application
-- This file contains test data matching the schema for development/testing

USE stnk_apps;

-- Insert customers
INSERT INTO customers (name, whatsapp_number, address) VALUES
('Budi Santoso', '081234567890', 'bali'),
('Siti Nurhaliza', '082345678901', 'bali'),
('Ahmad Rahman', '083456789012', 'bali'),
('Ratna Dewi', '084567890123', 'bali'),
('Joko Widodo', '085678901234', 'bali'),
('Maria Gonzales', '086789012345', 'bali'),
('David Chen', '087890123456', 'bali'),
('Fatimah Aminah', '088901234567', 'bali'),
('Rizky Ramadhan', '089012345678', 'bali'),
('Putri Amelia', '081123456789', 'bali');

-- Insert vehicles (match columns: motorcycle_brand, motorcycle_type, motorcycle_year)
INSERT INTO vehicles (customer_id, license_plate, motorcycle_brand, motorcycle_type, motorcycle_year) VALUES
(1, 'B 1234 ABC', 'Toyota', 'Avanza', 2020),
(2, 'B 5678 DEF', 'Honda', 'Jazz', 2019),
(3, 'B 9012 GHI', 'Suzuki', 'Ertiga', 2021),
(4, 'B 3456 JKL', 'Daihatsu', 'Xenia', 2018),
(5, 'B 7890 MNO', 'Nissan', 'Livina', 2017),
(6, 'B 2345 PQR', 'Mitsubishi', 'Xpander', 2022),
(7, 'B 6789 STU', 'Wuling', 'Confero', 2020),
(8, 'B 0123 VWX', 'Toyota', 'Innova', 2019),
(9, 'B 4567 YZA', 'Honda', 'CR-V', 2021),
(10, 'B 8901 BCD', 'Suzuki', 'XL7', 2020);

-- Insert SAMSAT records (using enums: samsat_type ['annual','five_year'], status ['active','upcoming','overdue','completed'])
-- Dates use CURDATE() to generate relative reminders (H-1, H-3, H-7, today)
INSERT INTO samsat_records (vehicle_id, samsat_type, due_date, status) VALUES
(1, 'annual', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'upcoming'),
(2, 'annual', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'upcoming'),
(3, 'five_year', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'upcoming'),
(4, 'annual', CURDATE(), 'overdue'),
(5, 'annual', DATE_ADD(CURDATE(), INTERVAL -1 DAY), 'overdue'),
(6, 'annual', DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'active'),
(7, 'five_year', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active'),
(8, 'annual', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active'),
(9, 'annual', DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'active'),
(10, 'five_year', DATE_ADD(CURDATE(), INTERVAL -10 DAY), 'overdue');

-- Completed examples
INSERT INTO samsat_records (vehicle_id, samsat_type, due_date, status) VALUES
(1, 'annual', DATE_ADD(CURDATE(), INTERVAL -365 DAY), 'completed'),
(2, 'five_year', DATE_ADD(CURDATE(), INTERVAL -1825 DAY), 'completed');
