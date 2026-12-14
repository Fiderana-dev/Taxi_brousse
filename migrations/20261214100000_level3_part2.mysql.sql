-- Niveau 3, partie 2 : préférences serveur persistantes.
CREATE TABLE IF NOT EXISTS user_preference (
    owner_type VARCHAR(20) NOT NULL,
    owner_id INT NOT NULL,
    langue VARCHAR(2) NOT NULL DEFAULT 'fr',
    notifications TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (owner_type, owner_id),
    CONSTRAINT chk_user_preference_langue CHECK (langue IN ('fr', 'en')),
    CONSTRAINT chk_user_preference_notifications CHECK (notifications IN (0, 1))
);
CREATE INDEX idx_user_preference_owner ON user_preference(owner_type, owner_id);
