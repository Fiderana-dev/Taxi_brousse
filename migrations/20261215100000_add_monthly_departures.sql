-- Génère un départ quotidien pendant 30 jours pour chaque trajet actif.
-- Les véhicules sont répartis à tour de rôle et les horaires sont décalés
-- afin d'éviter de programmer toutes les lignes au même moment.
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
