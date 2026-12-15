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

-- Programme un départ quotidien pendant 30 jours pour chaque trajet de
-- démonstration. Les véhicules sont répartis à tour de rôle.
WITH RECURSIVE days(day_offset) AS (
    SELECT 1
    UNION ALL
    SELECT day_offset + 1 FROM days WHERE day_offset < 30
),
active_routes AS (
    SELECT id_trajet, ROW_NUMBER() OVER (ORDER BY id_trajet) AS route_rank
    FROM trajet
    WHERE deleted_at IS NULL
),
active_vehicles AS (
    SELECT id_voiture, ROW_NUMBER() OVER (ORDER BY id_voiture) AS vehicle_rank
    FROM voiture
),
scheduled_departures AS (
    SELECT routes.id_trajet,
           vehicles.id_voiture,
           datetime(
               'now',
               '+' || days.day_offset || ' days',
               'start of day',
               '+' || (6 + ((routes.route_rank + days.day_offset - 2) % 12)) || ' hours'
           ) AS date_depart
    FROM active_routes routes
    CROSS JOIN active_vehicles vehicles
    CROSS JOIN days
    WHERE vehicles.vehicle_rank = (
        (routes.route_rank - 1) % (SELECT COUNT(*) FROM active_vehicles)
    ) + 1
)
INSERT INTO depart_trajet (id_trajet, id_voiture, date_depart, statut_depart)
SELECT scheduled.id_trajet, scheduled.id_voiture, scheduled.date_depart, 'prevu'
FROM scheduled_departures scheduled
WHERE NOT EXISTS (
    SELECT 1
    FROM depart_trajet existing
    WHERE existing.id_trajet = scheduled.id_trajet
      AND existing.id_voiture = scheduled.id_voiture
      AND datetime(existing.date_depart) = scheduled.date_depart
);
