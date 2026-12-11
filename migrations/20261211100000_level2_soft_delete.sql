-- Niveau 2 : suppression logique (deleted_at) et index des filtres/tableau de bord.
-- Applicable sur une base déjà migrée (les colonnes n'existent pas encore).

ALTER TABLE trajet ADD COLUMN deleted_at TEXT;

ALTER TABLE type_voiture ADD COLUMN deleted_at TEXT;

ALTER TABLE reservation ADD COLUMN deleted_at TEXT;

CREATE INDEX IF NOT EXISTS idx_trajet_deleted_at ON trajet(deleted_at);

CREATE INDEX IF NOT EXISTS idx_type_voiture_deleted_at ON type_voiture(deleted_at);

CREATE INDEX IF NOT EXISTS idx_reservation_deleted_at ON reservation(deleted_at);

CREATE INDEX IF NOT EXISTS idx_reservation_status_date ON reservation(statut_reservation, date_reservation);
