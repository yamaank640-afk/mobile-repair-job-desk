CREATE DATABASE IF NOT EXISTS mobile_repair_job_desk
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mobile_repair_job_desk;

CREATE TABLE IF NOT EXISTS repair_jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(11) NOT NULL,
    device_model VARCHAR(100) NOT NULL,
    fault_type ENUM('Screen', 'Battery', 'Charging', 'Software') NOT NULL,
    estimated_cost DECIMAL(9, 2) UNSIGNED NOT NULL,
    advance_paid DECIMAL(9, 2) UNSIGNED NOT NULL DEFAULT 0.00,
    CONSTRAINT repair_phone_format CHECK (phone REGEXP '^03[0-9]{9}$'),
    CONSTRAINT repair_advance_limit CHECK (advance_paid <= estimated_cost)
);
