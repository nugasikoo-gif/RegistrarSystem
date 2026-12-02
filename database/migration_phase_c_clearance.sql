-- Phase C: Student Clearance Request and Cancellation Module
-- Creates the clearance_requests table with FK to users and cancellation tracking.
USE `ctu_registrar_system`;

CREATE TABLE IF NOT EXISTS `clearance_requests` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL,
  `semester` VARCHAR(30) NOT NULL,
  `degree_program` VARCHAR(150) NOT NULL,
  `college_department` VARCHAR(120) NOT NULL,
  `purpose` TEXT NOT NULL,
  `status` ENUM('Pending', 'Processing', 'Approved', 'Completed', 'Rejected') NOT NULL DEFAULT 'Pending',
  `is_cancelled` TINYINT(1) NOT NULL DEFAULT 0,
  `cancelled_at` DATETIME NULL DEFAULT NULL,
  `processed_by` INT(11) NULL DEFAULT NULL,
  `remarks` TEXT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_clearance_user` (`user_id`),
  INDEX `idx_clearance_status` (`status`),
  INDEX `idx_clearance_ay` (`academic_year`),
  INDEX `idx_clearance_cancelled` (`is_cancelled`),
  CONSTRAINT `fk_clearance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_clearance_processor` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
