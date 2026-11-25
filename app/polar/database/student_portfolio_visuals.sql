-- POLAR Portfolio Figma refinement: additive tables only.
-- Run once in phpMyAdmin with database polar_db selected.
-- Existing student_portfolios and published portfolio data are not dropped or altered.

CREATE TABLE IF NOT EXISTS `student_portfolio_media` (
  `id_media` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_portfolio` BIGINT UNSIGNED NOT NULL,
  `media_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(180) DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_media`),
  KEY `idx_student_portfolio_media_portfolio` (`id_portfolio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_portfolio_revisions` (
  `id_revision` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_portfolio` BIGINT UNSIGNED NOT NULL,
  `version_number` INT UNSIGNED NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'PENDING_REVIEW',
  `review_note` TEXT DEFAULT NULL,
  `reviewed_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_revision`),
  UNIQUE KEY `uq_student_portfolio_revision_version` (`id_portfolio`, `version_number`),
  KEY `idx_student_portfolio_revision_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
