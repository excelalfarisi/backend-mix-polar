-- POLAR Pesan & Diskusi: additive schema only.
-- Import into polar_db using phpMyAdmin > SQL.
-- Does not drop or modify existing rows.

CREATE TABLE IF NOT EXISTS `conversation_participants` (
  `id_participant` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_conversation` bigint(20) NOT NULL,
  `id_user` bigint(20) NOT NULL,
  `participant_type` varchar(40) NOT NULL DEFAULT 'OTHER',
  `display_name` varchar(150) DEFAULT NULL,
  `organization_name` varchar(150) DEFAULT NULL,
  `avatar_label` varchar(8) DEFAULT NULL,
  `is_primary_contact` tinyint(1) NOT NULL DEFAULT 0,
  `last_read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_participant`),
  UNIQUE KEY `uq_conversation_participant_user` (`id_conversation`, `id_user`),
  KEY `idx_conversation_participant_user` (`id_user`),
  KEY `idx_conversation_participant_type` (`participant_type`),
  CONSTRAINT `fk_conversation_participants_conversation`
    FOREIGN KEY (`id_conversation`) REFERENCES `conversations` (`id_conversation`) ON DELETE CASCADE,
  CONSTRAINT `fk_conversation_participants_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `conversations`
  ADD COLUMN IF NOT EXISTS `context_type` varchar(30) DEFAULT NULL AFTER `updated_at`,
  ADD COLUMN IF NOT EXISTS `context_id` bigint(20) DEFAULT NULL AFTER `context_type`,
  ADD COLUMN IF NOT EXISTS `context_label` varchar(180) DEFAULT NULL AFTER `context_id`;
