-- Niveau 3, partie 2 : préférences serveur persistantes.
CREATE TABLE IF NOT EXISTS user_preference (
    owner_type TEXT NOT NULL,
    owner_id INTEGER NOT NULL,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK(langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK(notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (owner_type, owner_id)
);
CREATE INDEX IF NOT EXISTS idx_user_preference_owner ON user_preference(owner_type, owner_id);
