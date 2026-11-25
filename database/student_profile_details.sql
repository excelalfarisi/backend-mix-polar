-- POLAR: additional student profile fields (additive; does not alter existing tables)
CREATE TABLE IF NOT EXISTS `student_profile_details` (
  `id_student` VARCHAR(64) NOT NULL,
  `whatsapp_number` VARCHAR(25) NULL,
  `industry_email` VARCHAR(191) NULL,
  `domicile` VARCHAR(180) NULL,
  `bio` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_student`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
