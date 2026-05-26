-- Migration: Add 'head' (หัวหน้าฝ่าย) and 'director' (ผอ.กอง) roles
-- Run this on existing databases

ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin','user','head','director') DEFAULT 'user';
