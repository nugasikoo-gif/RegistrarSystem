-- Phase D2: Registrar Clearance Log and Management
-- Adds clearance_logs audit table referencing clearance_requests and users.
USE `ctu_registrar_system`;

CREATE TABLE IF NOT EXISTS `clearance_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `clearance_request_id` INT(11) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `previous_status` VARCHAR(30) NULL DEFAULT NULL,
  `new_status` VARCHAR(30) NOT NULL,
  `remarks` TEXT NULL DEFAULT NULL,
  `performed_by` INT(11) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_cl_request` (`clearance_request_id`),
  INDEX `idx_cl_performer` (`performed_by`),
  CONSTRAINT `fk_cl_request` FOREIGN KEY (`clearance_request_id`) REFERENCES `clearance_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cl_performer` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
