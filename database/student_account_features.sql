-- POLAR: additive tables for student portfolios and student advocacy tickets.
-- Run once in phpMyAdmin after selecting database polar_db.
-- No existing table is altered or dropped. `id_student` is stored as VARCHAR(64)
-- to match the existing student_profile_details compatibility strategy.

CREATE TABLE IF NOT EXISTS `student_portfolios` (
  `id_portfolio` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_student` VARCHAR(64) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `execution_type` VARCHAR(100) NOT NULL,
  `client_name` VARCHAR(180) DEFAULT NULL,
  `period_label` VARCHAR(100) DEFAULT NULL,
  `summary` TEXT NOT NULL,
  `responsibilities` TEXT NOT NULL,
  `tech_stack` TEXT NOT NULL,
  `figma_url` VARCHAR(255) DEFAULT NULL,
  `github_url` VARCHAR(255) DEFAULT NULL,
  `demo_url` VARCHAR(255) DEFAULT NULL,
  `thumbnail_path` VARCHAR(255) DEFAULT NULL,
  `report_path` VARCHAR(255) DEFAULT NULL,
  `publication_status` VARCHAR(32) NOT NULL DEFAULT 'DRAFT',
  `review_score` DECIMAL(5,2) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_portfolio`),
  KEY `idx_student_portfolios_student` (`id_student`),
  KEY `idx_student_portfolios_status` (`publication_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_issue_reports` (
  `id_report` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_code` VARCHAR(32) NOT NULL,
  `id_student` VARCHAR(64) NOT NULL,
  `id_order` BIGINT DEFAULT NULL,
  `category` VARCHAR(80) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `chronology` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'OPEN',
  `priority` VARCHAR(24) NOT NULL DEFAULT 'NORMAL',
  `submitted_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_report`),
  UNIQUE KEY `uq_student_issue_ticket` (`ticket_code`),
  KEY `idx_student_issue_reports_student` (`id_student`),
  KEY `idx_student_issue_reports_order` (`id_order`),
  KEY `idx_student_issue_reports_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
