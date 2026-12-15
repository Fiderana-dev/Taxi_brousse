<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * @property int $id_reservation
 * @property string|null $deleted_at
 */
class Reservation extends ActiveRecord
{
    protected string $primaryKey = 'id_reservation';

    /** @var SimplePdo */
    private $db;

    /** Statuts métier autorisés (identiques aux contraintes de la migration d'intégrité). */
    private const STATUSES = ['en attente', 'confirmée', 'annulée', 'expirée'];

    /** Seuil fixe de places libres restantes déclenchant l'alerte de stock bas. */
    private const LOW_STOCK_THRESHOLD = 3;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'reservation');
    }

    /** @return array<int,string> */
    public function statuses(): array
    {
        return self::STATUSES;
    }

    /**
     * @return array{
     *     vehicle_id:int,
     *     vehicle_number:string,
     *     vehicle_type:string,
     *     departure_time:string,
     *     unit_price:?float,
     *     seats:array<int,array{id:int,number:int,available:bool}>
     * }|null
     */
    public function getSeatSelection(int $routeId, int $departureId, string $date): ?array
    {
        $departure = $this->getEligibleDeparture($routeId, $departureId, $date);
        if ($departure === null) {
            return null;
        }

        return [
            'vehicle_id' => (int) $departure['id_voiture'],
            'vehicle_number' => (string) ($departure['num_voiture'] ?? ''),
            'vehicle_type' => (string) ($departure['vehicle_type'] ?? ''),
            'departure_time' => (string) $departure['departure_time'],
            'unit_price' => $this->getFareForDeparture($routeId, $date),
            'seats' => $this->getSeatsForDeparture($departureId),
        ];
    }

    /**
     * @param array<int,mixed> $seatIds
     * @return array{id:int,expires_at:string,seat_count:int,total:float}
     */
    public function createPendingReservation(
        int $userId,
        int $routeId,
        int $departureId,
        string $date,
        array $seatIds
    ): array {
        if ($userId < 1 || $routeId < 1 || $departureId < 1 || $seatIds === []) {
            throw new RuntimeException('Sélectionnez au moins une place valide.');
        }

        $normalizedSeatIds = [];
        foreach ($seatIds as $seatId) {
            if (!is_int($seatId) || $seatId < 1 || in_array($seatId, $normalizedSeatIds, true)) {
                throw new RuntimeException('La sélection des places est invalide.');
            }
            $normalizedSeatIds[] = $seatId;
        }
        sort($normalizedSeatIds, SORT_NUMERIC);

        $transactionOpen = false;
        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOpen = true;

            if (!$this->isActiveUser($userId)) {
                throw new RuntimeException('Votre compte n’est plus actif. Veuillez vous reconnecter.');
            }

            $departure = $this->getEligibleDeparture($routeId, $departureId, $date);
            if ($departure === null) {
                throw new RuntimeException('Ce départ n’est plus disponible.');
            }

            $seats = $this->getSeatsForDeparture($departureId);
            $seatMap = [];
            foreach ($seats as $seat) {
                $seatMap[$seat['id']] = $seat;
            }

            foreach ($normalizedSeatIds as $seatId) {
                if (!isset($seatMap[$seatId])) {
                    throw new RuntimeException('Une place sélectionnée ne correspond pas au véhicule du départ.');
                }
                if (!$seatMap[$seatId]['available']) {
                    throw new RuntimeException('Une place sélectionnée vient d’être réservée. Choisissez à nouveau.');
                }
            }

            $unitPrice = $this->getFareForDeparture($routeId, $date);
            if ($unitPrice === null) {
                throw new RuntimeException('Le tarif de ce trajet n’est pas encore configuré.');
            }

            $total = $unitPrice * count($normalizedSeatIds);
            $this->db->runQuery(
                "INSERT INTO reservation
                    (id_utilisateur, id_depart, nombre_place_reservation, montant_reservation,
                     statut_reservation, expires_at)
                 VALUES (?, ?, ?, ?, 'en attente', datetime('now', '+10 minutes'))",
                [$userId, $departureId, count($normalizedSeatIds), $total]
            );
            $reservationId = (int) $this->db->lastInsertId();
            $this->recordStatusChange($reservationId, null, 'en attente', $userId);

            $insertSeat = $this->db->prepare(
                'INSERT INTO detail_reservation (id_reservation, id_place_voiture, prix)
                 VALUES (?, ?, ?)'
            );
            foreach ($normalizedSeatIds as $seatId) {
                $insertSeat->execute([$reservationId, $seatId, $unitPrice]);
            }

            $reservation = $this->queryOne(
                'SELECT expires_at FROM reservation WHERE id_reservation = :reservation_id',
                ['reservation_id' => $reservationId]
            );
            if ($reservation === null) {
                throw new LogicException('The pending reservation was not persisted.');
            }

            $this->db->exec('COMMIT');
            $transactionOpen = false;

            return [
                'id' => $reservationId,
                'expires_at' => (string) $reservation['expires_at'],
                'seat_count' => count($normalizedSeatIds),
                'total' => $total,
            ];
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->exec('ROLLBACK');
            }

            if (
                $exception instanceof PDOException
                && strpos($exception->getMessage(), 'seat_unavailable') !== false
            ) {
                throw new RuntimeException(
                    'Une place sélectionnée vient d’être réservée. Choisissez à nouveau.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }

    /**
     * @return array{id:int,expires_at:string,seat_count:int,total:float,seats:array<int,int>,statut:string}|null
     */
    public function getOwnedReservation(int $reservationId, int $userId): ?array
    {
        $row = $this->queryOne(
            'SELECT id_reservation, expires_at, nombre_place_reservation, montant_reservation,
                    statut_reservation
             FROM reservation
             WHERE id_reservation = :reservation_id
               AND id_utilisateur = :user_id
               AND deleted_at IS NULL',
            [
                'reservation_id' => $reservationId,
                'user_id' => $userId,
            ]
        );
        if ($row === null) {
            return null;
        }

        return $this->formatDetail($row);
    }

    /**
     * Liste filtrée et triée d'une réservation : une ligne = une commande.
     * Le total affiché en pied de liste est calculé par sumConfirmed(), utilisé
     * aussi par le tableau de bord (cohérence des totaux).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listForUser(int $userId, string $status, string $date, string $sort): array
    {
        $sql = $this->listSelect() . ' WHERE r.deleted_at IS NULL AND r.id_utilisateur = ?';
        $params = [$userId];

        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND r.statut_reservation = ?';
            $params[] = $status;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $sql .= ' AND date(r.date_reservation) = ?';
            $params[] = $date;
        }

        $sql .= ' ORDER BY ' . $this->listOrder($sort) . ', r.id_reservation DESC';

        return $this->db->runQuery($sql, $params)->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function listAll(string $status, string $date, string $sort, string $client, string $alert = ''): array
    {
        $sql = $this->listSelect() . ' WHERE r.deleted_at IS NULL';
        $params = [];

        if ($alert === 'en-retard') {
            $sql .= " AND r.statut_reservation = 'en attente'"
                . ' AND datetime(d.date_depart) < CURRENT_TIMESTAMP';
        } elseif ($alert === 'stock-bas') {
            $sql .= ' AND r.id_depart IN (SELECT id_depart FROM ('
                . $this->lowStockDeparturesSql() . ') AS low_stock)';
        }

        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND r.statut_reservation = ?';
            $params[] = $status;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $sql .= ' AND date(r.date_reservation) = ?';
            $params[] = $date;
        }
        if ($client !== '') {
            $sql .= ' AND (u.nom_utilisateur LIKE ? OR u.email_utilisateur LIKE ?)';
            $params[] = '%' . $client . '%';
            $params[] = '%' . $client . '%';
        }

        $sql .= ' ORDER BY ' . $this->listOrder($sort) . ', r.id_reservation DESC';

        return $this->db->runQuery($sql, $params)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function detail(int $id, ?int $userId = null): ?array
    {
        $sql = $this->listSelect() . ' WHERE r.deleted_at IS NULL AND r.id_reservation = ?';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND r.id_utilisateur = ?';
            $params[] = $userId;
        }

        $row = $this->db->runQuery($sql, $params)->fetch();
        if (!is_array($row)) {
            return null;
        }

        $seatRows = $this->queryRows(
            'SELECT d.id_detail_reservation, d.prix, p.numero_place
             FROM detail_reservation d
             JOIN place_voiture p ON p.id_place_voiture = d.id_place_voiture
             WHERE d.id_reservation = :id
             ORDER BY p.numero_place',
            ['id' => $id]
        );

        $row['lignes'] = $seatRows;
        $row['total_lignes'] = array_sum(array_map(
            static function (array $line): float {
                return (float) $line['prix'];
            },
            $seatRows
        ));

        return $row;
    }

    /**
     * @return array{du_jour:int,en_attente:int,ca_confirme:float,periode:int,ca_periode:float,annulees:int}
     */
    public function stats(string $period): array
    {
        $window = $this->periodWindow($period);
        $duJour = $this->scalar('SELECT COUNT(*) AS total FROM reservation
            WHERE deleted_at IS NULL AND date(date_reservation) = date(\'now\')');
        $enAttente = $this->scalar("SELECT COUNT(*) AS total FROM reservation
            WHERE deleted_at IS NULL AND statut_reservation = 'en attente'
              AND datetime(expires_at) > CURRENT_TIMESTAMP");
        $caConfirme = $this->scalar("SELECT COALESCE(SUM(montant_reservation), 0) AS total
            FROM reservation WHERE deleted_at IS NULL AND statut_reservation = 'confirmée'");
        $periode = $this->scalar('SELECT COUNT(*) AS total FROM reservation
            WHERE deleted_at IS NULL AND ' . $window['condition'], $window['params']);
        $caPeriode = $this->scalar("SELECT COALESCE(SUM(montant_reservation), 0) AS total
            FROM reservation
            WHERE deleted_at IS NULL AND statut_reservation = 'confirmée'
              AND " . $window['condition'], $window['params']);
        $annulees = $this->scalar("SELECT COUNT(*) AS total FROM reservation
            WHERE deleted_at IS NULL AND statut_reservation = 'annulée'
              AND " . $window['condition'], $window['params']);

        return [
            'du_jour' => (int) $duJour,
            'en_attente' => (int) $enAttente,
            'ca_confirme' => (float) $caConfirme,
            'periode' => (int) $periode,
            'ca_periode' => (float) $caPeriode,
            'annulees' => (int) $annulees,
        ];
    }

    /**
     * Série temporelle pour le graphique : par heure sur une journée, par jour sinon.
     *
     * @return array<int,array{libelle:string,reservations:int,ca:float}>
     */
    public function dailySeries(string $period): array
    {
        if ($period === 'jour') {
            $rows = $this->queryRows(
                "SELECT printf('%02d', CAST(strftime('%H', date_reservation) AS INTEGER)) AS bucket,
                        COUNT(*) AS reservations,
                        COALESCE(SUM(CASE WHEN statut_reservation = 'confirmée'
                            THEN montant_reservation ELSE 0 END), 0) AS ca
                 FROM reservation
                 WHERE deleted_at IS NULL AND date(date_reservation) = date('now')
                 GROUP BY bucket ORDER BY bucket"
            );
            $label = static function (string $bucket): string {
                return $bucket . ' h';
            };
        } else {
            $window = $this->periodWindow($period);
            $rows = $this->queryRows(
                'SELECT date(date_reservation) AS bucket,
                        COUNT(*) AS reservations,
                        COALESCE(SUM(CASE WHEN statut_reservation = \'confirmée\'
                            THEN montant_reservation ELSE 0 END), 0) AS ca
                 FROM reservation
                 WHERE deleted_at IS NULL AND ' . $window['condition'] . '
                 GROUP BY bucket ORDER BY bucket',
                $window['params']
            );
            $label = static function (string $bucket): string {
                return substr($bucket, 8) . '/' . substr($bucket, 5, 2);
            };
        }

        return array_map(
            static function (array $row) use ($label): array {
                return [
                    'libelle' => $label((string) $row['bucket']),
                    'reservations' => (int) $row['reservations'],
                    'ca' => (float) $row['ca'],
                ];
            },
            $rows
        );
    }

    /** Total confirmé : même calcul que le pied de liste des réservations. */
    public function sumConfirmed(): float
    {
        return (float) $this->scalar(
            "SELECT COALESCE(SUM(montant_reservation), 0) AS total
             FROM reservation WHERE deleted_at IS NULL AND statut_reservation = 'confirmée'"
        );
    }

    /**
     * Alertes du tableau de bord, calculées côté base de données
     * (une requête SQL par type d'alerte ; aucun comptage en PHP).
     *
     * @return array<int,array{icon:string,label:string,url:string}>
     */
    public function alerts(): array
    {
        $alerts = [];

        $lowStock = (int) $this->scalar(
            'SELECT COUNT(*) AS total FROM (' . $this->lowStockDeparturesSql() . ') AS low_stock'
        );
        if ($lowStock > 0) {
            $alerts[] = [
                'icon' => '⚠',
                'label' => 'Stock bas : ' . $lowStock . ' départ(s) à venir avec '
                    . self::LOW_STOCK_THRESHOLD . ' places libres ou moins',
                'url' => '/admin/reservations?alerte=stock-bas',
            ];
        }

        $late = (int) $this->scalar(
            "SELECT COUNT(*) AS total FROM reservation r
             JOIN depart_trajet d ON d.id_depart = r.id_depart
             WHERE r.deleted_at IS NULL
               AND r.statut_reservation = 'en attente'
               AND datetime(d.date_depart) < CURRENT_TIMESTAMP"
        );
        if ($late > 0) {
            $alerts[] = [
                'icon' => '⏰',
                'label' => 'Réservations en retard : ' . $late
                    . ' réservation(s) en attente avec un départ déjà passé',
                'url' => '/admin/reservations?alerte=en-retard',
            ];
        }

        return $alerts;
    }

    /**
     * Départs futurs programmés dont le nombre de places libres restantes
     * est inférieur ou égal au seuil fixe. Une place est occupée si une
     * réservation confirmée, ou en attente non expirée, l'utilise sur le
     * même départ (même règle que getSeatsForDeparture()).
     */
    private function lowStockDeparturesSql(): string
    {
        return 'SELECT depart.id_depart, depart.gare_depart, depart.gare_arrivee, '
            . 'depart.date_depart, depart.places_total, depart.places_occupees, '
            . 'depart.places_total - depart.places_occupees AS places_libres '
            . 'FROM ('
            . 'SELECT d.id_depart, gd.libele AS gare_depart, ga.libele AS gare_arrivee, '
            . 'd.date_depart, '
            . '(SELECT COUNT(*) FROM place_voiture p WHERE p.id_voiture = d.id_voiture) AS places_total, '
            . '(SELECT COUNT(DISTINCT detail.id_place_voiture) '
            . 'FROM detail_reservation detail '
            . 'JOIN reservation r ON r.id_reservation = detail.id_reservation '
            . 'WHERE r.id_depart = d.id_depart AND r.deleted_at IS NULL '
            . "AND (r.statut_reservation = 'confirmée' "
            . "OR (r.statut_reservation = 'en attente' "
            . 'AND datetime(r.expires_at) > CURRENT_TIMESTAMP))) AS places_occupees '
            . 'FROM depart_trajet d '
            . 'JOIN trajet t ON t.id_trajet = d.id_trajet AND t.deleted_at IS NULL '
            . 'JOIN gare_routier gd ON gd.id_gare_routier = t.id_gare_routier_depart '
            . 'JOIN gare_routier ga ON ga.id_gare_routier = t.id_gare_routier_destinateur '
            . 'WHERE d.date_depart >= CURRENT_TIMESTAMP '
            . "AND lower(trim(d.statut_depart)) IN ('prevu', 'prévu', 'programme', 'programmé', 'scheduled')"
            . ') AS depart '
            . 'WHERE depart.places_total - depart.places_occupees <= ' . (int) self::LOW_STOCK_THRESHOLD
            . ' ORDER BY depart.date_depart';
    }


    /** @return array<int,array<string,mixed>> */
    public function statusHistory(int $id): array
    {
        $rows = $this->db->runQuery(
            'SELECT ancien_statut, nouveau_statut, change_at
             FROM historique_statut_reservation
             WHERE id_reservation = ? ORDER BY id DESC',
            [$id]
        )->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function cancel(int $id, ?int $userId = null): bool
    {
        $old = $this->currentStatus($id, $userId);
        $sql = "UPDATE reservation SET statut_reservation = 'annulée'
                WHERE id_reservation = ? AND deleted_at IS NULL
                  AND statut_reservation IN ('en attente', 'confirmée')";
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND id_utilisateur = ?';
            $params[] = $userId;
        }

        $changed = $this->db->runQuery($sql, $params)->rowCount() > 0;
        if ($changed) {
            $this->recordStatusChange($id, $old, 'annulée', $userId);
        }

        return $changed;
    }

    public function confirm(int $id, ?int $actorId = null): bool
    {
        $old = $this->currentStatus($id, null);
        $row = $this->db->runQuery(
            "UPDATE reservation SET statut_reservation = 'confirmée', expires_at = NULL
             WHERE id_reservation = ? AND deleted_at IS NULL
               AND statut_reservation = 'en attente'",
            [$id]
        );

        $changed = $row->rowCount() > 0;
        if ($changed) {
            $this->recordStatusChange($id, $old, 'confirmée', $actorId);
        }

        return $changed;
    }

    private function currentStatus(int $id, ?int $userId): ?string
    {
        $sql = 'SELECT statut_reservation FROM reservation WHERE id_reservation = ?';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND id_utilisateur = ?';
            $params[] = $userId;
        }

        $row = $this->db->runQuery($sql, $params)->fetch();

        return is_array($row) && is_string($row['statut_reservation']) ? $row['statut_reservation'] : null;
    }

    private function recordStatusChange(int $id, ?string $old, string $new, ?int $actor): void
    {
        $this->db->runQuery(
            'INSERT INTO historique_statut_reservation
                (id_reservation, ancien_statut, nouveau_statut, change_at, id_acteur)
             VALUES (?, ?, ?, ?, ?)',
            [$id, $old, $new, date('Y-m-d H:i:s'), $actor]
        );
    }

    public function softDelete(int $id, ?int $userId = null): bool
    {
        $sql = 'UPDATE reservation SET deleted_at = CURRENT_TIMESTAMP
                WHERE id_reservation = ? AND deleted_at IS NULL';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND id_utilisateur = ?';
            $params[] = $userId;
        }

        return $this->db->runQuery($sql, $params)->rowCount() > 0;
    }

<<<<<<< Updated upstream
    public function restore(int $id): bool
    {
        $row = $this->db->runQuery(
            'UPDATE reservation SET deleted_at=NULL WHERE id_reservation=? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $row->rowCount() > 0;
    }


    /** Suppression définitive (admin) : cascade sur les lignes et les paiements. */
=======
    /** Suppression définitive (admin) : cascade sur les lignes, paiements et historique. */
>>>>>>> Stashed changes
    public function hardDelete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('DELETE FROM historique_statut_reservation WHERE id_reservation = ?', [$id]);
            $this->db->runQuery('DELETE FROM detail_reservation WHERE id_reservation = ?', [$id]);
            $this->db->runQuery('DELETE FROM paiement WHERE id_reservation = ?', [$id]);
            $deleted = $this->db->runQuery('DELETE FROM reservation WHERE id_reservation = ? AND deleted_at IS NOT NULL', [$id]);
            $this->db->commit();
            return $deleted->rowCount() > 0;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** Recalcule montant et nombre de places depuis les lignes (chaque modification). */
    public function syncTotals(int $id): void
    {
        $row = $this->queryOne(
            'SELECT COUNT(*) AS places, COALESCE(SUM(prix), 0) AS total
             FROM detail_reservation WHERE id_reservation = :id',
            ['id' => $id]
        );
        if ($row === null || (int) $row['places'] < 1) {
            throw new RuntimeException('Une réservation doit contenir au moins une place.');
        }

        $this->db->runQuery(
            'UPDATE reservation SET nombre_place_reservation = ?, montant_reservation = ?
             WHERE id_reservation = ?',
            [(int) $row['places'], (float) $row['total'], $id]
        );
    }

    /** @return array<int,array{id:int,number:int,available:bool}> */
    private function getSeatsForDeparture(int $departureId): array
    {
        $rows = $this->queryRows(
            "SELECT seat.id_place_voiture, seat.numero_place,
                    CASE WHEN EXISTS (
                        SELECT 1
                        FROM detail_reservation detail
                        JOIN reservation booking
                          ON booking.id_reservation = detail.id_reservation
                        WHERE detail.id_place_voiture = seat.id_place_voiture
                          AND booking.id_depart = departure.id_depart
                          AND booking.deleted_at IS NULL
                          AND (
                              booking.statut_reservation = 'confirmée'
                              OR (
                                  booking.statut_reservation = 'en attente'
                                  AND datetime(booking.expires_at) > CURRENT_TIMESTAMP
                              )
                          )
                    ) THEN 0 ELSE 1 END AS is_available
             FROM depart_trajet departure
             JOIN place_voiture seat ON seat.id_voiture = departure.id_voiture
             WHERE departure.id_depart = :departure_id
             ORDER BY seat.numero_place",
            ['departure_id' => $departureId]
        );

        $seats = [];
        foreach ($rows as $row) {
            $seats[] = [
                'id' => (int) $row['id_place_voiture'],
                'number' => (int) $row['numero_place'],
                'available' => (int) $row['is_available'] === 1,
            ];
        }

        return $seats;
    }

    /** @return array<string,mixed>|null */
    private function getEligibleDeparture(int $routeId, int $departureId, string $date): ?array
    {
        return $this->queryOne(
            "SELECT departure.id_depart, departure.id_trajet, departure.id_voiture,
                    date(departure.date_depart) AS departure_date,
                    strftime('%H:%M', departure.date_depart) AS departure_time,
                    vehicle.num_voiture, vehicle_type.libele AS vehicle_type
             FROM depart_trajet departure
             JOIN trajet route ON route.id_trajet = departure.id_trajet
             JOIN voiture vehicle ON vehicle.id_voiture = departure.id_voiture
             JOIN type_voiture vehicle_type
               ON vehicle_type.id_type_voiture = vehicle.id_type_voiture
             WHERE route.deleted_at IS NULL
               AND departure.id_depart = :departure_id
               AND departure.id_trajet = :route_id
               AND date(departure.date_depart) = :departure_date
               AND departure.date_depart >= CURRENT_TIMESTAMP
               AND lower(trim(departure.statut_depart)) IN (
                   'prevu', 'prévu', 'programme', 'programmé', 'scheduled'
               )",
            [
                'departure_id' => $departureId,
                'route_id' => $routeId,
                'departure_date' => $date,
            ]
        );
    }

    private function isActiveUser(int $userId): bool
    {
        return $this->queryOne(
            'SELECT id_utilisateur FROM utilisateur
             WHERE id_utilisateur = :user_id AND status_utilisateur = 1',
            ['user_id' => $userId]
        ) !== null;
    }

    private function getFareForDeparture(int $routeId, string $date): ?float
    {
        $row = $this->queryOne(
            'SELECT frais_trajet
             FROM frais_trajet
             WHERE id_trajet = :route_id
               AND date(date_frais) <= date(:departure_date)
             ORDER BY date(date_frais) DESC, id_frais_trajet DESC
             LIMIT 1',
            [
                'route_id' => $routeId,
                'departure_date' => $date,
            ]
        );

        return $row === null ? null : (float) $row['frais_trajet'];
    }

    private function listSelect(): string
    {
        return 'SELECT r.id_reservation, r.date_reservation, r.nombre_place_reservation,
                       r.montant_reservation, r.statut_reservation, r.expires_at, r.deleted_at,
                       u.nom_utilisateur, u.email_utilisateur,
                       gd.libele AS gare_depart, ga.libele AS gare_arrivee,
                       d.date_depart, v.num_voiture
                FROM reservation r
                JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                JOIN depart_trajet d ON d.id_depart = r.id_depart
                JOIN trajet t ON t.id_trajet = d.id_trajet
                JOIN gare_routier gd ON gd.id_gare_routier = t.id_gare_routier_depart
                JOIN gare_routier ga ON ga.id_gare_routier = t.id_gare_routier_destinateur
                JOIN voiture v ON v.id_voiture = d.id_voiture';
    }

    private function listOrder(string $sort): string
    {
        $orders = [
            'recent' => 'date(r.date_reservation) DESC',
            'ancien' => 'date(r.date_reservation) ASC',
            'montant' => 'r.montant_reservation DESC',
            'statut' => 'r.statut_reservation ASC',
        ];

        return $orders[$sort] ?? $orders['recent'];
    }

    /** @return array{condition:string,params:array<string,string>} */
    private function periodWindow(string $period): array
    {
        $windows = [
            'jour' => ["date(date_reservation) = date('now')", []],
            '7j' => ["date(date_reservation) >= date('now', '-6 days')", []],
            '30j' => ["date(date_reservation) >= date('now', '-29 days')", []],
        ];

        $window = $windows[$period] ?? $windows['7j'];
        return ['condition' => $window[0], 'params' => $window[1]];
    }

    /** @param array<string,mixed> $params */
    private function scalar(string $sql, array $params = []): float
    {
        $row = $this->queryOne($sql, $params);
        if ($row === null) {
            return 0.0;
        }

        return (float) array_values($row)[0];
    }

    /**
     * @param array<string,mixed> $row
     * @return array{id:int,expires_at:string,seat_count:int,total:float,seats:array<int,int>,statut:string}
     */
    private function formatDetail(array $row): array
    {
        $seatRows = $this->queryRows(
            'SELECT seat.numero_place
             FROM detail_reservation detail
             JOIN place_voiture seat ON seat.id_place_voiture = detail.id_place_voiture
             WHERE detail.id_reservation = :reservation_id
             ORDER BY seat.numero_place',
            ['reservation_id' => (int) $row['id_reservation']]
        );

        return [
            'id' => (int) $row['id_reservation'],
            'expires_at' => (string) $row['expires_at'],
            'seat_count' => (int) $row['nombre_place_reservation'],
            'total' => (float) $row['montant_reservation'],
            'statut' => (string) $row['statut_reservation'],
            'seats' => array_map(
                static function (array $seat): int {
                    return (int) $seat['numero_place'];
                },
                $seatRows
            ),
        ];
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function queryRows(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    private function queryOne(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }
}
