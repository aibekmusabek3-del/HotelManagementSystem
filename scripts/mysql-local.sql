CREATE DATABASE IF NOT EXISTS hotel_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS hotel_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Run using MySQL 8.0.18+ as a database administrator; MySQL displays a generated password.
CREATE USER IF NOT EXISTS 'hotel_app'@'localhost' IDENTIFIED BY RANDOM PASSWORD;
GRANT ALL PRIVILEGES ON hotel_management.* TO 'hotel_app'@'localhost';
GRANT ALL PRIVILEGES ON hotel_management_test.* TO 'hotel_app'@'localhost';
