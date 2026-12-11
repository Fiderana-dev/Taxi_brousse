ALTER TABLE paiement ADD COLUMN reference_paiement TEXT;

DROP TRIGGER IF EXISTS validate_payment_insert;
DROP TRIGGER IF EXISTS validate_payment_update;

UPDATE paiement
SET statut_paiement = 'valide'
WHERE statut_paiement = 'confirmé';

UPDATE paiement
SET statut_paiement = 'refusé'
WHERE statut_paiement = 'échoué';

CREATE UNIQUE INDEX IF NOT EXISTS unique_payment_reference
    ON paiement (lower(trim(reference_paiement)))
    WHERE reference_paiement IS NOT NULL AND trim(reference_paiement) <> '';

CREATE UNIQUE INDEX IF NOT EXISTS unique_pending_payment_per_reservation
    ON paiement (id_reservation)
    WHERE statut_paiement = 'en attente';

CREATE UNIQUE INDEX IF NOT EXISTS unique_valid_payment_per_reservation
    ON paiement (id_reservation)
    WHERE statut_paiement = 'valide';

CREATE TRIGGER validate_payment_insert
BEFORE INSERT ON paiement
WHEN COALESCE(NEW.statut_paiement, '') <> 'en attente'
  OR NEW.montant_paiement IS NULL
  OR NEW.montant_paiement <= 0
  OR length(trim(COALESCE(NEW.mode_paiement, ''))) = 0
  OR length(trim(COALESCE(NEW.reference_paiement, ''))) < 4
  OR length(trim(COALESCE(NEW.reference_paiement, ''))) > 100
  OR EXISTS (
      SELECT 1
      FROM paiement existing
      WHERE existing.id_reservation = NEW.id_reservation
        AND existing.statut_paiement = 'valide'
  )
  OR NOT EXISTS (
      SELECT 1
      FROM reservation booking
      WHERE booking.id_reservation = NEW.id_reservation
        AND booking.statut_reservation = 'en attente'
        AND datetime(booking.expires_at) > CURRENT_TIMESTAMP
        AND booking.montant_reservation = NEW.montant_paiement
        AND booking.nombre_place_reservation = (
            SELECT COUNT(*)
            FROM detail_reservation detail
            WHERE detail.id_reservation = booking.id_reservation
        )
        AND booking.montant_reservation = (
            SELECT COALESCE(SUM(detail.prix), 0)
            FROM detail_reservation detail
            WHERE detail.id_reservation = booking.id_reservation
        )
  )
BEGIN SELECT RAISE(ABORT, 'invalid_pending_payment'); END;

CREATE TRIGGER validate_payment_update
BEFORE UPDATE OF statut_paiement, montant_paiement, id_reservation ON paiement
WHEN COALESCE(NEW.statut_paiement, '') NOT IN (
        'en attente', 'valide', 'refusé', 'remboursé', 'annulé'
    )
  OR NEW.montant_paiement IS NULL
  OR NEW.montant_paiement <= 0
  OR (
      NEW.statut_paiement <> OLD.statut_paiement
      AND NOT (
          (OLD.statut_paiement = 'en attente'
              AND NEW.statut_paiement IN ('valide', 'refusé'))
          OR (OLD.statut_paiement = 'valide'
              AND NEW.statut_paiement = 'remboursé')
      )
  )
  OR (
      NEW.statut_paiement = 'valide'
      AND NOT EXISTS (
          SELECT 1
          FROM reservation booking
          WHERE booking.id_reservation = NEW.id_reservation
            AND booking.statut_reservation = 'en attente'
            AND datetime(booking.expires_at) > CURRENT_TIMESTAMP
            AND booking.montant_reservation = NEW.montant_paiement
            AND booking.nombre_place_reservation = (
                SELECT COUNT(*)
                FROM detail_reservation detail
                WHERE detail.id_reservation = booking.id_reservation
            )
            AND booking.montant_reservation = (
                SELECT COALESCE(SUM(detail.prix), 0)
                FROM detail_reservation detail
                WHERE detail.id_reservation = booking.id_reservation
            )
      )
  )
BEGIN SELECT RAISE(ABORT, 'invalid_payment_transition'); END;

CREATE TRIGGER prevent_reservation_confirmation_without_valid_payment
BEFORE UPDATE OF statut_reservation ON reservation
WHEN NEW.statut_reservation = 'confirmée'
  AND OLD.statut_reservation <> 'confirmée'
  AND (
      OLD.statut_reservation <> 'en attente'
      OR datetime(OLD.expires_at) IS NULL
      OR datetime(OLD.expires_at) <= CURRENT_TIMESTAMP
      OR NOT EXISTS (
          SELECT 1
          FROM paiement payment
          WHERE payment.id_reservation = NEW.id_reservation
            AND payment.statut_paiement = 'valide'
            AND payment.montant_paiement = NEW.montant_reservation
      )
  )
BEGIN SELECT RAISE(ABORT, 'reservation_requires_valid_payment'); END;

CREATE TRIGGER prevent_confirmed_reservation_insert_without_payment
BEFORE INSERT ON reservation
WHEN NEW.statut_reservation = 'confirmée'
BEGIN SELECT RAISE(ABORT, 'reservation_requires_valid_payment'); END;
