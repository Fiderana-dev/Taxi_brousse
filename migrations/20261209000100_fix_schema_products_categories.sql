PRAGMA foreign_keys = OFF;

ALTER TABLE type_voiture RENAME COLUMN nombre_place_type_voiture TO nombre_place_voiture;

CREATE TABLE place_voiture_new (
    id_place_voiture INTEGER PRIMARY KEY AUTOINCREMENT,
    id_voiture INTEGER NOT NULL,
    numero_place INTEGER NOT NULL,
    FOREIGN KEY (id_voiture) REFERENCES voiture(id_voiture)
);

INSERT INTO place_voiture_new (id_place_voiture, id_voiture, numero_place)
SELECT id, id_voiture, numero_place FROM place_voiture;

DROP TABLE place_voiture;
ALTER TABLE place_voiture_new RENAME TO place_voiture;

CREATE TABLE detail_reservation_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    id_place_voiture INTEGER NOT NULL,
    prix REAL NOT NULL,
    FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation),
    FOREIGN KEY (id_place_voiture) REFERENCES place_voiture(id_place_voiture),
    UNIQUE (id_reservation, id_place_voiture)
);

INSERT INTO detail_reservation_new (id, id_reservation, id_place_voiture, prix)
SELECT id, id_reservation, id_place_voiture, prix FROM detail_reservation;

DROP TABLE detail_reservation;
ALTER TABLE detail_reservation_new RENAME TO detail_reservation;

PRAGMA foreign_keys = ON;
