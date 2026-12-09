CREATE INDEX IF NOT EXISTS idx_reservation_status_expires
    ON reservation (statut_reservation, expires_at);

CREATE INDEX IF NOT EXISTS idx_detail_reservation_place
    ON detail_reservation (id_place_voiture);

WITH RECURSIVE seat_numbers(numero_place) AS (
    SELECT 1
    UNION ALL
    SELECT numero_place + 1
    FROM seat_numbers
    WHERE numero_place < (
        SELECT COALESCE(MAX(nombre_place_type_voiture), 0)
        FROM type_voiture
    )
)
INSERT INTO place_voiture (id_voiture, numero_place)
SELECT v.id_voiture, seat_numbers.numero_place
FROM voiture v
JOIN type_voiture tv ON tv.id_type_voiture = v.id_type_voiture
JOIN seat_numbers ON seat_numbers.numero_place <= tv.nombre_place_type_voiture
WHERE NOT EXISTS (
    SELECT 1
    FROM place_voiture p
    WHERE p.id_voiture = v.id_voiture
      AND p.numero_place = seat_numbers.numero_place
);

CREATE TRIGGER IF NOT EXISTS validate_vehicle_capacity_insert
BEFORE INSERT ON type_voiture
WHEN NEW.nombre_place_type_voiture IS NULL OR NEW.nombre_place_type_voiture < 1
BEGIN SELECT RAISE(ABORT, 'invalid_vehicle_capacity'); END;

CREATE TRIGGER IF NOT EXISTS validate_vehicle_capacity_update
BEFORE UPDATE OF nombre_place_type_voiture ON type_voiture
WHEN NEW.nombre_place_type_voiture IS NULL
  OR NEW.nombre_place_type_voiture < 1
  OR EXISTS (
      SELECT 1
      FROM voiture v
      JOIN place_voiture p ON p.id_voiture = v.id_voiture
      WHERE v.id_type_voiture = NEW.id_type_voiture
        AND p.numero_place > NEW.nombre_place_type_voiture
  )
BEGIN SELECT RAISE(ABORT, 'invalid_vehicle_capacity'); END;

CREATE TRIGGER IF NOT EXISTS validate_seat_insert
BEFORE INSERT ON place_voiture
WHEN NOT EXISTS (
    SELECT 1
    FROM voiture v
    JOIN type_voiture tv ON tv.id_type_voiture = v.id_type_voiture
    WHERE v.id_voiture = NEW.id_voiture
      AND NEW.numero_place BETWEEN 1 AND tv.nombre_place_type_voiture
)
BEGIN SELECT RAISE(ABORT, 'invalid_vehicle_seat'); END;

CREATE TRIGGER IF NOT EXISTS validate_seat_update
BEFORE UPDATE OF id_voiture, numero_place ON place_voiture
WHEN NOT EXISTS (
    SELECT 1
    FROM voiture v
    JOIN type_voiture tv ON tv.id_type_voiture = v.id_type_voiture
    WHERE v.id_voiture = NEW.id_voiture
      AND NEW.numero_place BETWEEN 1 AND tv.nombre_place_type_voiture
)
BEGIN SELECT RAISE(ABORT, 'invalid_vehicle_seat'); END;

CREATE TRIGGER IF NOT EXISTS validate_fare_insert
BEFORE INSERT ON frais_trajet
WHEN NEW.frais_trajet IS NULL OR NEW.frais_trajet < 0
BEGIN SELECT RAISE(ABORT, 'invalid_fare'); END;

CREATE TRIGGER IF NOT EXISTS validate_fare_update
BEFORE UPDATE OF frais_trajet ON frais_trajet
WHEN NEW.frais_trajet IS NULL OR NEW.frais_trajet < 0
BEGIN SELECT RAISE(ABORT, 'invalid_fare'); END;

CREATE TRIGGER IF NOT EXISTS validate_reservation_insert
BEFORE INSERT ON reservation
WHEN COALESCE(NEW.statut_reservation, '') NOT IN (
        'en attente', 'confirmée', 'annulée', 'expirée'
    )
  OR NEW.nombre_place_reservation IS NULL
  OR NEW.nombre_place_reservation < 1
  OR NEW.montant_reservation IS NULL
  OR NEW.montant_reservation < 0
  OR (
      NEW.statut_reservation = 'en attente'
      AND (
          NEW.expires_at IS NULL
          OR datetime(NEW.expires_at) IS NULL
      )
  )
BEGIN SELECT RAISE(ABORT, 'invalid_reservation'); END;

CREATE TRIGGER IF NOT EXISTS validate_reservation_update
BEFORE UPDATE OF statut_reservation, expires_at, nombre_place_reservation, montant_reservation
ON reservation
WHEN COALESCE(NEW.statut_reservation, '') NOT IN (
        'en attente', 'confirmée', 'annulée', 'expirée'
    )
  OR NEW.nombre_place_reservation IS NULL
  OR NEW.nombre_place_reservation < 1
  OR NEW.montant_reservation IS NULL
  OR NEW.montant_reservation < 0
  OR (
      NEW.statut_reservation = 'en attente'
      AND (
          NEW.expires_at IS NULL
          OR datetime(NEW.expires_at) IS NULL
      )
  )
BEGIN SELECT RAISE(ABORT, 'invalid_reservation'); END;

CREATE TRIGGER IF NOT EXISTS validate_payment_insert
BEFORE INSERT ON paiement
WHEN COALESCE(NEW.statut_paiement, '') NOT IN (
        'en attente', 'confirmé', 'échoué', 'annulé', 'remboursé'
    )
  OR NEW.montant_paiement IS NULL
  OR NEW.montant_paiement < 0
