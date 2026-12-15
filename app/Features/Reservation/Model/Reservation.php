<?php

declare(strict_types=1);

namespace App\Features\Reservation\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use LogicException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * @property int $id_reservation
 */
class Reservation extends ActiveRecord
{
    protected string $primaryKey = 'id_reservation';

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'reservation');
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
    ): array
    {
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
            $this->db->runQuery(
                'INSERT INTO historique_statut_reservation
                    (id_reservation, ancien_statut, nouveau_statut, change_at, id_acteur)
                 VALUES (?, NULL, ?, ?, ?)',
                [$reservationId, 'en attente', date('Y-m-d H:i:s'), $userId]
            );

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
     * @return array{
     *     id:int,
     *     status:string,
     *     expires_at:string,
     *     seat_count:int,
     *     total:float,
     *     seats:array<int,int>
     * }|null
     */
    public function getOwnedReservation(int $reservationId, int $userId): ?array
    {
        $row = $this->queryOne(
            'SELECT id_reservation, statut_reservation, expires_at,
                    nombre_place_reservation, montant_reservation
             FROM reservation
             WHERE id_reservation = :reservation_id
               AND id_utilisateur = :user_id',
            [
                'reservation_id' => $reservationId,
                'user_id' => $userId,
            ]
        );
        if ($row === null) {
            return null;
        }

        $seatRows = $this->queryRows(
            'SELECT seat.numero_place
             FROM detail_reservation detail
             JOIN place_voiture seat ON seat.id_place_voiture = detail.id_place_voiture
             WHERE detail.id_reservation = :reservation_id
             ORDER BY seat.numero_place',
            ['reservation_id' => $reservationId]
        );

        return [
            'id' => (int) $row['id_reservation'],
            'status' => (string) $row['statut_reservation'],
            'expires_at' => (string) $row['expires_at'],
            'seat_count' => (int) $row['nombre_place_reservation'],
            'total' => (float) $row['montant_reservation'],
            'seats' => array_map(
                static function (array $seat): int {
                    return (int) $seat['numero_place'];
                },
                $seatRows
            ),
        ];
    }

    /**
     * @return array<int,array{id:int,number:int,available:bool}>
     */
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

    /**
     * @return array<string,mixed>|null
     */
    private function getEligibleDeparture(int $routeId, int $departureId, string $date): ?array
    {
        return $this->queryOne(
            "SELECT departure.id_depart, departure.id_trajet, departure.id_voiture,
                    date(departure.date_depart) AS departure_date,
                    strftime('%H:%M', departure.date_depart) AS departure_time,
                    vehicle.num_voiture, vehicle_type.libele AS vehicle_type
             FROM depart_trajet departure
             JOIN voiture vehicle ON vehicle.id_voiture = departure.id_voiture
             JOIN type_voiture vehicle_type
               ON vehicle_type.id_type_voiture = vehicle.id_type_voiture
             WHERE departure.id_depart = :departure_id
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
