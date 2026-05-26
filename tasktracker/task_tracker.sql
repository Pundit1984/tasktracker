/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.11-MariaDB, for linux-systemd (x86_64)
--
-- Host: localhost    Database: naihua60_task_tracker
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB-cll-lve-log

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `attachments`
--

DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `file_name` varchar(500) NOT NULL,
  `original_name` varchar(500) NOT NULL,
  `file_type` varchar(100) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attachments_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attachments`
--

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
INSERT INTO `attachments` VALUES
(1,9,'uploads/projects/9/69be68a685aae_e-doc.png','e-doc.png','png',808160,NULL,'2026-03-21 09:45:10'),
(2,10,'uploads/projects/10/69be68efd5b64_e-doc2.png','e-doc2.png','png',471950,NULL,'2026-03-21 09:46:23'),
(3,11,'uploads/projects/11/69be79c892f25_e-doc.png','e-doc.png','png',808160,1,'2026-03-21 10:58:16'),
(4,39,'uploads/projects/39/69cbd30ca1e26_S__1967120388.jpg','S__1967120388.jpg','jpg',510113,4,'2026-03-31 13:58:36'),
(5,46,'uploads/projects/46/69d8b10de6d87_110620213211414642.jpg','110620213211414642.jpg','jpg',105118,1,'2026-04-10 08:13:01');
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budget_items`
--

DROP TABLE IF EXISTS `budget_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `budget_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fiscal_year` int(4) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `division_id` int(11) DEFAULT NULL,
  `name` varchar(500) NOT NULL,
  `allocated_amount` decimal(15,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `department_id` (`department_id`),
  KEY `division_id` (`division_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `budget_items_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `budget_items_ibfk_2` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `budget_items_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budget_items`
--

LOCK TABLES `budget_items` WRITE;
/*!40000 ALTER TABLE `budget_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `budget_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `calendar_events`
--

DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `event_type` enum('project','meeting','deadline','other') DEFAULT 'other',
  `project_id` int(11) DEFAULT NULL,
  `color` varchar(20) DEFAULT '#1976D2',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `calendar_events_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calendar_events`
--

LOCK TABLES `calendar_events` WRITE;
/*!40000 ALTER TABLE `calendar_events` DISABLE KEYS */;
INSERT INTO `calendar_events` VALUES
(4,'สิ้นสุด: ปรับปรุงท่อส่งน้ำ ถ.พูนผล',NULL,'2026-03-31',NULL,'deadline',1,'#F44336',1,'2026-03-21 06:48:54'),
(5,'สิ้นสุด: ติดตั้งมาตรวัดน้ำดิจิทัล',NULL,'2026-06-30',NULL,'deadline',2,'#F44336',1,'2026-03-21 06:48:54'),
(6,'ประชุมติดตามงาน ประจำเดือน มีนาคม 2569',NULL,'2026-03-25',NULL,'meeting',NULL,'#1976D2',1,'2026-03-21 06:48:54'),
(7,'สิ้นสุด: ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',NULL,'2026-05-21',NULL,'deadline',9,'#F44336',NULL,'2026-03-21 09:45:10'),
(8,'สิ้นสุด: ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',NULL,'2026-03-31',NULL,'deadline',10,'#F44336',NULL,'2026-03-21 09:46:23'),
(9,'สิ้นสุด: ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',NULL,'2026-03-31',NULL,'deadline',11,'#F44336',1,'2026-03-21 10:58:16'),
(10,'สิ้นสุด: ระบบบัญชีอัตโนมัติ',NULL,'2026-04-03',NULL,'deadline',39,'#F44336',4,'2026-03-31 13:58:36'),
(11,'สิ้นสุด: ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',NULL,'2026-03-27',NULL,'deadline',40,'#F44336',4,'2026-03-31 13:59:44'),
(12,'นัดประชุมติดตาม','นัดประชุมติดตามงาน 10.00 น.','2026-04-22',NULL,'meeting',NULL,'#1976d2',1,'2026-04-10 09:03:22');
/*!40000 ALTER TABLE `calendar_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `director_name` varchar(255) DEFAULT NULL,
  `director_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES
(1,'ฝ่ายผลิตและระบบส่งน้ำ','ADMIN','','เธซเธฑเธงเธซเธเนเธฒเธเนเธฒเธข',NULL,0,'2026-03-21 06:32:49','2026-03-21 08:03:09'),
(2,'ฝ่ายบริการและจัดเก็บรายได้','PROD','','เธซเธฑเธงเธซเธเนเธฒเธเนเธฒเธข',NULL,0,'2026-03-21 06:32:49','2026-03-21 07:54:14'),
(3,'ฝ่ายวางแผนและพัฒนา','DIST','','เธซเธฑเธงเธซเธเนเธฒเธเนเธฒเธข',NULL,0,'2026-03-21 06:32:49','2026-03-21 08:03:12'),
(4,'ฝ่ายบริหารทั่วไป','TECH','','เธซเธฑเธงเธซเธเนเธฒเธเนเธฒเธข',NULL,0,'2026-03-21 06:32:49','2026-03-21 07:54:24'),
(5,'ฝ่ายแผนงานและงบประมาณ','PLAN','','เธซเธฑเธงเธซเธเนเธฒเธเนเธฒเธข',NULL,0,'2026-03-21 06:32:49','2026-03-21 07:53:58'),
(6,'ฝ่ายบริหารงานทั่วไป','ADMIN','','หัวหน้าฝ่าย',NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(7,'ฝ่ายผลิตน้ำประปา','PROD','','หัวหน้าฝ่าย',NULL,0,'2026-03-21 06:48:54','2026-03-21 08:03:07'),
(8,'ฝ่ายบริการและจำหน่ายน้ำ','DIST','','หัวหน้าฝ่าย',NULL,0,'2026-03-21 06:48:54','2026-03-21 07:54:17'),
(9,'ฝ่ายช่างและซ่อมบำรุง','TECH','','หัวหน้าฝ่าย',NULL,0,'2026-03-21 06:48:54','2026-03-21 07:54:10'),
(10,'ฝ่ายแผนและงบประมาณ','PLAN','','หัวหน้าฝ่าย',NULL,0,'2026-03-21 06:48:54','2026-03-21 07:51:53'),
(11,'ฝ่ายผลิตและจำหน่ายน้ำ','','','หัวหน้าฝ่าย',NULL,1,'2026-03-21 08:03:27','2026-03-21 08:03:27'),
(12,'ฝ่ายการเงินและบัญชี','','','หัวหน้าฝ่าย',NULL,1,'2026-03-21 08:03:38','2026-03-21 08:03:38'),
(13,'ผู้อำนวยการกองการประปา','','','หัวหน้าฝ่าย',NULL,1,'2026-03-27 06:10:28','2026-03-27 06:10:28');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `divisions`
--

DROP TABLE IF EXISTS `divisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `divisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `department_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `head_name` varchar(255) DEFAULT NULL,
  `head_title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `divisions_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `divisions`
--

