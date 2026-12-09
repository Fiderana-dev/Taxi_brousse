-- Demonstration-only fares: 100 MGA/km, rounded to 1,000 MGA, with a 5,000 MGA minimum.
-- Replace these sample prices with the operator's real fares before production use.
INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais)
SELECT
    trajet.id_trajet,
    MAX(5000, CAST((COALESCE(trajet.distance, 100) * 100 + 500) / 1000 AS INTEGER) * 1000),
    DATE('now')
FROM trajet
WHERE NOT EXISTS (
    SELECT 1
    FROM frais_trajet
    WHERE frais_trajet.id_trajet = trajet.id_trajet
);
