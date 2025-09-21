-- EDU RUNNING 2025 Database Structure (Supports MySQL 5.7+)
-- Version: production-ready
-- CREATE DATABASE IF NOT EXISTS `edurunning_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
-- USE `edurunning_db`;

-- System users table
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(200) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username),
  INDEX idx_email (email),
  INDEX idx_role (role),
  INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System settings table
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) PRIMARY KEY, 
  `value` TEXT,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registration table
CREATE TABLE IF NOT EXISTS registrations (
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
  receive_method ENUM('self_pickup','delivery') NOT NULL DEFAULT 'self_pickup',
  shirt_size VARCHAR(10) NOT NULL,
  shirt_chest INT NULL,
  shirt_length INT NULL,
  payment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  payment_status ENUM('unpaid','pending','paid','rejected') NOT NULL DEFAULT 'unpaid',
  slip_path VARCHAR(255) NULL,
  bib_no VARCHAR(20) NULL,
  status ENUM('registered','verified','shirt_received','shipped') NOT NULL DEFAULT 'registered',
  staff_notes TEXT NULL,
  INDEX idx_reg_code (reg_code),
  INDEX idx_email (email),
  INDEX idx_phone (phone),
  INDEX idx_distance (distance),
  INDEX idx_category (category),
  INDEX idx_payment_status (payment_status),
  INDEX idx_status (status),
  INDEX idx_created_at (created_at),
  INDEX idx_bib_no (bib_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chat messages table
CREATE TABLE IF NOT EXISTS chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  display_name VARCHAR(150) NULL,
  message TEXT NOT NULL,
  is_staff TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_id (user_id),
  INDEX idx_is_staff (is_staff),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert initial data
INSERT INTO settings(`key`,`value`) VALUES
('registration_enabled','1'),
('event_date', '2025-12-01'),
('registration_start_at','2025-08-01'),
('registration_end_at','2025-11-15'),
('fee_fun_student','200'),
('fee_fun_general','300'),
('fee_fun_vip','500'),
('fee_mini_student','250'),
('fee_mini_general','350'),
('fee_mini_vip','600'),
('delivery_fee','60'),
('bank_name',''),
('bank_account',''),
('bank_account_name',''),
('promptpay_id',''),
('max_registrations','1000'),
('maintenance_mode','0')
ON DUPLICATE KEY UPDATE `value`=VALUES(`value`), updated_at=CURRENT_TIMESTAMP;

-- Insert default administrator (password: admin123)
INSERT INTO users(name,username,email,password_hash,role,is_active) VALUES
('System Administrator','admin','admin@example.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',1)
ON DUPLICATE KEY UPDATE 
  name=VALUES(name), 
  email=VALUES(email), 
  password_hash=VALUES(password_hash), 
  role=VALUES(role), 
  is_active=VALUES(is_active),
  updated_at=CURRENT_TIMESTAMP;
