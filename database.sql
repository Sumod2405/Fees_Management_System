-- =====================================================
-- Fees Management System (2024) — Database Setup
-- =====================================================
-- Run this entire file in MySQL Workbench to create
-- the database, tables, and seed data.
-- =====================================================

CREATE DATABASE IF NOT EXISTS fees_management_system;
USE fees_management_system;

-- =====================================================
-- 1. ADMIN TABLE
-- =====================================================
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `fee_structure`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `admin`;

CREATE TABLE `admin` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username = admin, password = admin123
INSERT INTO `admin` (`username`, `password`, `full_name`, `email`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@feesms.com');

-- =====================================================
-- 2. DEPARTMENTS TABLE
-- =====================================================
CREATE TABLE `departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(10) NOT NULL UNIQUE,
    `description` TEXT,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `departments` (`name`, `code`, `description`) VALUES
('Bachelor of Business Administration', 'BBA', 'BBA program covering business management, marketing, finance and HR'),
('Bachelor of Computer Applications', 'BCA', 'BCA program covering programming, databases, networking and software development'),
('Bachelor of Arts', 'BA', 'BA program covering humanities, social sciences, languages and literature'),
('Bachelor of Commerce', 'BCOM', 'BCOM program covering accounting, economics, business law and taxation'),
('Bachelor of Science', 'BSC', 'BSC program covering physics, chemistry, mathematics and life sciences');

-- =====================================================
-- 3. STUDENTS TABLE
-- =====================================================
CREATE TABLE `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `roll_no` VARCHAR(20) NOT NULL UNIQUE,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100),
    `phone` VARCHAR(15),
    `gender` ENUM('Male','Female','Other') NOT NULL,
    `dob` DATE,
    `department_id` INT NOT NULL,
    `year` ENUM('FY','SY','TY') NOT NULL DEFAULT 'FY',
    `admission_date` DATE,
    `address` TEXT,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 4. FEE STRUCTURE TABLE
-- =====================================================
CREATE TABLE `fee_structure` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `department_id` INT NOT NULL,
    `year` ENUM('FY','SY','TY') NOT NULL DEFAULT 'FY',
    `fee_type` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `academic_year` VARCHAR(9) NOT NULL DEFAULT '2024-2025',
    `due_date` DATE,
    `description` TEXT,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed fee structures for each department × year
