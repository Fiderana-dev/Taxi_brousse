-- Données de démonstration — TransNosy (taxi-brousse).
-- À appliquer après schema.sql. INSERT OR IGNORE : rejouable sans doublon.
-- Comptes : admin@taxibrousse.mg / admin123 · gestion@taxibrousse.mg / gest123 · client@taxibrousse.mg / client123
-- Le compte client de démo est vérifié (email_verified_at renseigné) : les
-- nouveaux comptes créés via /inscription ne le sont pas tant que le lien
-- envoyé dans app/log/mail.log n'a pas été ouvert.

PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO admin (id_admin, nom_admin, email_admin, mdp_admin) VALUES
    (1, 'Administrateur', 'admin@taxibrousse.mg', '$2y$10$0IcmjsZnPELcM9pMb.qBcez3.M0s2APl2uAiRYm4k5lxMqbwiQuH2'),
    (2, 'Gestionnaire', 'gestion@taxibrousse.mg', '$2y$10$pDTxJJidFGHlD/f5zkzhUeosUarZUygvghre2SY/Eei1OmLg5iNnu');

INSERT OR IGNORE INTO utilisateur
    (id_utilisateur, date_inscription, nom_utilisateur, email_utilisateur,
     telephone_utilisateur, mdp_utilisateur, status_utilisateur, email_verified_at)
VALUES
    (1, CURRENT_DATE, 'Rakoto Client', 'client@taxibrousse.mg', '0320000001',
     '$2y$10$ZUkOVtPeji3XYM/R2SBcqe/bQjk1B5P0mI3fviadImUyUdj20Ceaq', 1, CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO type_voiture (id_type_voiture, libele, nombre_place_voiture) VALUES
    (1, 'Starex', 9),
    (2, 'Phase 3', 22);

INSERT OR IGNORE INTO gare_routier (id_gare_routier, libele) VALUES
    (1, 'Gare routière Antananarivo - Analamanga'),
    (2, 'Gare routière Antsirabe - Vakinankaratra'),
    (3, 'Gare routière Ambositra - Amoron''i Mania'),
    (4, 'Gare routière Fianarantsoa - Haute Matsiatra'),
    (5, 'Gare routière Toamasina - Atsinanana');

INSERT OR IGNORE INTO voiture (id_voiture, id_type_voiture, num_voiture) VALUES
    (1, 1, 'AB-1234-MA'),
    (2, 2, 'CD-5678-MA');

INSERT OR IGNORE INTO place_voiture (id_voiture, numero_place) VALUES
    (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9),
    (2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6);

INSERT OR IGNORE INTO trajet
    (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance)
VALUES
    (1, 1, 2, 170),
    (2, 2, 3, 120),
    (3, 3, 4, 200),
    (4, 1, 5, 350);

INSERT OR IGNORE INTO frais_trajet (id_frais_trajet, id_trajet, frais_trajet, date_frais) VALUES
    (1, 1, 8000, CURRENT_DATE),
    (2, 2, 6000, CURRENT_DATE),
    (3, 3, 9000, CURRENT_DATE),
    (4, 4, 15000, CURRENT_DATE);

INSERT OR IGNORE INTO depart_trajet (id_depart, id_trajet, id_voiture, date_depart, statut_depart) VALUES
    (1, 1, 1, datetime('now', '+1 day', 'start of day', '+7 hours'), 'prevu'),
    (2, 2, 1, datetime('now', '+2 day', 'start of day', '+8 hours'), 'prevu'),
    (3, 3, 2, datetime('now', '+3 day', 'start of day', '+6 hours'), 'prevu'),
    (4, 4, 2, datetime('now', '+4 day', 'start of day', '+5 hours'), 'prevu');
