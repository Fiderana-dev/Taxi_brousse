
PRAGMA foreign_keys = ON;

-- TABLE UTILISATEUR
CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    date_inscription DATE DEFAULT CURRENT_DATE,
    nom_utilisateur VARCHAR(100) NOT NULL,
    email_utilisateur VARCHAR(50) NOT NULL UNIQUE,
    telephone_utilisateur VARCHAR(20) NOT NULL,
    mdp_utilisateur VARCHAR(255) NOT NULL,
    status_utilisateur INTEGER DEFAULT 1
);

-- TABLE ADMIN
CREATE TABLE admin (
    id_admin INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_admin VARCHAR(100) NOT NULL,
    email_admin VARCHAR(50) UNIQUE,
    mdp_admin VARCHAR(255) NOT NULL
);

-- TABLE TYPE VOITURE
CREATE TABLE type_voiture (
    id_type_voiture INTEGER PRIMARY KEY AUTOINCREMENT,
    libele VARCHAR(100),
    nombre_place_type_voiture INTEGER NOT NULL CHECK(nombre_place_type_voiture > 0)
);

-- TABLE VOITURE
CREATE TABLE voiture (
    id_voiture INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_voiture INTEGER NOT NULL,
    num_voiture VARCHAR(50),

    FOREIGN KEY (id_type_voiture)
        REFERENCES type_voiture(id_type_voiture)
);

-- TABLE GARE ROUTIERE
CREATE TABLE gare_routier (
    id_gare_routier INTEGER PRIMARY KEY AUTOINCREMENT,
    libele VARCHAR(100) NOT NULL
);

-- TABLE TRAJET
CREATE TABLE trajet (
    id_trajet INTEGER PRIMARY KEY AUTOINCREMENT,
    id_gare_routier_depart INTEGER NOT NULL,
    id_gare_routier_destinateur INTEGER NOT NULL,
    distance INTEGER,

    FOREIGN KEY (id_gare_routier_depart)
        REFERENCES gare_routier(id_gare_routier),

    FOREIGN KEY (id_gare_routier_destinateur)
        REFERENCES gare_routier(id_gare_routier)
);

CREATE UNIQUE INDEX unique_trajet
ON trajet (id_gare_routier_depart, id_gare_routier_destinateur);

CREATE UNIQUE INDEX unique_trajet_sans_sens
ON trajet (
    MIN(id_gare_routier_depart, id_gare_routier_destinateur),
    MAX(id_gare_routier_depart, id_gare_routier_destinateur)
);

-- TABLE FRAIS TRAJET
CREATE TABLE frais_trajet (
    id_frais_trajet INTEGER PRIMARY KEY AUTOINCREMENT,
    id_trajet INTEGER NOT NULL,
    frais_trajet NUMERIC NOT NULL CHECK(frais_trajet >= 0),
    date_frais DATE DEFAULT CURRENT_DATE,

    FOREIGN KEY (id_trajet)
        REFERENCES trajet(id_trajet)
);

-- TABLE DEPART TRAJET
CREATE TABLE depart_trajet (
    id_depart INTEGER PRIMARY KEY AUTOINCREMENT,
    id_trajet INTEGER NOT NULL,
    id_voiture INTEGER NOT NULL,
    date_depart DATETIME NOT NULL,
    statut_depart VARCHAR(30) DEFAULT 'programmé',

    FOREIGN KEY (id_trajet)
        REFERENCES trajet(id_trajet),

    FOREIGN KEY (id_voiture)
        REFERENCES voiture(id_voiture)
);

-- TABLE RESERVATION
CREATE TABLE reservation (
    id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    id_depart INTEGER NOT NULL,
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,
    nombre_place_reservation INTEGER NOT NULL CHECK(nombre_place_reservation > 0),
    montant_reservation NUMERIC NOT NULL CHECK(montant_reservation >= 0),
    statut_reservation VARCHAR(30) NOT NULL DEFAULT 'en attente'
        CHECK(statut_reservation IN ('en attente', 'confirmée', 'annulée', 'expirée')),
    expires_at TEXT,

    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur),

    FOREIGN KEY (id_depart)
        REFERENCES depart_trajet(id_depart)
);

-- TABLE PAIEMENT
CREATE TABLE paiement (
    id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    montant_paiement NUMERIC NOT NULL CHECK(montant_paiement >= 0),
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    mode_paiement VARCHAR(30),
    statut_paiement VARCHAR(30) NOT NULL DEFAULT 'en attente'
        CHECK(statut_paiement IN ('en attente', 'confirmé', 'échoué', 'annulé', 'remboursé')),

    FOREIGN KEY (id_reservation)
        REFERENCES reservation(id_reservation)
);

CREATE TABLE place_voiture (
    id_place_voiture INTEGER PRIMARY KEY AUTOINCREMENT,
    id_voiture INTEGER NOT NULL,
    numero_place INTEGER NOT NULL CHECK(numero_place > 0),

    FOREIGN KEY (id_voiture)
        REFERENCES voiture(id_voiture),

    UNIQUE (id_voiture, numero_place)
);

CREATE TABLE detail_reservation (
    id_detail_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    id_place_voiture INTEGER NOT NULL,
    prix NUMERIC NOT NULL CHECK(prix >= 0),

    FOREIGN KEY (id_reservation)
        REFERENCES reservation(id_reservation),

    FOREIGN KEY (id_place_voiture)
        REFERENCES place_voiture(id_place_voiture),

    UNIQUE (id_reservation, id_place_voiture)
);