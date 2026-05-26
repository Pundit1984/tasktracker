-- ================================================================
-- Task Tracker - กองการประปา เทศบาลนครภูเก็ต
-- Database Schema
-- ================================================================

CREATE DATABASE IF NOT EXISTS `task_tracker` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `task_tracker`;

-- ----------------------------------------------------------------
-- Settings
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Departments (ฝ่าย)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(50),
  `director_name` VARCHAR(255),
  `director_title` VARCHAR(255),
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Divisions (งานในสังกัดฝ่าย)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `divisions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `department_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(50),
  `head_name` VARCHAR(255),
  `head_title` VARCHAR(255),
  `description` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Users
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255),
  `phone` VARCHAR(20),
  `role` ENUM('admin','user','head','director') DEFAULT 'user',
  `department_id` INT,
  `division_id` INT,
  `position` VARCHAR(255),
  `avatar` VARCHAR(255),
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`division_id`) REFERENCES `divisions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Projects (โครงการ)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_code` VARCHAR(50),
  `name` VARCHAR(500) NOT NULL,
  `fiscal_year` INT(4) NOT NULL,
  `budget` DECIMAL(15,2) DEFAULT 0,
  `budget_used` DECIMAL(15,2) DEFAULT 0,
  `start_date` DATE,
  `end_date` DATE,
  `description` TEXT,
  `notes` TEXT,
  `status` ENUM('pending','in_progress','division_done','forwarded','completed','closed') DEFAULT 'pending',
  `close_reason` TEXT,
  `progress_percent` INT DEFAULT 0,
  `created_by` INT,
  `updated_by` INT,
  `is_deleted` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Project Divisions (many-to-many)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `project_divisions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT NOT NULL,
  `division_id` INT NOT NULL,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`division_id`) REFERENCES `divisions`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_project_division` (`project_id`, `division_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Project Attachments
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attachments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT NOT NULL,
  `file_name` VARCHAR(500) NOT NULL,
  `original_name` VARCHAR(500) NOT NULL,
  `file_type` VARCHAR(100),
  `file_size` INT,
  `uploaded_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Project Progress Updates
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `project_updates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT NOT NULL,
  `title` VARCHAR(500),
  `content` TEXT NOT NULL,
  `problems` TEXT,
  `solutions` TEXT,
  `progress_percent` INT DEFAULT 0,
  `image` VARCHAR(500),
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Project Handoffs (ส่งต่องาน)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `project_handoffs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT NOT NULL,
  `from_division_id` INT,
  `to_division_id` INT NOT NULL,
  `note` TEXT,
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`from_division_id`) REFERENCES `divisions`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`to_division_id`) REFERENCES `divisions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Budget Items
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `budget_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fiscal_year` INT(4) NOT NULL,
  `department_id` INT,
  `division_id` INT,
  `name` VARCHAR(500) NOT NULL,
  `allocated_amount` DECIMAL(15,2) DEFAULT 0,
  `description` TEXT,
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`division_id`) REFERENCES `divisions`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Calendar Events
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_events` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(500) NOT NULL,
  `description` TEXT,
  `event_date` DATE NOT NULL,
  `end_date` DATE,
  `event_type` ENUM('project','meeting','deadline','other') DEFAULT 'other',
  `project_id` INT,
  `color` VARCHAR(20) DEFAULT '#1976D2',
  `created_by` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- Default Data
-- ================================================================

-- Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('org_name', 'กองการประปา เทศบาลนครภูเก็ต'),
('org_name_en', 'Water Supply Division - Phuket City Municipality'),
('current_fiscal_year', '2569'),
('system_version', '1.0.0'),
('items_per_page', '15');

-- Default Department
INSERT INTO `departments` (`name`, `code`, `director_name`, `director_title`) VALUES
('ฝ่ายบริหารงานทั่วไป', 'ADMIN', '', 'หัวหน้าฝ่าย'),
('ฝ่ายผลิตน้ำประปา', 'PROD', '', 'หัวหน้าฝ่าย'),
('ฝ่ายบริการและจำหน่ายน้ำ', 'DIST', '', 'หัวหน้าฝ่าย'),
('ฝ่ายช่างและซ่อมบำรุง', 'TECH', '', 'หัวหน้าฝ่าย'),
('ฝ่ายแผนและงบประมาณ', 'PLAN', '', 'หัวหน้าฝ่าย');

