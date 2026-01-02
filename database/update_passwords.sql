-- Update default user passwords to bcrypt hash for 'admin123'
USE stnk_apps;
UPDATE users SET password_hash = '$2y$10$F/3i98l2On/Ci6BBMzQ7MOYRDHTdZZ6N0/loQlwjJTOx1ARjkC5xy' WHERE username = 'admin';
UPDATE users SET password_hash = '$2y$10$F/3i98l2On/Ci6BBMzQ7MOYRDHTdZZ6N0/loQlwjJTOx1ARjkC5xy' WHERE username = 'operator';
