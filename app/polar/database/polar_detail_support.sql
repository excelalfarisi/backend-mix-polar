-- POLAR: additive support tables for job detail, company profile, student documents and bookmarks.
-- Import this file into the existing polar_db database using phpMyAdmin > SQL.
-- No existing table or row is dropped or modified, except adding one nullable application column.

CREATE TABLE IF NOT EXISTS `job_details` (
  `id_job_detail` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_job` bigint(20) NOT NULL,
  `internship_duration` varchar(100) DEFAULT NULL,
  `internship_period` varchar(100) DEFAULT NULL,
  `quota_students` smallint(5) unsigned DEFAULT NULL,
  `placement_address` varchar(255) DEFAULT NULL,
  `conversion_sks` smallint(5) unsigned DEFAULT NULL,
  `benefits` JSON DEFAULT NULL,
  `responsibilities` JSON DEFAULT NULL,
  `recommended_majors` JSON DEFAULT NULL,
  `required_competencies` JSON DEFAULT NULL,
  `preferred_competencies` JSON DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_job_detail`),
  UNIQUE KEY `uq_job_details_job` (`id_job`),
  CONSTRAINT `fk_job_details_job` FOREIGN KEY (`id_job`) REFERENCES `jobs` (`id_job`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `company_profile_details` (
  `id_company_profile` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_company` bigint(20) NOT NULL,
  `industry_sector` varchar(150) DEFAULT NULL,
  `ownership_type` varchar(150) DEFAULT NULL,
  `founded_period` varchar(100) DEFAULT NULL,
  `employee_scale` varchar(100) DEFAULT NULL,
  `operational_area` varchar(150) DEFAULT NULL,
  `vision` text DEFAULT NULL,
  `mission` text DEFAULT NULL,
  `work_culture` JSON DEFAULT NULL,
  `collaboration_focus` JSON DEFAULT NULL,
  `official_hr_email` varchar(150) DEFAULT NULL,
  `official_hr_phone` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_company_profile`),
  UNIQUE KEY `uq_company_profile_company` (`id_company`),
  CONSTRAINT `fk_company_profile_company` FOREIGN KEY (`id_company`) REFERENCES `companies` (`id_company`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `company_legal_documents` (
  `id_company_document` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_company` bigint(20) NOT NULL,
  `document_type` varchar(80) NOT NULL,
  `document_number` varchar(150) DEFAULT NULL,
  `verification_status` varchar(30) NOT NULL DEFAULT 'PENDING',
  `valid_until` date DEFAULT NULL,
  `document_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_company_document`),
  KEY `idx_company_legal_company_type` (`id_company`, `document_type`),
  CONSTRAINT `fk_company_legal_company` FOREIGN KEY (`id_company`) REFERENCES `companies` (`id_company`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_documents` (
  `id_student_document` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_student` bigint(20) NOT NULL,
  `document_type` varchar(40) NOT NULL,
  `file_name` varchar(180) NOT NULL,
  `file_url` varchar(255) DEFAULT NULL,
  `verification_status` varchar(30) NOT NULL DEFAULT 'PENDING',
  `verification_note` text DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_student_document`),
  UNIQUE KEY `uq_student_documents_student_type` (`id_student`, `document_type`),
  CONSTRAINT `fk_student_documents_student` FOREIGN KEY (`id_student`) REFERENCES `students` (`id_student`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_bookmarks` (
  `id_bookmark` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_job` bigint(20) NOT NULL,
  `id_student` bigint(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_bookmark`),
  UNIQUE KEY `uq_job_bookmarks_job_student` (`id_job`, `id_student`),
  CONSTRAINT `fk_job_bookmarks_job` FOREIGN KEY (`id_job`) REFERENCES `jobs` (`id_job`) ON DELETE CASCADE,
  CONSTRAINT `fk_job_bookmarks_student` FOREIGN KEY (`id_student`) REFERENCES `students` (`id_student`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `job_applications`
  ADD COLUMN IF NOT EXISTS `portfolio_url` varchar(255) DEFAULT NULL AFTER `cv_url`;
