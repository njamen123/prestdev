-- Ajoute la table des réactions aux messages
CREATE TABLE IF NOT EXISTS `message_reaction` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_message` INT UNSIGNED NOT NULL,
  `id_utilisateur` INT UNSIGNED NOT NULL,
  `reaction` VARCHAR(16) NOT NULL,
  `date_reaction` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_msg_user` (`id_message`,`id_utilisateur`),
  INDEX (`id_message`),
  INDEX (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
