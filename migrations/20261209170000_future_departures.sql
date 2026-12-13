-- Demo: one bookable departure per route for tomorrow.
-- The initial demo departures were all dated the day they were inserted and
-- quickly became unavailable, which made the reservation flow look broken.
INSERT INTO depart_trajet (id_trajet, id_voiture, date_depart, statut_depart)
SELECT t.id_trajet,
       ((t.id_trajet - 1) % 10) + 1,
       date('now', '+1 day') || ' ' || printf('%02d:00:00', 6 + (t.id_trajet % 13)),
       'prevu'
FROM trajet t
WHERE NOT EXISTS (
    SELECT 1 FROM depart_trajet d
    WHERE d.id_trajet = t.id_trajet
      AND date(d.date_depart) = date('now', '+1 day')
);