-- BBA
INSERT INTO `fee_structure` (`department_id`, `year`, `fee_type`, `amount`, `academic_year`, `due_date`, `description`) VALUES
(1, 'FY', 'Tuition Fee',   25000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BBA FY'),
(1, 'FY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(1, 'FY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(1, 'FY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(1, 'FY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(1, 'SY', 'Tuition Fee',   26000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BBA SY'),
(1, 'SY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(1, 'SY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(1, 'SY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(1, 'SY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(1, 'TY', 'Tuition Fee',   27000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BBA TY'),
(1, 'TY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(1, 'TY', 'Exam Fee',       3500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(1, 'TY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(1, 'TY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),

-- BCA
(2, 'FY', 'Tuition Fee',   30000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCA FY'),
(2, 'FY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(2, 'FY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(2, 'FY', 'Lab Fee',        3000.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(2, 'FY', 'Development Fee',2500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(2, 'SY', 'Tuition Fee',   31000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCA SY'),
(2, 'SY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(2, 'SY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(2, 'SY', 'Lab Fee',        3000.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(2, 'SY', 'Development Fee',2500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(2, 'TY', 'Tuition Fee',   32000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCA TY'),
(2, 'TY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(2, 'TY', 'Exam Fee',       3500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(2, 'TY', 'Lab Fee',        3000.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(2, 'TY', 'Development Fee',2500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),

-- BA
(3, 'FY', 'Tuition Fee',   15000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BA FY'),
(3, 'FY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(3, 'FY', 'Exam Fee',       2500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(3, 'FY', 'Lab Fee',        1000.00, '2024-2025', '2024-07-15', 'Lab usage'),
(3, 'FY', 'Development Fee',1500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(3, 'SY', 'Tuition Fee',   16000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BA SY'),
(3, 'SY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(3, 'SY', 'Exam Fee',       2500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(3, 'SY', 'Lab Fee',        1000.00, '2024-2025', '2024-07-15', 'Lab usage'),
(3, 'SY', 'Development Fee',1500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(3, 'TY', 'Tuition Fee',   17000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BA TY'),
(3, 'TY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(3, 'TY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(3, 'TY', 'Lab Fee',        1000.00, '2024-2025', '2024-07-15', 'Lab usage'),
(3, 'TY', 'Development Fee',1500.00, '2024-2025', '2024-07-15', 'Infrastructure development'),

-- BCOM
(4, 'FY', 'Tuition Fee',   18000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCOM FY'),
(4, 'FY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(4, 'FY', 'Exam Fee',       2500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(4, 'FY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(4, 'FY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(4, 'SY', 'Tuition Fee',   19000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCOM SY'),
(4, 'SY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(4, 'SY', 'Exam Fee',       2500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(4, 'SY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(4, 'SY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(4, 'TY', 'Tuition Fee',   20000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BCOM TY'),
(4, 'TY', 'Library Fee',    1500.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(4, 'TY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(4, 'TY', 'Lab Fee',        1500.00, '2024-2025', '2024-07-15', 'Computer lab usage'),
(4, 'TY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),

-- BSC
(5, 'FY', 'Tuition Fee',   22000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BSC FY'),
(5, 'FY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(5, 'FY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(5, 'FY', 'Lab Fee',        3500.00, '2024-2025', '2024-07-15', 'Science lab usage'),
(5, 'FY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(5, 'SY', 'Tuition Fee',   23000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BSC SY'),
(5, 'SY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(5, 'SY', 'Exam Fee',       3000.00, '2024-2025', '2024-10-01', 'Examination charges'),
(5, 'SY', 'Lab Fee',        3500.00, '2024-2025', '2024-07-15', 'Science lab usage'),
(5, 'SY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development'),
(5, 'TY', 'Tuition Fee',   24000.00, '2024-2025', '2024-07-15', 'Annual tuition fee for BSC TY'),
(5, 'TY', 'Library Fee',    2000.00, '2024-2025', '2024-07-15', 'Library access and resources'),
(5, 'TY', 'Exam Fee',       3500.00, '2024-2025', '2024-10-01', 'Examination charges'),
(5, 'TY', 'Lab Fee',        3500.00, '2024-2025', '2024-07-15', 'Science lab usage'),
(5, 'TY', 'Development Fee',2000.00, '2024-2025', '2024-07-15', 'Infrastructure development');

-- =====================================================
-- 5. PAYMENTS TABLE
-- =====================================================
CREATE TABLE `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `fee_structure_id` INT NOT NULL,
    `amount_paid` DECIMAL(10,2) NOT NULL,
    `payment_date` DATE NOT NULL,
    `payment_mode` ENUM('Cash','Online','Cheque','DD') NOT NULL DEFAULT 'Cash',
    `receipt_no` VARCHAR(30) NOT NULL UNIQUE,
    `remarks` TEXT,
    `status` ENUM('paid','partial','refunded') DEFAULT 'paid',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`fee_structure_id`) REFERENCES `fee_structure`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SAMPLE STUDENTS (5 per department, mixed years)
-- =====================================================
INSERT INTO `students` (`roll_no`, `first_name`, `last_name`, `email`, `phone`, `gender`, `dob`, `department_id`, `year`, `admission_date`, `address`) VALUES
-- BBA
('BBA2024001', 'Aarav',   'Sharma',  'aarav.sharma@email.com',   '9876543210', 'Male',   '2005-03-15', 1, 'FY', '2024-07-01', 'Pune, Maharashtra'),
('BBA2023001', 'Priya',   'Patel',   'priya.patel@email.com',    '9876543211', 'Female', '2004-08-22', 1, 'SY', '2023-07-01', 'Mumbai, Maharashtra'),
('BBA2022001', 'Rohan',   'Deshmukh','rohan.d@email.com',        '9876543212', 'Male',   '2003-11-10', 1, 'TY', '2022-07-01', 'Nagpur, Maharashtra'),
-- BCA
('BCA2024001', 'Sneha',   'Kulkarni','sneha.k@email.com',        '9876543213', 'Female', '2005-01-25', 2, 'FY', '2024-07-01', 'Pune, Maharashtra'),
('BCA2023001', 'Vikram',  'Singh',   'vikram.singh@email.com',   '9876543214', 'Male',   '2004-06-18', 2, 'SY', '2023-07-01', 'Delhi'),
('BCA2022001', 'Ananya',  'Joshi',   'ananya.j@email.com',       '9876543215', 'Female', '2003-09-30', 2, 'TY', '2022-07-01', 'Nashik, Maharashtra'),
-- BA
('BA2024001',  'Rahul',   'Verma',   'rahul.verma@email.com',    '9876543216', 'Male',   '2005-05-12', 3, 'FY', '2024-07-01', 'Kolhapur, Maharashtra'),
('BA2023001',  'Kavita',  'More',    'kavita.more@email.com',    '9876543217', 'Female', '2004-12-08', 3, 'SY', '2023-07-01', 'Solapur, Maharashtra'),
('BA2022001',  'Amit',    'Jadhav',  'amit.jadhav@email.com',    '9876543218', 'Male',   '2003-07-20', 3, 'TY', '2022-07-01', 'Aurangabad, Maharashtra'),
-- BCOM
('BCOM2024001','Neha',    'Gaikwad', 'neha.g@email.com',         '9876543219', 'Female', '2005-02-14', 4, 'FY', '2024-07-01', 'Pune, Maharashtra'),
('BCOM2023001','Siddharth','Pawar',  'sid.pawar@email.com',      '9876543220', 'Male',   '2004-04-05', 4, 'SY', '2023-07-01', 'Satara, Maharashtra'),
('BCOM2022001','Pooja',   'Bhosale', 'pooja.b@email.com',        '9876543221', 'Female', '2003-10-17', 4, 'TY', '2022-07-01', 'Sangli, Maharashtra'),
-- BSC
('BSC2024001', 'Arjun',   'Chavan',  'arjun.chavan@email.com',   '9876543222', 'Male',   '2005-06-28', 5, 'FY', '2024-07-01', 'Pune, Maharashtra'),
('BSC2023001', 'Riya',    'Shinde',  'riya.shinde@email.com',    '9876543223', 'Female', '2004-09-11', 5, 'SY', '2023-07-01', 'Thane, Maharashtra'),
('BSC2022001', 'Manish',  'Kale',    'manish.kale@email.com',    '9876543224', 'Male',   '2003-01-03', 5, 'TY', '2022-07-01', 'Ratnagiri, Maharashtra');

-- =====================================================
-- SAMPLE PAYMENTS
-- =====================================================
INSERT INTO `payments` (`student_id`, `fee_structure_id`, `amount_paid`, `payment_date`, `payment_mode`, `receipt_no`, `remarks`) VALUES
(1, 1,  25000.00, '2024-07-10', 'Online', 'RCP-2024-0001', 'Tuition fee paid in full'),
(1, 2,   2000.00, '2024-07-10', 'Online', 'RCP-2024-0002', 'Library fee paid'),
(2, 6,  26000.00, '2024-07-12', 'Cash',   'RCP-2024-0003', 'Tuition fee paid in full'),
(4, 16, 30000.00, '2024-07-08', 'Online', 'RCP-2024-0004', 'Tuition fee paid in full'),
(7, 31, 15000.00, '2024-07-15', 'Cheque', 'RCP-2024-0005', 'Tuition fee paid'),
(10,46, 18000.00, '2024-07-11', 'DD',     'RCP-2024-0006', 'Tuition fee paid'),
(13,61, 22000.00, '2024-07-09', 'Cash',   'RCP-2024-0007', 'Tuition fee paid');

-- =====================================================
-- END OF SETUP
-- =====================================================