BEGIN SELECT RAISE(ABORT, 'invalid_payment'); END;

CREATE TRIGGER IF NOT EXISTS validate_payment_update
BEFORE UPDATE OF statut_paiement, montant_paiement ON paiement
WHEN COALESCE(NEW.statut_paiement, '') NOT IN (
        'en attente', 'confirmé', 'échoué', 'annulé', 'remboursé'
    )
  OR NEW.montant_paiement IS NULL
  OR NEW.montant_paiement < 0
BEGIN SELECT RAISE(ABORT, 'invalid_payment'); END;

DROP TRIGGER IF EXISTS prevent_active_seat_double_booking_insert;
DROP TRIGGER IF EXISTS prevent_active_seat_double_booking_update;
DROP TRIGGER IF EXISTS prevent_confirmed_seat_double_booking;

CREATE TRIGGER prevent_active_seat_double_booking_insert
BEFORE INSERT ON detail_reservation
WHEN NOT EXISTS (
    SELECT 1
    FROM reservation booking
    JOIN depart_trajet departure ON departure.id_depart = booking.id_depart
    JOIN place_voiture seat ON seat.id_voiture = departure.id_voiture
    WHERE booking.id_reservation = NEW.id_reservation
      AND seat.id_place_voiture = NEW.id_place_voiture
)
OR EXISTS (
    SELECT 1
    FROM detail_reservation existing_detail
    JOIN reservation existing_booking
      ON existing_booking.id_reservation = existing_detail.id_reservation
    JOIN reservation new_booking
      ON new_booking.id_reservation = NEW.id_reservation
    WHERE existing_detail.id_place_voiture = NEW.id_place_voiture
      AND existing_detail.id_reservation <> NEW.id_reservation
      AND existing_booking.id_depart = new_booking.id_depart
      AND (
          existing_booking.statut_reservation = 'confirmée'
          OR (
              existing_booking.statut_reservation = 'en attente'
              AND datetime(existing_booking.expires_at) > CURRENT_TIMESTAMP
          )
      )
      AND (
          new_booking.statut_reservation = 'confirmée'
          OR (
              new_booking.statut_reservation = 'en attente'
              AND datetime(new_booking.expires_at) > CURRENT_TIMESTAMP
          )
      )
)
BEGIN SELECT RAISE(ABORT, 'seat_unavailable_or_mismatched'); END;

CREATE TRIGGER prevent_active_seat_double_booking_update
BEFORE UPDATE OF id_place_voiture, id_reservation ON detail_reservation
WHEN NOT EXISTS (
    SELECT 1
    FROM reservation booking
    JOIN depart_trajet departure ON departure.id_depart = booking.id_depart
    JOIN place_voiture seat ON seat.id_voiture = departure.id_voiture
    WHERE booking.id_reservation = NEW.id_reservation
      AND seat.id_place_voiture = NEW.id_place_voiture
)
OR EXISTS (
    SELECT 1
    FROM detail_reservation existing_detail
    JOIN reservation existing_booking
      ON existing_booking.id_reservation = existing_detail.id_reservation
    JOIN reservation new_booking
      ON new_booking.id_reservation = NEW.id_reservation
    WHERE existing_detail.id_place_voiture = NEW.id_place_voiture
      AND existing_detail.id_detail_reservation <> OLD.id_detail_reservation
      AND existing_booking.id_depart = new_booking.id_depart
      AND (
          existing_booking.statut_reservation = 'confirmée'
          OR (
              existing_booking.statut_reservation = 'en attente'
              AND datetime(existing_booking.expires_at) > CURRENT_TIMESTAMP
          )
      )
      AND (
          new_booking.statut_reservation = 'confirmée'
          OR (
              new_booking.statut_reservation = 'en attente'
              AND datetime(new_booking.expires_at) > CURRENT_TIMESTAMP
          )
      )
)
BEGIN SELECT RAISE(ABORT, 'seat_unavailable_or_mismatched'); END;

CREATE TRIGGER prevent_active_seat_double_booking_reservation_update
BEFORE UPDATE OF id_depart, statut_reservation, expires_at ON reservation
WHEN EXISTS (
    SELECT 1
    FROM detail_reservation own_detail
    JOIN place_voiture own_seat
      ON own_seat.id_place_voiture = own_detail.id_place_voiture
    JOIN depart_trajet new_depart ON new_depart.id_depart = NEW.id_depart
    WHERE own_detail.id_reservation = NEW.id_reservation
      AND own_seat.id_voiture <> new_depart.id_voiture
)
OR (
    (
        NEW.statut_reservation = 'confirmée'
        OR (
            NEW.statut_reservation = 'en attente'
            AND datetime(NEW.expires_at) > CURRENT_TIMESTAMP
        )
    )
    AND EXISTS (
        SELECT 1
        FROM detail_reservation own_detail
        JOIN detail_reservation other_detail
          ON other_detail.id_place_voiture = own_detail.id_place_voiture
         AND other_detail.id_reservation <> NEW.id_reservation
        JOIN reservation other_booking
          ON other_booking.id_reservation = other_detail.id_reservation
        WHERE own_detail.id_reservation = NEW.id_reservation
          AND other_booking.id_depart = NEW.id_depart
          AND (
              other_booking.statut_reservation = 'confirmée'
              OR (
                  other_booking.statut_reservation = 'en attente'
                  AND datetime(other_booking.expires_at) > CURRENT_TIMESTAMP
              )
          )
    )
)
BEGIN SELECT RAISE(ABORT, 'seat_unavailable_or_mismatched'); END;
