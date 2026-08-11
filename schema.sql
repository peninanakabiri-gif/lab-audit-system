-- =====================================================
-- MRC/UVRI/LSHTM Lab Audit - Full Database Install Script
-- Run once on a new PC via: http://localhost/mrc_uvri_la_audit1/setup.php
-- =====================================================

CREATE DATABASE IF NOT EXISTS mrc_uvri_lab_audit;
USE mrc_uvri_lab_audit;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  `user_id` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(100) NOT NULL,
  `mfa_secret` varchar(6) NOT NULL,
  `mfa_code` varchar(6) DEFAULT NULL,
  `mfa_code_expires` int(11) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Scan-to-approve login sessions (QR phone approval)
CREATE TABLE IF NOT EXISTS scan_sessions (
  `scan_id` varchar(64) NOT NULL,
  `user_id` varchar(100) NOT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 0,
  `expires` int(11) NOT NULL,
  PRIMARY KEY (`scan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Lab records table
CREATE TABLE IF NOT EXISTS lab_records (
  `record_id` int(11) NOT NULL AUTO_INCREMENT,
  `participant_name` varchar(100) NOT NULL,
  `participant_id` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `clinician_id` varchar(100) DEFAULT NULL,
  `lab_tech_id` varchar(100) DEFAULT NULL,
  `senior_tech_id` varchar(100) DEFAULT NULL,
  `doctor_id` varchar(100) DEFAULT NULL,
  `clinical_notes` text DEFAULT NULL,
  `test_results` text DEFAULT NULL,
  `tested_at` datetime DEFAULT NULL,
  `generated_report` text DEFAULT NULL,
  `report_generated_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('Initiated','Tested','Report Generated','Completed') DEFAULT 'Initiated',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`record_id`),
  KEY `clinician_id` (`clinician_id`),
  KEY `lab_tech_id` (`lab_tech_id`),
  KEY `senior_tech_id` (`senior_tech_id`),
  KEY `doctor_id` (`doctor_id`),
  CONSTRAINT `lab_records_ibfk_1` FOREIGN KEY (`clinician_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_2` FOREIGN KEY (`lab_tech_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_3` FOREIGN KEY (`senior_tech_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_4` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
