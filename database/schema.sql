PRAGMA foreign_keys = ON;

-- TABLE UTILISATEUR
CREATE TABLE utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    date_inscription DATE DEFAULT CURRENT_DATE,
    nom_utilisateur VARCHAR(100) NOT NULL,
    email_utilisateur VARCHAR(50) NOT NULL UNIQUE,
    telephone_utilisateur VARCHAR(20) NOT NULL,
    mdp_utilisateur VARCHAR(255) NOT NULL,
    status_utilisateur INTEGER DEFAULT 1,
    email_verified_at TEXT NULL,
    pending_email VARCHAR(50) NULL,
    verification_token_hash TEXT NULL,
    verification_expires_at TEXT NULL,
    reset_token_hash TEXT NULL,
    reset_expires_at TEXT NULL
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
    libele VARCHAR(100) NOT NULL,
    nombre_place_voiture INTEGER NOT NULL,
    deleted_at TEXT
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
    deleted_at TEXT,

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
    deleted_at TEXT,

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
        CHECK(statut_paiement IN ('en attente', 'valide', 'refusé', 'confirmé', 'échoué', 'annulé', 'remboursé')),

    FOREIGN KEY (id_reservation)
        REFERENCES reservation(id_reservation)
);

CREATE TABLE place_voiture (
    id_place_voiture INTEGER PRIMARY KEY AUTOINCREMENT,
    id_voiture INTEGER NOT NULL,
    numero_place INTEGER NOT NULL,
    FOREIGN KEY (id_voiture) REFERENCES voiture(id_voiture)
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

-- Indexes des filtres et du tableau de bord (niveau 2).
CREATE INDEX IF NOT EXISTS idx_trajet_deleted_at ON trajet(deleted_at);
CREATE INDEX IF NOT EXISTS idx_type_voiture_deleted_at ON type_voiture(deleted_at);
CREATE INDEX IF NOT EXISTS idx_reservation_deleted_at ON reservation(deleted_at);
CREATE INDEX IF NOT EXISTS idx_reservation_status_date ON reservation(statut_reservation, date_reservation);

-- Niveau 3, partie 1 : sécurité des comptes et traçabilité.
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
