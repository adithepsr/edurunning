-- EDU RUNNING 2025 schema (MySQL 5.7+ compatible)
-- Version: username-login
CREATE DATABASE IF NOT EXISTS `edurunning_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `edurunning_db`;

DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(200) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS settings;
CREATE TABLE settings (`key` VARCHAR(100) PRIMARY KEY, `value` TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS registrations;
CREATE TABLE registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reg_code VARCHAR(16) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  full_name VARCHAR(200) NOT NULL,
  phone VARCHAR(50) NOT NULL,
  email VARCHAR(200) NOT NULL,
  gender ENUM('M','F','O') NOT NULL DEFAULT 'O',
  dob DATE NULL,
  age INT NULL,
  age_group VARCHAR(20) NULL,
  birth_year_be INT NULL,
  age_group_be VARCHAR(50) NULL,
  blood VARCHAR(10) NULL,
  address VARCHAR(255) NULL,
  postcode VARCHAR(10) NULL,
  distance ENUM('FUN','MINI') NOT NULL,
  category ENUM('student','general','vip') NOT NULL DEFAULT 'general',
  receive_method ENUM('pickup','delivery') NOT NULL DEFAULT 'pickup',
  shirt_size VARCHAR(10) NOT NULL,
  shirt_chest INT NULL,
  shirt_length INT NULL,
  payment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  payment_status ENUM('unpaid','awaiting_verification','paid','rejected') NOT NULL DEFAULT 'unpaid',
  slip_path VARCHAR(255) NULL,
  bib_no VARCHAR(20) NULL,
  status ENUM('registered','verified','shirt_received','delivered') NOT NULL DEFAULT 'registered',
  staff_notes TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings(`key`,`value`) VALUES
('registration_enabled','1'),
('event_date', '2025-12-01'),
('registration_start_at','2025-08-01'),
('registration_end_at','2025-11-15'),
('fee_fun_student','200'),('fee_fun_general','300'),('fee_fun_vip','500'),
('fee_mini_student','250'),('fee_mini_general','350'),('fee_mini_vip','600'),
('delivery_fee','60'),('bank_name',''),('bank_account',''),('bank_account_name',''),('promptpay_id','')
ON DUPLICATE KEY UPDATE `value`=VALUES(`value`);

INSERT INTO users(name,username,email,password_hash,role,is_active) VALUES
('Administrator','admin','admin@example.com','$2y$10$2A.4c1ctbtXZqBrXc1rJ1O8P7j13V9O1o4D3i7J8r1qhoLxY9QJQe','admin',1)
ON DUPLICATE KEY UPDATE name=VALUES(name), email=VALUES(email), password_hash=VALUES(password_hash), role=VALUES(role), is_active=VALUES(is_active);
