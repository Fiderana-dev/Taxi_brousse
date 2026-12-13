-- Niveau 3, partie 1 : réinitialisation, vérification d'e-mail, journal et historique.
ALTER TABLE `utilisateur` ADD COLUMN `email_verified_at` DATETIME NULL;
ALTER TABLE `utilisateur` ADD COLUMN `pending_email` VARCHAR(50) NULL;
ALTER TABLE `utilisateur` ADD COLUMN `verification_token_hash` VARCHAR(64) NULL;
ALTER TABLE `utilisateur` ADD COLUMN `verification_expires_at` DATETIME NULL;
ALTER TABLE `utilisateur` ADD COLUMN `reset_token_hash` VARCHAR(64) NULL;
ALTER TABLE `utilisateur` ADD COLUMN `reset_expires_at` DATETIME NULL;

CREATE TABLE IF NOT EXISTS `password_reset_attempt` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email_hash` VARCHAR(64) NOT NULL,
    `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_password_reset_attempt_email` (`email_hash`, `requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `verification_attempt` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email_hash` VARCHAR(64) NOT NULL,
    `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_verification_attempt_email` (`email_hash`, `requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `journal_actions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_utilisateur` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `cible` VARCHAR(150) NOT NULL,
    `details` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_journal_actions_date` (`created_at`),
    KEY `idx_journal_actions_user` (`id_utilisateur`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `historique_statut_reservation` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_reservation` INT UNSIGNED NOT NULL,
    `ancien_statut` VARCHAR(30) NULL,
    `nouveau_statut` VARCHAR(30) NOT NULL,
    `change_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `id_acteur` INT UNSIGNED NULL,
    PRIMARY KEY (`id`),
    KEY `idx_historique_statut_reservation` (`id_reservation`, `change_at`),
    CONSTRAINT `fk_historique_reservation` FOREIGN KEY (`id_reservation`) REFERENCES `reservation` (`id_reservation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
