-- POLAR project detail visual cover upload.
-- Run once in phpMyAdmin after selecting polar_db. Additive only.

CREATE TABLE IF NOT EXISTS `order_project_cover_media` (
  `id_order` BIGINT NOT NULL,
  `id_student` VARCHAR(64) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(180) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_order`),
  KEY `idx_order_project_cover_student` (`id_student`),
  CONSTRAINT `fk_order_project_cover_order`
    FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
