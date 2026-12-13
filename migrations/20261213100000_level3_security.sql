-- Niveau 3, partie 1 : réinitialisation, vérification d'e-mail, journal et historique.
ALTER TABLE utilisateur ADD COLUMN email_verified_at TEXT NULL;
ALTER TABLE utilisateur ADD COLUMN pending_email VARCHAR(50) NULL;
ALTER TABLE utilisateur ADD COLUMN verification_token_hash TEXT NULL;
ALTER TABLE utilisateur ADD COLUMN verification_expires_at TEXT NULL;
ALTER TABLE utilisateur ADD COLUMN reset_token_hash TEXT NULL;
ALTER TABLE utilisateur ADD COLUMN reset_expires_at TEXT NULL;

CREATE TABLE IF NOT EXISTS password_reset_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_password_reset_attempt_email ON password_reset_attempt(email_hash, requested_at);

CREATE TABLE IF NOT EXISTS verification_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_verification_attempt_email ON verification_attempt(email_hash, requested_at);

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NULL,
    action TEXT NOT NULL,
    cible TEXT NOT NULL,
    details TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_journal_actions_date ON journal_actions(created_at);
CREATE INDEX IF NOT EXISTS idx_journal_actions_user ON journal_actions(id_utilisateur, created_at);

CREATE TABLE IF NOT EXISTS historique_statut_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    ancien_statut TEXT NULL,
    nouveau_statut TEXT NOT NULL,
    change_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_acteur INTEGER NULL,
    FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation)
);
CREATE INDEX IF NOT EXISTS idx_historique_statut_reservation ON historique_statut_reservation(id_reservation, change_at);
