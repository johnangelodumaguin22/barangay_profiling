-- ============================================================
--  Barangay Profiling & Records System — FRESH INSTALL (web hosting)
--
--  For a new, empty database (e.g. on InfinityFree or any PHP + MySQL host):
--    1. Create the database in the host's control panel.
--    2. Open it in phpMyAdmin → Import → choose this file → Go.
--    3. (Optional) Import sample_data.sql for fictional demo residents.
--
--  Works on MySQL 5.7/8 and MariaDB. Does not create/select a database
--  (shared hosts don't allow that) — import it INTO the database you made.
--  For the local XAMPP setup keep using barangay_profiling.sql.
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+08:00';
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `staff_id` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `first_name` varchar(60) DEFAULT NULL,
  `middle_name` varchar(60) DEFAULT NULL,
  `last_name` varchar(60) DEFAULT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `position_code` varchar(10) DEFAULT NULL,
  `purok` varchar(60) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `id_document_path` varchar(255) DEFAULT NULL,
  `role` enum('superadmin','admin','captain','secretary','staff') NOT NULL DEFAULT 'staff',
  `requested_role` enum('admin','captain','secretary','staff') DEFAULT NULL,
  `status` enum('pending','active','disabled') NOT NULL DEFAULT 'pending',
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_staff_id` (`staff_id`),
  UNIQUE KEY `uq_users_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_action_time` (`action`,`created_at`),
  KEY `idx_logs_username_action_time` (`username`,`action`,`created_at`),
  KEY `idx_logs_ip_action_time` (`ip_address`,`action`,`created_at`),
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_id_sequences` (
  `position_code` varchar(10) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `last_no` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`position_code`,`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `households` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `household_no` varchar(20) NOT NULL,
  `purok` varchar(50) NOT NULL,
  `address_line` varchar(150) DEFAULT NULL,
  `is_4ps` tinyint(1) NOT NULL DEFAULT 0,
  `fourps_id` varchar(30) DEFAULT NULL,
  `last_profiled_at` date DEFAULT NULL,
  `encoded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `household_no` (`household_no`),
  KEY `idx_households_purok` (`purok`),
  KEY `idx_households_profiled` (`last_profiled_at`),
  KEY `fk_households_encoder` (`encoded_by`),
  CONSTRAINT `fk_households_encoder` FOREIGN KEY (`encoded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `residents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `household_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `sex` enum('M','F') NOT NULL,
  `birth_date` date NOT NULL,
  `civil_status` enum('single','married','widowed','separated','live-in') NOT NULL DEFAULT 'single',
  `relationship_to_head` varchar(30) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `residency_since` date DEFAULT NULL,
  `is_registered_voter` tinyint(1) NOT NULL DEFAULT 0,
  `is_pwd` tinyint(1) NOT NULL DEFAULT 0,
  `pwd_id_no` varchar(30) DEFAULT NULL,
  `is_solo_parent` tinyint(1) NOT NULL DEFAULT 0,
  `is_4ps_member` tinyint(1) NOT NULL DEFAULT 0,
  `is_out_of_school_youth` tinyint(1) NOT NULL DEFAULT 0,
  `is_social_pensioner` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','moved_out','deceased') NOT NULL DEFAULT 'active',
  `encoded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_residents_status_birth` (`status`,`birth_date`),
  KEY `idx_residents_household` (`household_id`),
  KEY `idx_residents_created` (`created_at`),
  KEY `fk_residents_encoder` (`encoded_by`),
  CONSTRAINT `fk_residents_encoder` FOREIGN KEY (`encoded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_residents_household` FOREIGN KEY (`household_id`) REFERENCES `households` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ------------------------------------------------------------
-- Accounts (passwords are NOT written here — ask the project owner;
-- change them right after the first sign-in)
--   SuperAdmin1    Super Admin          → System Dashboard
--   Maria.Santos1  Barangay Secretary   → Staff Dashboard
--   Demo.Viewer1   Staff / Encoder      → Staff Dashboard (for visitors)
-- ------------------------------------------------------------
INSERT INTO users (username, staff_id, password_hash, full_name, first_name, last_name,
                   position, position_code, purok, email, mobile, role, status, approved_at) VALUES
('SuperAdmin1', NULL, '$2y$10$1jh6Wx61dZIdmNonA3znfenGHfbZBKrzauSY7rpZSvjK6sUOl7cK6',
 'Super Administrator', 'Super', 'Administrator', 'MIS Officer', NULL, NULL, NULL, NULL, 'superadmin', 'active', NOW()),
('Maria.Santos1', 'HUM-2026-SEC-001', '$2y$10$fBwTkT1CBiU4KT6.x2FHtux10tWCHA3.NXXNf0TbjYh8iLVlEoxiW',
 'Maria Santos', 'Maria', 'Santos', 'Barangay Secretary', 'SEC', 'All Puroks (Barangay-wide)',
 'maria.santos@example.com', '09170000001', 'secretary', 'active', NOW()),
('Demo.Viewer1', 'HUM-2026-ENC-001', '$2y$10$CZmlTwwsj7AnAj0e2/PxWOhobz1u6IlXqWjFGuzsQKNIYQwNS1rLi',
 'Demo Viewer', 'Demo', 'Viewer', 'Records / Encoder Staff', 'ENC', 'All Puroks (Barangay-wide)',
 'demo.viewer@example.com', '09170000002', 'staff', 'active', NOW());

INSERT INTO staff_id_sequences (position_code, year, last_no) VALUES ('SEC', 2026, 1), ('ENC', 2026, 1);
