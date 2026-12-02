-- Phase D1: Released Documents Log
-- Adds released_by and released_at to document_requests while strictly preserving the existing status ENUM.
USE `ctu_registrar_system`;

ALTER TABLE `document_requests`
  ADD COLUMN IF NOT EXISTS `released_by` INT(11) NULL DEFAULT NULL AFTER `updated_at`,
  ADD COLUMN IF NOT EXISTS `released_at` DATETIME NULL DEFAULT NULL AFTER `released_by`;

ALTER TABLE `document_requests`
  ADD INDEX `idx_dr_released_at` (`released_at`),
  ADD CONSTRAINT `fk_dr_released_by` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