-- Default Divisions
INSERT INTO `divisions` (`department_id`, `name`, `code`) VALUES
(1, 'งานธุรการ', 'ADMIN-01'),
(1, 'งานการเงิน', 'ADMIN-02'),
(1, 'งานพัสดุ', 'ADMIN-03'),
(2, 'งานควบคุมคุณภาพน้ำ', 'PROD-01'),
(2, 'งานระบบผลิตน้ำ', 'PROD-02'),
(3, 'งานจดมาตร', 'DIST-01'),
(3, 'งานประชาสัมพันธ์', 'DIST-02'),
(4, 'งานซ่อมท่อ', 'TECH-01'),
(4, 'งานไฟฟ้า', 'TECH-02'),
(4, 'งานยานพาหนะ', 'TECH-03'),
(5, 'งานแผนงาน', 'PLAN-01'),
(5, 'งานงบประมาณ', 'PLAN-02');

-- Default Admin User (password: admin123)
INSERT INTO `users` (`username`, `password`, `full_name`, `role`, `position`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin', 'ผู้ดูแลระบบ'),
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'เจ้าหน้าที่ทดสอบ', 'user', 'เจ้าหน้าที่');

-- Sample Projects
INSERT INTO `projects` (`project_code`, `name`, `fiscal_year`, `budget`, `start_date`, `end_date`, `description`, `status`, `progress_percent`, `created_by`) VALUES
('PRJ-2568-001', 'โครงการปรับปรุงระบบท่อส่งน้ำ บริเวณถนนพูนผล', 2568, 2500000.00, '2025-10-01', '2026-03-31', 'ปรับปรุงและเปลี่ยนท่อส่งน้ำเก่าที่ชำรุดทรุดโทรม บริเวณถนนพูนผล ระยะทาง 1.2 กิโลเมตร', 'in_progress', 45, 1),
('PRJ-2568-002', 'โครงการติดตั้งมาตรวัดน้ำดิจิทัล', 2568, 1800000.00, '2025-11-01', '2026-06-30', 'ติดตั้งมาตรวัดน้ำระบบดิจิทัล จำนวน 500 หน่วย', 'in_progress', 30, 1),
('PRJ-2568-003', 'โครงการก่อสร้างถังเก็บน้ำสะอาด ความจุ 500 ลบ.ม.', 2568, 5000000.00, '2025-10-01', '2026-09-30', 'ก่อสร้างถังเก็บน้ำสะอาดเพื่อสำรองน้ำในช่วงฤดูแล้ง', 'pending', 0, 1),
('PRJ-2568-004', 'โครงการฝึกอบรมพนักงาน ประจำปี 2568', 2568, 150000.00, '2025-10-15', '2025-12-31', 'ฝึกอบรมพัฒนาศักยภาพพนักงาน', 'completed', 100, 1);

-- Sample Project Divisions
INSERT INTO `project_divisions` (`project_id`, `division_id`) VALUES
(1, 8), (1, 9),
(2, 6),
(3, 8), (3, 10),
(4, 1);

-- Sample Progress Updates
INSERT INTO `project_updates` (`project_id`, `title`, `content`, `progress_percent`, `created_by`) VALUES
(1, 'เริ่มงานสำรวจพื้นที่', 'ทีมงานได้ดำเนินการสำรวจพื้นที่และวางแผนการทำงานเรียบร้อยแล้ว', 10, 1),
(1, 'เริ่มงานขุดท่อเก่า', 'ดำเนินการขุดเปิดหน้าดินและถอดท่อส่งน้ำเก่าออก ความคืบหน้า 45%', 45, 1),
(2, 'จัดซื้อมาตรวัดน้ำ', 'ดำเนินการจัดซื้อมาตรวัดน้ำดิจิทัล จำนวน 500 หน่วยเรียบร้อยแล้ว', 30, 1);

-- Sample Budget Items
INSERT INTO `budget_items` (`fiscal_year`, `department_id`, `name`, `allocated_amount`, `created_by`) VALUES
(2568, 2, 'งบประมาณฝ่ายผลิตน้ำประปา', 8000000.00, 1),
(2568, 3, 'งบประมาณฝ่ายบริการและจำหน่ายน้ำ', 3000000.00, 1),
(2568, 4, 'งบประมาณฝ่ายช่างและซ่อมบำรุง', 6000000.00, 1),
(2568, 5, 'งบประมาณฝ่ายแผนและงบประมาณ', 1000000.00, 1);

-- Sample Calendar Events
INSERT INTO `calendar_events` (`title`, `event_date`, `end_date`, `event_type`, `project_id`, `color`, `created_by`) VALUES
('สิ้นสุด: ปรับปรุงท่อส่งน้ำ ถ.พูนผล', '2026-03-31', NULL, 'deadline', 1, '#F44336', 1),
('สิ้นสุด: ติดตั้งมาตรวัดน้ำดิจิทัล', '2026-06-30', NULL, 'deadline', 2, '#F44336', 1),
('ประชุมติดตามงาน ประจำเดือน มีนาคม 2569', '2026-03-25', NULL, 'meeting', NULL, '#1976D2', 1);