LOCK TABLES `divisions` WRITE;
/*!40000 ALTER TABLE `divisions` DISABLE KEYS */;
INSERT INTO `divisions` VALUES
(1,1,'งานควบคุมและปฏิบัติการผลิตน้ำ','ADMIN-01',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(2,1,'งานซ่อมบำรุงเครื่องจักรและอุปกรณ์','ADMIN-02',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(3,1,'งานบริการผู้ใช้น้ำ','ADMIN-03',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(4,2,'งานจัดเก็บค่าน้ำ','PROD-01',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(5,2,'งานแบบแผนและก่อสร้าง','PROD-02',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(6,3,'งานพัฒนาคุณภาพน้ำ','DIST-01',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(7,3,'งานบุคลากร','DIST-02',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(8,4,'งานพัสดุ','TECH-01',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(9,4,'งานการเงินและบัญชี','TECH-02',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(10,4,'งานแผนงานและงบประมาณ','TECH-03',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(11,5,'งานสารสนเทศและเทคโนโลยี','PLAN-01',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(12,5,'งานนิติกรรมและสัญญา','PLAN-02',NULL,NULL,NULL,1,'2026-03-21 06:32:49','2026-03-21 07:00:56'),
(13,1,'งานธุรการ','ADMIN-01',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(14,1,'งานการเงิน','ADMIN-02',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(15,1,'งานพัสดุ','ADMIN-03',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(16,2,'งานควบคุมคุณภาพน้ำ','PROD-01',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(17,2,'งานระบบผลิตน้ำ','PROD-02',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(18,3,'งานจดมาตร','DIST-01',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(19,3,'งานประชาสัมพันธ์','DIST-02',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(20,4,'งานซ่อมท่อ','TECH-01',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(21,4,'งานไฟฟ้า','TECH-02',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(22,4,'งานยานพาหนะ','TECH-03',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(23,5,'งานแผนงาน','PLAN-01',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(24,5,'งานงบประมาณ','PLAN-02',NULL,NULL,NULL,1,'2026-03-21 06:48:54','2026-03-21 06:48:54'),
(25,6,'งานธุรการ','','','หัวหน้างาน',NULL,1,'2026-03-21 08:04:04','2026-03-21 08:04:04'),
(26,6,'งานระบบคอมพิวเตอร์','','','หัวหน้างาน',NULL,1,'2026-03-21 08:05:49','2026-03-21 08:05:49'),
(27,12,'งานการเงินและบัญชี','','','หัวหน้างาน',NULL,1,'2026-03-21 09:42:37','2026-03-21 09:42:37'),
(28,12,'งานจัดเก็บรายได้','','','หัวหน้างาน',NULL,1,'2026-03-21 09:42:51','2026-03-21 09:42:51'),
(29,12,'งานพัสดุ','','','หัวหน้างาน',NULL,1,'2026-03-21 09:43:04','2026-03-21 09:43:04'),
(30,11,'งานจำหน่ายและบริการ','','','หัวหน้างาน',NULL,1,'2026-03-21 09:43:24','2026-03-21 09:43:24'),
(31,11,'งานผลิต','','','หัวหน้างาน',NULL,1,'2026-03-21 09:43:38','2026-03-21 09:43:38'),
(32,11,'งานมาตรวัดน้ำ','','','หัวหน้างาน',NULL,1,'2026-03-21 09:43:50','2026-03-21 09:43:50'),
(33,13,'ผู้อำนวยการกองการประปา','','','หัวหน้างาน',NULL,1,'2026-03-27 06:11:08','2026-03-27 06:11:08');
/*!40000 ALTER TABLE `divisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_divisions`
--

DROP TABLE IF EXISTS `project_divisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_divisions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `division_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_project_division` (`project_id`,`division_id`),
  KEY `division_id` (`division_id`),
  CONSTRAINT `project_divisions_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_divisions_ibfk_2` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_divisions`
--

LOCK TABLES `project_divisions` WRITE;
/*!40000 ALTER TABLE `project_divisions` DISABLE KEYS */;
INSERT INTO `project_divisions` VALUES
(1,1,8),
(2,1,9),
(3,2,6),
(4,3,8),
(5,3,10),
(6,4,1),
(8,9,26),
(11,10,1),
(10,10,26),
(12,11,26),
(91,12,25),
(14,13,30),
(68,14,29),
(15,14,31),
(69,15,29),
(16,15,30),
(73,16,27),
(72,16,29),
(19,17,30),
(18,17,33),
(20,18,31),
(21,19,31),
(22,20,33),
(36,21,30),
(24,22,26),
(25,23,26),
(26,24,26),
(27,25,26),
(28,26,26),
(35,27,25),
(34,28,31),
(31,29,31),
(32,30,27),
(33,30,28),
(71,31,30),
(38,32,31),
(59,33,25),
(58,33,33),
(43,34,31),
(46,35,26),
(47,36,26),
(48,36,29),
(49,37,27),
(50,37,29),
(55,38,8),
(54,38,30),
(56,39,29),
(57,40,33),
(61,41,25),
(60,41,33),
(62,42,27),
(63,42,31),
(64,43,27),
(65,44,27),
(67,45,25),
(78,46,30),
(77,47,30),
(79,48,25),
(80,48,26),
(89,49,25),
(90,49,29),
(88,50,25),
(92,51,30),
(93,52,30),
(94,53,32),
(96,54,32),
(97,55,32);
/*!40000 ALTER TABLE `project_divisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_handoffs`
--

DROP TABLE IF EXISTS `project_handoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_handoffs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `from_division_id` int(11) DEFAULT NULL,
  `to_division_id` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `from_division_id` (`from_division_id`),
  KEY `to_division_id` (`to_division_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `project_handoffs_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_handoffs_ibfk_2` FOREIGN KEY (`from_division_id`) REFERENCES `divisions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `project_handoffs_ibfk_3` FOREIGN KEY (`to_division_id`) REFERENCES `divisions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_handoffs_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_handoffs`
--

LOCK TABLES `project_handoffs` WRITE;
/*!40000 ALTER TABLE `project_handoffs` DISABLE KEYS */;
INSERT INTO `project_handoffs` VALUES
(1,36,NULL,29,'ดำเนินการจัดซื้อจัดจ้าง',1,'2026-03-29 05:18:19'),
(2,37,26,29,'ดำเนินการจัดซื้อจัดจ้าง',4,'2026-03-31 13:49:37'),
(3,38,26,8,'ดำเนินการจัดซื้อจัดจ้าง',4,'2026-03-31 13:54:03'),
(4,42,NULL,31,'',1,'2026-04-01 06:55:50'),
(5,14,NULL,29,'',1,'2026-04-10 07:13:06'),
(6,15,NULL,29,'ผอ.กำชับให้ติดตามผู้รับจ้าง',1,'2026-04-10 07:15:06'),
(7,16,NULL,27,'รอวางฎีกาเบิกจ่าย',1,'2026-04-10 07:46:10'),
(8,49,NULL,29,'',1,'2026-04-10 08:24:19');
/*!40000 ALTER TABLE `project_handoffs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_update_images`
--

DROP TABLE IF EXISTS `project_update_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_update_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `update_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(500) DEFAULT '',
  `file_size` int(11) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_update_id` (`update_id`),
  KEY `idx_project_id` (`project_id`),
  CONSTRAINT `project_update_images_ibfk_1` FOREIGN KEY (`update_id`) REFERENCES `project_updates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_update_images`
--

LOCK TABLES `project_update_images` WRITE;
/*!40000 ALTER TABLE `project_update_images` DISABLE KEYS */;
INSERT INTO `project_update_images` VALUES
(1,93,26,'uploads/progress/26/img_6a018d4b8545f.jpeg','IMG_6738.jpeg',3293490,0,'2026-05-11 08:03:23'),
(2,93,26,'uploads/progress/26/img_6a018d4b86633.jpeg','IMG_6739.jpeg',2428595,0,'2026-05-11 08:03:23'),
(3,93,26,'uploads/progress/26/img_6a018d4b871b6.jpeg','IMG_6740.jpeg',2563858,0,'2026-05-11 08:03:23'),
(4,94,26,'uploads/progress/26/img_6a0fc1fba7eb2.jpeg','IMG_8156.jpeg',5026780,0,'2026-05-22 02:39:55');
/*!40000 ALTER TABLE `project_update_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_updates`
--

DROP TABLE IF EXISTS `project_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `title` varchar(500) DEFAULT NULL,
  `content` text NOT NULL,
  `problems` text DEFAULT NULL,
  `solutions` text DEFAULT NULL,
  `progress_percent` int(11) DEFAULT 0,
  `image` varchar(500) DEFAULT NULL,
  `handoff_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  KEY `handoff_id` (`handoff_id`),
  CONSTRAINT `project_updates_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_updates_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `project_updates_ibfk_3` FOREIGN KEY (`handoff_id`) REFERENCES `project_handoffs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=119 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_updates`
--

LOCK TABLES `project_updates` WRITE;
/*!40000 ALTER TABLE `project_updates` DISABLE KEYS */;
INSERT INTO `project_updates` VALUES
(1,1,'เนเธฃเธดเนเธกเธเธฒเธเธชเธณเธฃเธงเธเธเธทเนเธเธเธตเน','เธเธตเธกเธเธฒเธเนเธเนเธเธณเนเธเธดเธเธเธฒเธฃเธชเธณเธฃเธงเธเธเธทเนเธเธเธตเนเนเธฅเธฐเธงเธฒเธเนเธเธเธเธฒเธฃเธเธณเธเธฒเธเนเธฃเธตเธขเธเธฃเนเธญเธขเนเธฅเนเธง',NULL,NULL,10,NULL,NULL,1,'2026-03-21 06:32:49'),
(2,1,'เนเธฃเธดเนเธกเธเธฒเธเธเธธเธเธเนเธญเนเธเนเธฒ','เธเธณเนเธเธดเธเธเธฒเธฃเธเธธเธเนเธเธดเธเธซเธเนเธฒเธเธดเธเนเธฅเธฐเธเธญเธเธเนเธญเธชเนเธเธเนเธณเนเธเนเธฒเธญเธญเธ เธเธงเธฒเธกเธเธทเธเธซเธเนเธฒ 45%',NULL,NULL,45,NULL,NULL,1,'2026-03-21 06:32:49'),
(3,2,'เธเธฑเธเธเธทเนเธญเธกเธฒเธเธฃเธงเธฑเธเธเนเธณ','เธเธณเนเธเธดเธเธเธฒเธฃเธเธฑเธเธเธทเนเธญเธกเธฒเธเธฃเธงเธฑเธเธเนเธณเธเธดเธเธดเธเธฑเธฅ เธเธณเธเธงเธ 500 เธซเธเนเธงเธขเนเธฃเธตเธขเธเธฃเนเธญเธขเนเธฅเนเธง',NULL,NULL,30,NULL,NULL,1,'2026-03-21 06:32:49'),
(4,1,'เริ่มงานสำรวจพื้นที่','ทีมงานได้ดำเนินการสำรวจพื้นที่และวางแผนการทำงานเรียบร้อยแล้ว',NULL,NULL,10,NULL,NULL,1,'2026-03-21 06:48:54'),
(5,1,'เริ่มงานขุดท่อเก่า','ดำเนินการขุดเปิดหน้าดินและถอดท่อส่งน้ำเก่าออก ความคืบหน้า 45%',NULL,NULL,45,NULL,NULL,1,'2026-03-21 06:48:54'),
(6,2,'จัดซื้อมาตรวัดน้ำ','ดำเนินการจัดซื้อมาตรวัดน้ำดิจิทัล จำนวน 500 หน่วยเรียบร้อยแล้ว',NULL,NULL,30,NULL,NULL,1,'2026-03-21 06:48:54'),
(7,10,'กำลังทำ','กำลังดำเนินการ',NULL,NULL,0,'uploads/progress/10/69be6910f0a10.png',NULL,NULL,'2026-03-21 09:46:56'),
(8,10,'ทำร่าง tor','fdssd','sfdsfds','sdfsfsd',30,'uploads/progress/10/69be76da51760.png',NULL,1,'2026-03-21 10:45:46'),
(9,11,'ทำร่าง tor','sdfsf','sfsff','nnnnnnnnnnnnnnnnnnnnnnn',15,'uploads/progress/11/69be7a04d39bd.png',NULL,4,'2026-03-21 10:59:16'),
(10,11,'ทำร่าง tor','gfdfdgd','ggggggggggggggggg','hhhhhhhhhhhhhhhhhhhhhh',30,'uploads/progress/11/69be7a1f99a28.png',NULL,4,'2026-03-21 10:59:43'),
(11,11,'กำลังทำ','หกดหดหด','หดหดกห','หดหดหดหดหด',40,'uploads/progress/11/69be7ae390e39.jpg',NULL,1,'2026-03-21 11:02:59'),
(12,22,'รอชี้แจงสภา','รอเข้าชี้แจงสภา','','',20,NULL,NULL,1,'2026-03-27 06:49:19'),
(13,23,'ความคืบหน้า','รอเข้าชี้แจงสภาก่อนดำเนินการจัดจ้าง','','',20,NULL,NULL,1,'2026-03-27 06:52:03'),
(14,24,'','ส่งกองยุทธ์เพื่อตั้งจ่ายงบประมาณ','','',10,NULL,NULL,1,'2026-03-27 06:53:26'),
(15,25,'','ทำรายละเอียดส่งกองยุทธ์เพื่อจัดตั้งงบประมาณรายจ่าย','','',10,NULL,NULL,1,'2026-03-27 06:54:49'),
(16,26,'','ได้รับอนุมัติจากคณะกรรมการจังหวัดเมื่อวันที่ 25 มีนาคม 2569 รอมติการประชุมเพื่อดำเนินการต่อไป','','',0,NULL,NULL,1,'2026-03-27 06:56:04'),
(17,26,'','กำลังจัดทำ TOR','','',45,NULL,NULL,1,'2026-03-27 06:56:42'),
(18,30,'','ติดตามการชำระหนี้ค่าน้ำของ เคสพันเทพ ส่งเรื่องให้นิติกรติดตาม','รอสอบถามจากบังคับคดี','สอบถามไปยังบังคับคดี',0,NULL,NULL,1,'2026-03-27 07:15:38'),
(19,29,'','วันจันทร์ ที่ 30 มีนาคม 2569 เข้าวัดพื้นที่ นัดเข้าพื้นที่','','',0,NULL,NULL,1,'2026-03-27 07:29:36'),
(20,16,'','ผู้รับจ้างส่งงานแล้ว รอตรวจรับ','','',90,NULL,NULL,1,'2026-03-27 07:31:03'),
(21,28,'','ได้ราคาจากผู้รับจ้าง รอ หางบประมาณ','หางบประมาณ','',5,NULL,NULL,1,'2026-03-27 07:34:26'),
(22,27,'','รอจัดหาถังขยะแบบประเภท ทำหนังสือแจ้งเวียน รวมงานประหยัดพลัง\r\nานด้วย','','',10,NULL,NULL,1,'2026-03-27 07:40:09'),
(23,21,'','ได้ข้อมูลจากงานมาตร จำนวนมิเตอร์ที่อยู่ในบ้าน','','',5,NULL,NULL,1,'2026-03-27 07:46:31'),
(24,19,'','ศึกษาแนวทาง','ต้องหาเลขหม้อแปลง\r\nเวลาทำดับไฟ 2 ชั่วโมง','จ้างบริษัททดสอบน้ำมัน กับเช็คของเหลว',5,NULL,NULL,1,'2026-03-27 07:50:55'),
(25,18,'','ส่งเข้าแผนกองยุทธ์ รอพิจารณาการใช้งบประมาณ','อาจต้องแยกซื้อ','แยกซื้อตามจุดติดตั้ง',20,NULL,NULL,1,'2026-03-27 07:57:46'),
(26,17,'','ผอ.ปรับแบบเสร็จแล้ว รอดูรายละเอียดราคา','อาจจะแก้ไขแผน ขนาดท่อ ความยาว ระยะทาง','แก้ไขแผน ขนาดท่อ ความยาว ระยะทาง',5,NULL,NULL,1,'2026-03-27 08:00:07'),
(27,15,'','ทำรายเห็นชอบเสนอผู้บริหารไปแล้ว เมื่อวันที่ 23 มีนาคม 2569','','',45,NULL,NULL,1,'2026-03-27 08:01:46'),
(28,14,'','ได้ราคาจากผู้รับจ้างมาแล้ว 3 ราย','','',20,NULL,NULL,1,'2026-03-27 08:02:49'),
(29,13,'','ส่งรายละเอียดโครงการเข้าแผนให้กองยุทธ์ ตั้งงบประมาณ','','',10,NULL,NULL,1,'2026-03-27 08:04:52'),
(30,20,'','ให้ช่างออกแบบอาคารเพื่อต่อเติม','ไม่มีแบบอาคาร','ต้องค้นหาแบบอาคาร จากสำนักช่างหรือพัสดุ',5,NULL,NULL,1,'2026-03-27 08:09:05'),
(31,31,'','เข้าแผนของบแล้ว','','',15,NULL,NULL,1,'2026-03-27 08:12:37'),
(32,32,'','ส่งรายละเอียดเข้าแผน ตั้งงบ','','',5,NULL,NULL,1,'2026-03-27 08:14:23'),
(33,12,'','ยังติดขัดเรื่องข้อพิพาท','ยังติดขัดเรื่องข้อพิพาท','ทำบันทึกแจ้งผู้บริหารรับทราบ อาทิตย์หน้าหลังกลับมาจากกรุงเทพ เดี๋ยวพี่พรทำ แกว่านายไม่แขบ',0,NULL,NULL,1,'2026-03-27 08:33:32'),
(34,35,'','กำลังทำ tor','','',10,NULL,NULL,1,'2026-03-29 05:09:08'),
(35,35,'','ทำ tor แล้วเสร็จ ส่งให้พัสดุ','','',70,NULL,NULL,1,'2026-03-29 05:10:03'),
(36,36,'','ทำ tor','','',50,NULL,NULL,1,'2026-03-29 05:17:41'),
(37,36,'ส่งต่องานไปยัง งานพัสดุ','ส่งพัสดุจัดซื้อจัดจ้าง\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานพัสดุ\nหมายเหตุ: ดำเนินการจัดซื้อจัดจ้าง','','',50,NULL,1,1,'2026-03-29 05:18:19'),
(38,36,'','กำลังประกาศประกวดราคา','','',60,NULL,NULL,1,'2026-03-29 07:29:28'),
(39,33,'','5555','','',100,NULL,NULL,1,'2026-03-30 15:06:17'),
(40,33,'','55555','','',40,NULL,NULL,1,'2026-03-30 15:08:08'),
(41,33,'','555555','','',100,NULL,NULL,1,'2026-03-30 15:08:30'),
(42,33,'','66699','','',40,NULL,NULL,1,'2026-03-30 15:12:20'),
(43,33,'','เรียบร้อย','','',100,NULL,NULL,1,'2026-03-30 15:12:43'),
(44,33,'','555','','',80,NULL,NULL,1,'2026-03-30 15:19:21'),
(45,33,'','444','','',100,NULL,NULL,1,'2026-03-30 15:19:31'),
(46,33,'','666','','',80,NULL,NULL,1,'2026-03-30 15:21:34'),
(47,33,'','99','','',100,NULL,NULL,1,'2026-03-30 15:21:41'),
(48,33,'','555','','',100,NULL,NULL,1,'2026-03-30 15:22:34'),
(49,33,'','44','','',1,NULL,NULL,1,'2026-03-30 15:22:43'),
(50,33,'','66','','',100,NULL,NULL,1,'2026-03-30 15:22:53'),
(51,33,'','999','','',20,NULL,NULL,1,'2026-03-30 15:26:12'),
(52,33,'','8888','','',100,NULL,NULL,1,'2026-03-30 15:26:22'),
(53,33,'','90','','',90,NULL,NULL,1,'2026-03-30 15:27:20'),
(54,33,'','888','7777','',100,NULL,NULL,1,'2026-03-30 15:27:31'),
(55,37,'','test_bot','','',20,NULL,NULL,4,'2026-03-31 13:48:27'),
(56,37,'ส่งต่องานไปยัง งานพัสดุ','test-bot\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานพัสดุ\nหมายเหตุ: ดำเนินการจัดซื้อจัดจ้าง','','',50,'uploads/progress/37/69cbd0f128b50.jpg',2,4,'2026-03-31 13:49:37'),
(57,37,'','เสร็จแล้ว','','',100,NULL,NULL,4,'2026-03-31 13:50:15'),
(58,38,'','เริ่มดำเนินการ','','',10,NULL,NULL,4,'2026-03-31 13:53:03'),
(59,38,'ทำส่วนที่รับผิดชอบเสร็จแล้ว','ทดสอบ\n\n📤 ส่งต่องานไปยัง: ฝ่ายบริหารทั่วไป › งานพัสดุ\nหมายเหตุ: ดำเนินการจัดซื้อจัดจ้าง','','',50,NULL,3,4,'2026-03-31 13:54:03'),
(60,40,'กำลังทำ','55555','','',40,NULL,NULL,4,'2026-03-31 14:02:11'),
(61,42,'ส่งต่องานไปยัง งานผลิต','เสร็จแล้ว\n\n📤 ส่งต่องานไปยัง: ฝ่ายผลิตและจำหน่ายน้ำ › งานผลิต','','',40,NULL,4,1,'2026-04-01 06:55:50'),
(62,24,'','รอพิจารณาจากผู้บริหาร','','',10,NULL,NULL,1,'2026-04-09 01:52:23'),
(63,25,'','รอเข้าสภาตั้งจ่ายรายการใหม่','','',10,NULL,NULL,1,'2026-04-09 01:53:00'),
(64,26,'','รอมติกรรมการ ict จังหวัด ที่ผ่านการพิจาณาแล้ว','','',0,NULL,NULL,1,'2026-04-09 01:53:55'),
(65,27,'','???????????? ?????????????????? ????????????  ????????????','','',10,'uploads/progress/27/69d89a9553344.jpg',NULL,1,'2026-04-10 06:37:09'),
(66,27,'','??????','','',10,'uploads/progress/27/69d89ab950c36.jpg',NULL,1,'2026-04-10 06:37:45'),
(67,45,'','จัดหาถังขยะมาไว้ที่สำนักงานกองการประปา สำหรับทิ้งแยก ขยะเปียก ขยะแห้ง','','',0,'uploads/progress/45/69d89d04c1d20.jpg',NULL,1,'2026-04-10 06:47:32'),
(68,45,'','ถังขยะแห้ง','','',0,'uploads/progress/45/69d89d1e682dc.jpg',NULL,1,'2026-04-10 06:47:58'),
(69,13,'','แบบเสร็จแล้ว รอเข้าสภา ผู้บริหารให้จ่ายเงินขาดสะสม','','',10,NULL,NULL,1,'2026-04-10 07:11:07'),
(70,14,'ส่งต่องานไปยัง งานพัสดุ','พัสดุอยู่ระหว่างเสนอผู้บริหาร\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานพัสดุ','','',20,NULL,5,1,'2026-04-10 07:13:06'),
(71,15,'ส่งต่องานไปยัง งานพัสดุ','ผู้ร้บจ้างลงนามในใบสั่งซื้อ\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานพัสดุ\nหมายเหตุ: ผอ.กำชับให้ติดตามผู้รับจ้าง','','',0,NULL,6,1,'2026-04-10 07:15:06'),
(72,17,'','วันที่ 16-17 เมษายน ผอ.และงานจำหน่าย ออกแบบให้แล้วเสร็จ','','',0,NULL,NULL,1,'2026-04-10 07:16:42'),
(73,21,'','ได้จำนวนมิเตอร์ในบ้าน ประมาณ 30 หลังคาเรือน','ยังไม่ได้เข้าสำรวจพื้นที่จริง','ให้สิทธาลงพื้นที่หน้างานจริง ให้ตัดมิเตอร์ที่ต้องตัด',0,NULL,NULL,1,'2026-04-10 07:22:01'),
(74,31,'','ปรับเหลือ 3 จุด','นายกให้อ้างอิงราคาจาก กปน.','รอราคาจาก กปน. นายกแนะนำให้ใช้การจัดซื้อจัดจ้าง แบบ G2G',10,NULL,NULL,1,'2026-04-10 07:25:45'),
(75,18,'','ขอจัดซื้อในไตรมาสนี้ 1 จุด บริเวณ ถนนดำรง ขนาด 500 kva ดำเนินการเข้าแผนแล้ว','','',20,NULL,NULL,1,'2026-04-10 07:30:12'),
(76,19,'','ดำเนินการหาราคาจากท้องตลาด และตรวจเช็คสภาพรายการอุปกรณ์ที่จะจ้างบำรุงรักษา หลังสงกรานต์','','',10,NULL,NULL,1,'2026-04-10 07:31:40'),
(77,28,'','ได้ราคาจากท้องตลาดมาแล้ว มีงบประมาณแล้ว รอดำเนินการจัดจ้าง ย้ายจากดำรง ไป ขุมน้ำเทศบาล หลังสงกรานต์','','',10,NULL,NULL,1,'2026-04-10 07:33:38'),
(78,29,'','ลงวัดพื้นที่มาแล้ว ได้ระยะทาง 150 เมตร รอ ผอ.อนุมัติรูปแบบ กับ ตอม่อ แล้วเสร็จหลังสงกรานต์','ต้องรีบดำเนินการส่งรายละเอียดเข้าแผน','',20,NULL,NULL,1,'2026-04-10 07:37:00'),
(79,32,'','เข้าเทศบัญญัติปี 2570 ไว้แล้ว','','',30,NULL,NULL,1,'2026-04-10 07:38:42'),
(80,34,'','อยู่ระหว่างการร่างแบบแปลน แล้วเสร็จหลังสงกรานต์','','',10,NULL,NULL,1,'2026-04-10 07:41:12'),
(81,16,'ส่งต่องานไปยัง งานการเงินและบัญชี','รอวางฎีกาเบิกจ่าย\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานการเงินและบัญชี\nหมายเหตุ: รอวางฎีกาเบิกจ่าย','','',90,NULL,7,1,'2026-04-10 07:46:10'),
(82,30,'','ลูกหนี้เข้ามาขอผ่อนชำระ รองานนิติกร ทำสัญญา','','',0,NULL,NULL,1,'2026-04-10 07:48:41'),
(83,30,'','กำลังดำเนินการ','','',50,NULL,NULL,1,'2026-04-10 07:49:08'),
(84,45,'','รอถังขยะเพิ่มอีก 1 ถัง และก็ขอถังขยะใหม่จากกองสาธาณสุข','','',90,NULL,NULL,1,'2026-04-10 07:54:54'),
(85,12,'','พี่พรเจอข้อมูลจากกรมที่ดิน ว่าสามารถทำได้ ถึงวันนั้นพบนายก ได้หารือนายก  จะดำเนินการหลังสงกรานต์ เพราะนายกแขบแล้ว','ต้องไปหารือที่ดิน','รอนายกมอบอำนาจให้พี่พรไปประสานที่ดิน',20,NULL,NULL,1,'2026-04-10 07:59:39'),
(86,12,'','กำลังดำเนินการ','','',30,NULL,NULL,1,'2026-04-10 08:00:10'),
(87,24,'','นายกให้ทบทวนรายละเอียดและนัดผู้ที่เกี่ยวข้องร่วมประชุมหารือ ดำเนินการหลังสงกรานต์','','',1,NULL,NULL,1,'2026-04-10 08:04:27'),
(88,25,'','เข้างบลงทุน ปี 2570 ต้องรอเข้าแผน','','',10,NULL,NULL,1,'2026-04-10 08:06:46'),
(89,20,'','หลังสงกรานต์ ผอ.ดำเนินการให้ผู้รับจ้างมาดำเนินการออกแบบ','','',0,NULL,NULL,1,'2026-04-10 08:19:48'),
(90,49,'ส่งต่องานไปยัง งานพัสดุ','พัสดุบริหารสัญญา\n\n📤 ส่งต่องานไปยัง: ฝ่ายการเงินและบัญชี › งานพัสดุ','','',0,NULL,8,1,'2026-04-10 08:24:19'),
(91,49,'','ผู้รับจ้างลงนามในสัญญาแล้ว','','',50,NULL,NULL,1,'2026-04-10 08:26:18'),
(92,26,'เสนอผู้บริหารแต่งตั้งคณะกรรมการ TOR','เสนอผู้บริหารแต่งตั้งคณะกรรมการ TOR  เมื่อวันที่ 6 พฤษภาคม 2569','','',50,NULL,NULL,10,'2026-05-06 08:55:20'),
(93,26,'ผู้บริหารแแต่งตั้งคณะกรรมการ TOR เรียบร้อย','ผู้บริหารแแต่งตั้งคณะกรรมการ TOR เรียบร้อย','','',60,NULL,NULL,10,'2026-05-11 08:02:43'),
(94,26,'คณะกรรมการ TOR กำหนดคุณลักษณะ TOR ดำเนินการเสร็จเรียบร้อยแล้ว อยู่ระหว่างเสนอผู้บริหารอนุมัติ','คณะกรรมการ TOR กำหนดคุณลักษณะ TOR ดำเนินการเสร็จเรียบร้อยแล้ว อยู่ระหว่างเสนอผู้บริหารอนุมัติ','','',70,NULL,NULL,10,'2026-05-22 01:36:06'),
(95,46,'','นัดประชุมกรรมการฯ อาทิตย์หน้า 25-29 พ.ค. 69','','',0,NULL,NULL,1,'2026-05-22 03:11:43'),
(96,34,'','ให้งานผลิตจ้างเหมาออกแบบ สิทธาบอกโกวิท','','',10,NULL,NULL,1,'2026-05-22 03:12:52'),
(97,31,'','กำหนดราคาในโครงการไว้ก่อน','','',10,NULL,NULL,1,'2026-05-22 03:14:42'),
(98,32,'','อยู่ในแผนแล้วรอจัดซื้อจัดจ้าง','','',40,NULL,NULL,1,'2026-05-22 03:15:21'),
(99,29,'','อยู่ระหว่างหาราคากลางงานเสาเข็ม','','',20,NULL,NULL,1,'2026-05-22 03:16:16'),
(100,28,'','อยู่ระหว่างขออนุมัติจัดจ้าง อยู่ที่พัสดุ','','',40,NULL,NULL,1,'2026-05-22 03:17:00'),
(101,19,'','หารายละเอียดเพิ่มเติม','','',10,NULL,NULL,1,'2026-05-22 03:17:53'),
(102,21,'','อยู่ระหว่างเลือกพื้นที่เพื่อดำเนินการในเคสนำร่อง','','',1,NULL,NULL,1,'2026-05-22 03:19:46'),
(103,17,'','เข้าแผนเรียบร้อย รอเข้าสภาจ่ายขาดเงินสะสม วันที่ 28 พ.ค. 69','','',30,NULL,NULL,1,'2026-05-22 03:22:20'),
(104,15,'','เสร็จสิ้นเรียบร้อย','','',100,NULL,NULL,1,'2026-05-22 03:23:21'),
(105,14,'','ดำเนินการเสร็จสิ้น','','',100,NULL,NULL,1,'2026-05-22 03:23:59'),
(106,13,'','จ่ายขาดเงินสะสม รอเข้าสภา 28 พ.ค. 69','','',30,NULL,NULL,1,'2026-05-22 03:24:58'),
(107,18,'','เข้าแผนแล้ว รอดำเนินการจัดซื้อจัดจ้าง','','',30,NULL,NULL,1,'2026-05-22 03:25:47'),
(108,12,'','รอดำเนินการพร้อมกับรังวัดที่ดิน ประมาณ วันที่ 19 มิถุนายน 2569','','',30,NULL,NULL,1,'2026-05-22 03:37:26'),
(109,50,'','หาข้อมูลสถานที่ศึกษาดูงาน และกำหนดช่วงเวลา','','',0,NULL,NULL,1,'2026-05-22 03:40:28'),
(110,48,'','รอประสาน TOT เข้าสำรวจและประมาณราคา ปรับปรุงให้มีโทรศัพท์ และก็มีการบันทึกเสียงได้','','',1,NULL,NULL,1,'2026-05-22 03:45:31'),
(111,45,'','รอทำป้ายประชาสัมพันธ์ประเภทของถังขยะ','','',90,NULL,NULL,1,'2026-05-22 03:49:24'),
(112,41,'','เทศบาลจะเช่าใช้','','',0,NULL,NULL,1,'2026-05-22 03:52:26'),
(113,22,'','รอเข้าสภา 28 พ.ค. 2569','','',20,NULL,NULL,1,'2026-05-22 04:05:37'),
(114,23,'','รอชี้แจงสภา 28 พ.ค. 2569','','',20,NULL,NULL,1,'2026-05-22 04:06:06'),
(115,25,'','รอเข้าเทศบัญญัติ ปี 2570','','',10,NULL,NULL,1,'2026-05-22 04:07:13'),
(116,20,'','รอสำรวจและวัดพื้นที่ ให้ถูกต้องชัดเจน','','',10,NULL,NULL,1,'2026-05-22 04:10:32'),
(117,16,'','ดำเนินการแล้วเสร็จ','','',100,NULL,NULL,1,'2026-05-22 04:12:01'),
(118,30,'','รอนิติกรดำเนินการในส่วนที่เกี่ยวข้อง','','',50,NULL,NULL,1,'2026-05-22 04:17:45');
/*!40000 ALTER TABLE `project_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_code` varchar(50) DEFAULT NULL,
  `name` varchar(500) NOT NULL,
  `fiscal_year` int(4) NOT NULL,
  `budget` decimal(15,2) DEFAULT 0.00,
  `budget_used` decimal(15,2) DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','in_progress','division_done','forwarded','completed','closed') DEFAULT 'pending',
  `close_reason` text DEFAULT NULL,
  `progress_percent` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES
(1,'PRJ-2568-001','โครงการปรับปรุงท่อส่งน้ำ ถนนภูเก็ต',2568,2500000.00,0.00,'2025-10-01','2026-03-31','เธเธฃเธฑเธเธเธฃเธธเธเนเธฅเธฐเนเธเธฅเธตเนเธขเธเธเนเธญเธชเนเธเธเนเธณเนเธเนเธฒเธเธตเนเธเธณเธฃเธธเธเธเธฃเธธเธเนเธเธฃเธก เธเธฃเธดเนเธงเธเธเธเธเธเธนเธเธเธฅ เธฃเธฐเธขเธฐเธเธฒเธ 1.2 เธเธดเนเธฅเนเธกเธเธฃ',NULL,'in_progress',NULL,45,1,4,1,'2026-03-21 06:32:49','2026-03-21 09:57:07'),
(2,'PRJ-2568-002','โครงการก่อสร้างสถานีสูบน้ำแห่งใหม่',2568,1800000.00,0.00,'2025-11-01','2026-06-30','เธเธดเธเธเธฑเนเธเธกเธฒเธเธฃเธงเธฑเธเธเนเธณเธฃเธฐเธเธเธเธดเธเธดเธเธฑเธฅ เธเธณเธเธงเธ 500 เธซเธเนเธงเธข',NULL,'in_progress',NULL,30,1,4,1,'2026-03-21 06:32:49','2026-03-21 09:57:10'),
(3,'PRJ-2568-003','โครงการติดตั้งมาตรวัดน้ำดิจิทัล',2568,5000000.00,0.00,'2025-10-01','2026-09-30','เธเนเธญเธชเธฃเนเธฒเธเธเธฑเธเนเธเนเธเธเนเธณเธชเธฐเธญเธฒเธเนเธเธทเนเธญเธชเธณเธฃเธญเธเธเนเธณเนเธเธเนเธงเธเธคเธเธนเนเธฅเนเธ',NULL,'pending',NULL,0,1,4,1,'2026-03-21 06:32:49','2026-03-21 09:57:13'),
(4,'PRJ-2568-004','โครงการฝึกอบรมพนักงานด้านความปลอดภัย',2568,150000.00,0.00,'2025-10-15','2025-12-31','เธเธถเธเธญเธเธฃเธกเธเธฑเธเธเธฒเธจเธฑเธเธขเธ�เธฒเธเธเธเธฑเธเธเธฒเธ',NULL,'completed',NULL,100,1,4,1,'2026-03-21 06:32:49','2026-03-21 09:57:17'),
(5,'PRJ-2568-005','โครงการปรับปรุงระบบท่อส่งน้ำ บริเวณถนนพูนผล',2568,2500000.00,0.00,'2025-10-01','2026-03-31','ปรับปรุงและเปลี่ยนท่อส่งน้ำเก่าที่ชำรุดทรุดโทรม บริเวณถนนพูนผล ระยะทาง 1.2 กิโลเมตร',NULL,'in_progress',NULL,45,1,4,1,'2026-03-21 06:48:54','2026-03-21 09:57:19'),
(6,'PRJ-2568-006','โครงการติดตั้งมาตรวัดน้ำดิจิทัล',2568,1800000.00,0.00,'2025-11-01','2026-06-30','ติดตั้งมาตรวัดน้ำระบบดิจิทัล จำนวน 500 หน่วย',NULL,'in_progress',NULL,30,1,4,1,'2026-03-21 06:48:54','2026-03-21 09:57:21'),
(7,'PRJ-2568-007','โครงการก่อสร้างถังเก็บน้ำสะอาด ความจุ 500 ลบ.ม.',2568,5000000.00,0.00,'2025-10-01','2026-09-30','ก่อสร้างถังเก็บน้ำสะอาดเพื่อสำรองน้ำในช่วงฤดูแล้ง',NULL,'pending',NULL,0,1,4,1,'2026-03-21 06:48:54','2026-03-21 09:57:24'),
(8,'PRJ-2568-008','โครงการฝึกอบรมพนักงาน ประจำปี 2568',2568,150000.00,0.00,'2025-10-15','2025-12-31','ฝึกอบรมพัฒนาศักยภาพพนักงาน',NULL,'completed',NULL,100,1,4,1,'2026-03-21 06:48:54','2026-03-21 09:57:27'),
(9,'PRJ-2568-009','ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',2568,50000.00,0.00,'2026-03-23','2026-05-21','ทำระบบ e-doc','','pending',NULL,0,NULL,4,1,'2026-03-21 09:45:10','2026-05-22 02:09:12'),
(10,'PRJ-2568-010','ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',2568,500000.00,0.00,'2026-03-10','2026-03-31','ทำระบบ e-doc','','in_progress',NULL,30,NULL,4,1,'2026-03-21 09:46:23','2026-05-22 02:09:12'),
(11,'PRJ-2568-011','ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',2568,650000.00,0.00,'2026-03-26','2026-03-31','sfsfsfsfs','sfsfsfsfkkkkkkkkkkkkkkkkkkkkk','in_progress',NULL,40,1,1,1,'2026-03-21 10:58:16','2026-03-27 06:31:20'),
(12,'PRJ-2568-012','งานรวมแปลงโฉนดที่ดิน 3 แปลง',2569,0.00,0.00,NULL,NULL,'โฉนดมีหลายแปลงต้องรอมอบอำนาจเพื่อรวมแปลง','หัวหน้าฝ่ายบริหารจะเป็นผู้ดำเนินการ เนื่องจากได้คุยรายละเอียดกับที่ดินไว้แล้ว','in_progress',NULL,30,1,1,0,'2026-03-27 06:36:25','2026-05-22 03:37:26'),
(13,'PRJ-2568-013','โครงการวางท่อเมนประปาถนนตรัง ซอย 1-2',2569,0.00,0.00,NULL,NULL,'อยู่ระหว่างแก้ไขแบบ','','in_progress',NULL,30,1,1,0,'2026-03-27 06:39:48','2026-05-22 03:24:58'),
(14,'PRJ-2568-014','โครงการขุดลอกขุมน้ำสวนหลวง',2569,0.00,0.00,NULL,NULL,'หาผู้รับจ้างเสนอราคา','','completed',NULL,100,1,1,0,'2026-03-27 06:40:50','2026-05-22 03:23:59'),
(15,'PRJ-2568-015','งานซื้ออุปกรณ์ท่อถนนบางกอก',2569,0.00,0.00,NULL,NULL,'กำลังจัดทำ TOR','','forwarded',NULL,100,1,1,0,'2026-03-27 06:41:52','2026-05-22 03:23:21'),
(16,'PRJ-2568-016','งานสำรวจพื้นที่ขุมน้ำซอยรุ่งระวี',2569,50000.00,0.00,NULL,NULL,'บริหารสัญญารอครบกำหนดส่งมอบงาน','','completed',NULL,100,1,1,0,'2026-03-27 06:42:39','2026-05-22 04:12:01'),
(17,'PRJ-2568-017','โครงการวางท่อหัชนานิเวศ',2569,0.00,0.00,NULL,NULL,'รายละเอียดตามความเป็นจริงมีเยอะ\r\nนัดลงพื้นที่ดูหน้างานด้วย','','in_progress',NULL,30,1,1,0,'2026-03-27 06:43:27','2026-05-22 03:22:20'),
(18,'PRJ-2568-018','โครงการจัดซื้อเครื่องสำรองไฟฟ้า',2569,0.00,0.00,NULL,NULL,'จัดซื้อทังหมด 3 เครื่อง\r\nดำรง 1 เครื่อง 500 KVA \r\nพะเนียง 1 เครื่อง 500 KVA\r\nปะเหลียน 1 เครื่อง 200 KVA','','in_progress',NULL,30,1,1,0,'2026-03-27 06:44:08','2026-05-22 03:25:47'),
(19,'PRJ-2568-019','โครงการจ้างเหมาดูแลและซ่อมบำรุงไฟฟ้าแรงสูง MA',2569,0.00,0.00,NULL,NULL,'โครงการจ้างเหมาดูแลและซ่อมบำรุงไฟฟ้าแรงสูง MA','หาข้อมูลเพิ่มเติม','in_progress',NULL,10,1,1,0,'2026-03-27 06:44:52','2026-04-10 07:31:40'),
(20,'PRJ-2568-020','โครงการปรับปรุงอาคาร',2569,0.00,0.00,NULL,NULL,'ออกแบบปรับปรุงอาคาร','ติดตามเจ้าหน้าที่ อบจ.\r\nอยากให้แยกงานทำห้องจัดเก็บ\r\nศึกษาแนวทาง','in_progress',NULL,10,1,1,0,'2026-03-27 06:46:04','2026-05-22 04:10:32'),
(21,'PRJ-2568-021','โครงการย้ายมิเตอร์ในบ้าน',2569,0.01,0.00,NULL,NULL,'แนวท่ออยู่ในบ้าน','อยู่ระหว่างศึกษาแนวทาง','in_progress',NULL,1,1,1,0,'2026-03-27 06:47:08','2026-05-22 03:19:46'),
(22,'PRJ-2568-022','โครงการติดตั้งป้ายประชาสัมพันธ์ LED หน้าสำนักงานกองการประปา',2569,1500000.00,0.00,NULL,NULL,'ติดตั้งป้ายประชาสัมพันธ์ LED หน้าสำนักงานกองการประปา จำนวน 1 ป้าย','','in_progress',NULL,20,1,1,0,'2026-03-27 06:48:39','2026-04-02 06:28:17'),
(23,'PRJ-2568-023','โครงการติดตั้งกล้องวงจรปิดที่ติดตั้ง ซอยพะเนียง',2569,495000.00,0.00,NULL,NULL,'ติดตั้งกล้องวงจรปิดที่ติดตั้ง ซอยพะเนียง จำนวน 5 กล้อง','','in_progress',NULL,20,1,1,0,'2026-03-27 06:51:29','2026-04-02 06:28:17'),
(24,'PRJ-2568-024','โครงการพัฒนาระบบบบริหารจัดการประปาอัจฉริยะ',2569,6980000.00,0.00,NULL,NULL,'พัฒนาระบบบบริหารจัดการประปาอัจฉริยะ จำนวน 1 ระบบ','','in_progress',NULL,1,1,1,0,'2026-03-27 06:53:07','2026-04-10 08:04:27'),
(25,'PRJ-2568-025','โครงการจัดซื้อครุภัณฑ์คอมสำหรับห้อง server',2569,1255500.00,0.00,NULL,NULL,'จัดซื้อครุภัณฑ์คอมสำหรับห้อง server','','in_progress',NULL,10,1,1,0,'2026-03-27 06:54:22','2026-04-02 06:28:17'),
(26,'PRJ-2568-026','โครงการจัดซื้อครุภัณฑ์คอมสำหรับพนักงาน เกิน 500000 บาท',2569,501000.00,0.00,NULL,NULL,'จัดซื้อครุภัณฑ์คอมสำหรับพนักงาน เกิน 500000 บาท','','in_progress',NULL,70,1,10,0,'2026-03-27 06:55:29','2026-05-22 01:36:06'),
(27,'PRJ-2568-027','โครงการคัดแยกขยะและประหยัดพลังงานในสำนักงานกองการประปา',2569,0.10,0.00,NULL,NULL,'โครงการคัดแยกขยะสำนักงานกองการประปา','','in_progress',NULL,10,1,1,1,'2026-03-27 06:57:24','2026-04-10 06:46:10'),
(28,'PRJ-2568-028','โครงการย้ายปั้มน้ำพร้อมอุปกรณ์บริเวณโรงผลิตน้ำ',2569,425000.00,0.00,NULL,NULL,'ศึกษาแนวทางย้ายปั้มน้ำ','','in_progress',NULL,40,1,1,0,'2026-03-27 06:58:15','2026-05-22 03:17:00'),
(29,'PRJ-2568-029','โครงการทำรั้วรอบถังน้ำบริเวณปะเหลียน',2569,0.00,0.00,NULL,NULL,'โครงการทำรั้วรอบถังน้ำบริเวณปะเหลียน','','in_progress',NULL,20,1,1,0,'2026-03-27 06:58:47','2026-04-10 07:37:00'),
(30,'PRJ-2568-030','การติดตามการเร่งรัดการชำระหนี้ค่าน้ำ',2569,0.00,0.00,NULL,NULL,'การติดตามการเร่งรัดการชำระหนี้ค่าน้ำ','','in_progress',NULL,50,1,1,0,'2026-03-27 06:59:35','2026-04-10 07:49:08'),
(31,'PRJ-2568-031','โครงการจ้างทำระบบควบคุมน้ำสูญเสีย 3 จุด',2569,2200000.00,0.00,NULL,NULL,'โครงการจ้างทำระบบควบคุมน้ำสูญเสีย 4 จุด','','in_progress',NULL,10,1,1,0,'2026-03-27 08:12:04','2026-04-10 07:39:32'),
(32,'PRJ-2568-032','โครงการจัดซื้อเครื่องกรองน้ำ RO',2569,50000.00,0.00,NULL,NULL,'ส่งเข้าแผน ตั้งงบ ปี 70','','in_progress',NULL,40,1,1,0,'2026-03-27 08:14:03','2026-05-22 03:15:21'),
(33,'PRJ-2568-033','โครงการจัดซื้อรถกระบะไฟฟ้า 4 ประตู',2568,1500000.00,0.00,NULL,NULL,'จัดซื้อรถกระบะไฟฟ้า 4 ประตู จำนวน 1คัน','','completed',NULL,100,1,1,1,'2026-03-27 08:39:55','2026-04-01 02:28:13'),
(34,'PRJ-2568-034','โครงการสร้างกำแพงกั้นดินแพสูบน้ำดิบขุมน้ำเทศบาล',2569,0.00,0.00,NULL,NULL,'โครงการสร้างกำแพงกั้นดินแพสูบน้ำดิบขุมน้ำเทศบาล','ประสานผู้เชี่ยวชาญมาออกแบบ','in_progress',NULL,10,1,1,0,'2026-03-27 08:42:13','2026-04-10 07:41:12'),
(35,'PRJ-2568-035','ทดสอบงานคอมส่งต่อ',2568,0.00,0.00,NULL,NULL,'ทดสอบส่งต่อได้','','in_progress',NULL,70,1,1,1,'2026-03-29 05:08:42','2026-03-29 05:16:47'),
(36,'PRJ-2568-036','ทดสอบงานคอมส่งต่อ',2568,0.00,0.00,NULL,NULL,'','','in_progress',NULL,60,1,1,1,'2026-03-29 05:17:25','2026-03-29 09:06:27'),
(37,'PRJ-2568-037','test_bot',2568,0.00,0.00,NULL,NULL,'','','completed',NULL,100,4,4,1,'2026-03-31 13:47:55','2026-03-31 13:50:45'),
(38,'PRJ-2568-038','ทดสอบ-bot',2568,500000.00,0.00,NULL,NULL,'','','forwarded',NULL,50,4,4,1,'2026-03-31 13:52:26','2026-03-31 13:57:04'),
(39,'PRJ-2568-039','ระบบบัญชีอัตโนมัติ',2568,9000.00,0.00,'2026-03-31','2026-04-03','','','in_progress',NULL,0,4,4,1,'2026-03-31 13:58:36','2026-03-31 13:58:49'),
(40,'PRJ-2568-040','ระบบจัดเก็บเอกสารออนไลน์ (e-doc)',2568,95555.00,0.00,'2026-03-04','2026-03-27','','','in_progress',NULL,40,4,4,1,'2026-03-31 13:59:44','2026-03-31 14:02:30'),
(41,'PRJ-2568-041','โครงการจัดซื้อรถกระบะไฟฟ้า 4 ประตู',2569,1500000.00,0.00,NULL,NULL,'','','closed',NULL,0,1,1,0,'2026-04-01 02:28:41','2026-05-22 03:52:26'),
(42,'PRJ-2568-042','ทดสอบ',2568,55555.00,0.00,NULL,NULL,'','','forwarded',NULL,40,1,1,1,'2026-04-01 06:55:18','2026-04-01 06:56:03'),
(43,'PRJ-2569-024','????????????',2569,55.00,0.00,NULL,NULL,'','','pending',NULL,0,1,1,1,'2026-04-10 06:38:27','2026-04-10 06:45:37'),
(44,'PRJ-2569-025','โต๊ะสำนักงาน',2569,5555.00,0.00,NULL,NULL,'','','pending',NULL,0,1,1,1,'2026-04-10 06:45:28','2026-04-10 06:45:43'),
(45,'PRJ-2569-026','โครงการคัดแยกขยะและประหยัดพลังงานในสำนักงานกองการประปา',2569,0.00,0.00,NULL,NULL,'','','in_progress',NULL,90,1,1,0,'2026-04-10 06:46:30','2026-04-10 06:48:40'),
(46,'PRJ-2569-027','จัดซื้อรถบรรทุกน้ำขนาดเล็ก แบบ 6 ล้อ',2569,2573000.00,0.00,NULL,NULL,'','','in_progress',NULL,0,1,1,0,'2026-04-10 08:09:48','2026-04-10 08:20:54'),
(47,'PRJ-2570-001','โครงการจัดซื้อรถจักรยานยนต์ เชื้อเพลิงไฟฟ้า จำนวน 3 คัน',2570,390000.00,0.00,NULL,NULL,'','','in_progress',NULL,0,1,1,0,'2026-04-10 08:14:57','2026-04-10 08:15:17'),
(48,'PRJ-2569-028','โครงการเปลี่ยนตู้ชุมสายโทรศัพท์',2569,0.00,0.00,NULL,NULL,'','','in_progress',NULL,1,1,1,0,'2026-04-10 08:23:01','2026-05-22 03:45:31'),
(49,'PRJ-2569-029','โครงการซ่อมแซมห้องน้ำสำนักงานกองการประปา',2569,90000.00,96200.00,'2026-05-02','2026-05-05','','','completed',NULL,100,1,14,0,'2026-04-10 08:23:52','2026-05-22 02:57:54'),
(50,'PRJ-2569-030','โครงการศึกษาดูงานของพนักงาน',2569,600000.00,0.00,'2026-07-25','2026-07-27','ดำเนินการประสานข้อมูลสถานที่\r\nบุคลากรกองการประปา คณะผู้บริหาร ประมาณ 50 คน','โรงแรมนาใต้บีชรีสอร์ท จ.พังงา','in_progress',NULL,0,1,1,0,'2026-04-10 08:31:13','2026-05-22 03:40:28'),
(51,'PRJ-2569-031','โครงการวางท่อถนนกระ',2569,0.00,0.00,NULL,NULL,'','','in_progress',NULL,0,1,1,0,'2026-05-22 03:27:16','2026-05-22 03:27:16'),
(52,'PRJ-2569-032','โครงการวางท่อประปาถนนบางกอก',2569,0.00,0.00,NULL,NULL,'','','pending',NULL,0,1,1,0,'2026-05-22 03:27:41','2026-05-22 03:27:41'),
(53,'PRJ-2569-033','โครงการสำรวจมาตรวัดน้ำที่มีอายุการใช้งานมากกว่า 15 ปีขึ้นไป',2569,0.00,0.00,NULL,NULL,'เปลี่ยนมาตรวัดน้ำที่ใช้งานมาเกิน 15 ปี','','pending',NULL,0,13,13,0,'2026-05-22 03:30:12','2026-05-22 03:30:12'),
(54,'PRJ-2569-034','โครงการปรับปรุงห้องมาตรวัดน้ำสำหรับบริการประชาชน',2569,0.00,0.00,NULL,NULL,'ปรับปรุงห้องมาตร\r\nมีซื้อครุภัณฑ์สำนักงาน มีโต๊ะ','','pending',NULL,0,13,13,0,'2026-05-22 03:31:12','2026-05-22 03:32:13'),
(55,'PRJ-2569-035','โครงการจัดซื้อรถจักยายนต์สำหรับเจ้าหน้าที่ จำนวน 1 คัน',2569,0.00,0.00,NULL,NULL,'ซื้อจักรยานยนต์ตามราคามาตรฐาน','','pending',NULL,0,13,13,0,'2026-05-22 03:33:31','2026-05-22 03:33:31');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES
(1,'org_name','กองการประปา เทศบาลนครภูเก็ต','2026-03-21 06:32:49','2026-03-21 07:00:56'),
(2,'org_name_en','Water Supply Division - Phuket City Municipality','2026-03-21 06:32:49','2026-03-21 06:32:49'),
(3,'current_fiscal_year','2569','2026-03-21 06:32:49','2026-04-02 06:18:36'),
(4,'system_version','1.0.0','2026-03-21 06:32:49','2026-03-21 06:32:49'),
(5,'items_per_page','15','2026-03-21 06:32:49','2026-03-21 06:32:49'),
(16,'telegram_bot_token','8548958842:AAHPxhB59icSTCKkiWgV9_k5IQzsG5S6ulM','2026-03-31 13:47:29','2026-03-31 13:47:29'),
(17,'telegram_chat_id','8475469377','2026-03-31 13:47:29','2026-03-31 13:47:29');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','user','head','director') DEFAULT 'user',
  `department_id` int(11) DEFAULT NULL,
  `division_id` int(11) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `department_id` (`department_id`),
  KEY `division_id` (`division_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','ผู้ดูแลระบบ',NULL,NULL,'admin',NULL,NULL,'เธเธนเนเธเธนเนเธฅเธฃเธฐเธเธ',NULL,1,'2026-05-22 03:34:45','2026-03-21 06:32:49','2026-05-22 03:34:45'),
(4,'admin2','$2y$10$B3fsIIY5tY9tpdVq2lhAHOEt.eNnryYPQqY56lhzSnncq060kZuM2','บัณฑิต ปานแก้ว','',NULL,'admin',6,26,'นักวิชาการคอมพิวเตอร์',NULL,1,'2026-04-09 02:17:43','2026-03-21 09:38:05','2026-04-09 02:17:43'),
(10,'pundit','$2y$10$6gSsUXRwL/W2ssUoCg5D9urPiYwVINQ4YbzGQHluP1QaoBwEiKFiS','บัณฑิต ปานแก้ว','',NULL,'user',6,26,'นักวิชาการคอมพิวเตอร์ชำนาญการ',NULL,1,'2026-05-22 02:38:47','2026-04-01 02:52:42','2026-05-22 02:38:47'),
(13,'Arnon','$2y$10$UfCVvPeFEGwvizCsbKNVAeJGG3rnLSiONFnFGhg9R0duCPok3Dwpi','นายอานนท์ นันทะชิน','',NULL,'user',11,32,'เจ้าพนักงานธุรการชำนาญงาน',NULL,1,'2026-05-22 03:29:09','2026-05-22 02:14:02','2026-05-22 03:29:09'),
(14,'jeeyoon','$2y$10$WhmG6BX9tfar5AIf1QALT.B/rkWgkcw67ePqVC4ROcYx8PPK6zQPa','นางปฏิมาพร ระฆังทอง','',NULL,'user',6,25,'เจ้าพนักงานธุรการชำนาญงาน',NULL,1,'2026-05-22 02:49:22','2026-05-22 02:48:09','2026-05-22 02:49:22');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'naihua60_task_tracker'
--

--
-- Dumping routines for database 'naihua60_task_tracker'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-25  9:23:00
