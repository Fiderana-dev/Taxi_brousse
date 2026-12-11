-- Niveau 2 : suppression logique (deleted_at) et index des filtres/tableau de bord (MySQL).

ALTER TABLE trajet ADD COLUMN deleted_at DATETIME NULL AFTER distance;

ALTER TABLE type_voiture ADD COLUMN deleted_at DATETIME NULL AFTER nombre_place_voiture;

ALTER TABLE reservation ADD COLUMN deleted_at DATETIME NULL AFTER expires_at;

CREATE INDEX idx_trajet_deleted_at ON trajet(deleted_at);

CREATE INDEX idx_type_voiture_deleted_at ON type_voiture(deleted_at);

CREATE INDEX idx_reservation_deleted_at ON reservation(deleted_at);

CREATE INDEX idx_reservation_status_date ON reservation(statut_reservation, date_reservation);
