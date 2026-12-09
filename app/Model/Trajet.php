<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use LogicException;
use PDOException;

/**
 * @property int $id_trajet
 */
class Trajet extends ActiveRecord
{
    protected string $primaryKey = 'id_trajet';
    private SimplePdo $db;

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'trajet');
        if ($databaseConnection instanceof SimplePdo) {
            $this->db = $databaseConnection;
        }
    }

    /**
<<<<<<< Updated upstream
     * Cities available as a departure, ordered by the number of routes they offer.
     *
     * @return array<int,string>
     */
    public function departureCities(): array
    {
        $rows = $this->db->runQuery(
            'SELECT gd.libele AS label
             FROM trajet t
             JOIN gare_routier gd ON gd.id_gare_routier = t.id_gare_routier_depart
             GROUP BY gd.id_gare_routier, gd.libele
             ORDER BY COUNT(*) DESC, gd.libele COLLATE NOCASE'
        )->fetchAll();

        $cities = [];
        foreach ($rows as $row) {
            $city = self::cityName((string) $row['label']);
            if ($city !== '' && !in_array($city, $cities, true)) {
                $cities[] = $city;
            }
        }

        return $cities;
    }

    /** City part of a station label, e.g. "Gare routière Antananarivo - Analamanga" → "Antananarivo". */
    public static function cityName(string $label): string
    {
        $prefix = 'Gare routière ';
        if (strpos($label, $prefix) === 0) {
            $label = substr($label, strlen($prefix));
        }

        $separator = strpos($label, ' - ');
        return trim($separator === false ? $label : substr($label, 0, $separator));
    }

    /** Region part of a station label, e.g. "Gare routière Antananarivo - Analamanga" → "Analamanga". */
    public static function regionName(string $label): string
    {
        $separator = strpos($label, ' - ');
        return $separator === false ? '' : trim(substr($label, $separator + 3));
    }

    /**
     * @return array<int,array{id:int,name:string}>
     */
    public function getStations(): array
    {
        $rows = $this->queryRows(
            'SELECT id_gare_routier, libele
             FROM gare_routier
             ORDER BY libele COLLATE NOCASE, id_gare_routier'
        );

        $stations = [];
        foreach ($rows as $row) {
=======
     * @return array<int,array{id:int,name:string}>
     */
    public function getStations(): array
    {
        $rows = $this->queryRows(
            'SELECT id_gare_routier, libele
             FROM gare_routier
             ORDER BY libele COLLATE NOCASE, id_gare_routier'
        );

        $stations = [];
        foreach ($rows as $row) {
>>>>>>> Stashed changes
            $stations[] = [
                'id' => (int) $row['id_gare_routier'],
                'name' => (string) $row['libele'],
            ];
        }

        return $stations;
    }

    /**
     * @return array<int,array{id:int,name:string}>
     */
    public function getDestinationStations(int $departureStationId): array
    {
        $rows = $this->queryRows(
            'SELECT connected.id_gare_routier, connected.libele
             FROM (
                 SELECT destination.id_gare_routier, destination.libele
                 FROM trajet route
                 JOIN gare_routier destination
                   ON destination.id_gare_routier = route.id_gare_routier_destinateur
                 WHERE route.id_gare_routier_depart = :departure_forward
                 UNION
                 SELECT origin.id_gare_routier, origin.libele
                 FROM trajet route
                 JOIN gare_routier origin
                   ON origin.id_gare_routier = route.id_gare_routier_depart
                 WHERE route.id_gare_routier_destinateur = :departure_reverse
             ) connected
             WHERE connected.id_gare_routier <> :departure_exclude
             ORDER BY connected.libele COLLATE NOCASE, connected.id_gare_routier',
            [
                'departure_forward' => $departureStationId,
                'departure_reverse' => $departureStationId,
                'departure_exclude' => $departureStationId,
            ]
        );

        $stations = [];
        foreach ($rows as $row) {
            $stations[] = [
                'id' => (int) $row['id_gare_routier'],
                'name' => (string) $row['libele'],
            ];
        }

        return $stations;
    }

    /**
     * @return array{id:int,departure_station:string,destination_station:string}|null
     */
    public function getRouteBetweenStations(int $departureStationId, int $destinationStationId): ?array
    {
        $rows = $this->queryRows(
            'SELECT route.id_trajet, departure_station.libele AS departure_label,
                    destination_station.libele AS destination_label
             FROM trajet route
             JOIN gare_routier departure_station
               ON departure_station.id_gare_routier = :departure_station
             JOIN gare_routier destination_station
               ON destination_station.id_gare_routier = :destination_station
             WHERE (
                   route.id_gare_routier_depart = departure_station.id_gare_routier
                   AND route.id_gare_routier_destinateur = destination_station.id_gare_routier
               )
                OR (
                   route.id_gare_routier_depart = destination_station.id_gare_routier
                   AND route.id_gare_routier_destinateur = departure_station.id_gare_routier
               )
             ORDER BY route.id_trajet
             LIMIT 1',
            [
                'departure_station' => $departureStationId,
                'destination_station' => $destinationStationId,
            ]
        );

        if ($rows === []) {
            return null;
        }

        return [
            'id' => (int) $rows[0]['id_trajet'],
            'departure_station' => (string) $rows[0]['departure_label'],
            'destination_station' => (string) $rows[0]['destination_label'],
        ];
    }

    /**
     * @return array<int,string>
     */
    public function getAvailableDepartureDates(int $routeId): array
    {
        $rows = $this->queryRows(
            "SELECT DISTINCT date(date_depart) AS departure_date
             FROM depart_trajet
             WHERE id_trajet = :route_id
               AND date_depart >= CURRENT_TIMESTAMP
               AND lower(trim(statut_depart)) IN (
                   'prevu', 'prévu', 'programme', 'programmé', 'scheduled'
               )
             ORDER BY departure_date",
            ['route_id' => $routeId]
        );

        return array_values(array_map(
            static function (array $row): string {
                return (string) $row['departure_date'];
            },
            $rows
        ));
    }

    /**
     * @return array<int,array{
     *     id:int,
     *     time:string,
     *     status:string,
     *     vehicle_number:string,
     *     vehicle_type:string
     * }>
     */
    public function getAvailableDepartures(int $routeId, string $date): array
    {
        $rows = $this->queryRows(
            "SELECT departure.id_depart, strftime('%H:%M', departure.date_depart) AS departure_time,
                    departure.statut_depart,
                    vehicle.num_voiture, vehicle_type.libele AS vehicle_type
             FROM depart_trajet departure
             JOIN voiture vehicle ON vehicle.id_voiture = departure.id_voiture
             JOIN type_voiture vehicle_type
               ON vehicle_type.id_type_voiture = vehicle.id_type_voiture
             WHERE departure.id_trajet = :route_id
               AND date(departure.date_depart) = :departure_date
               AND departure.date_depart >= CURRENT_TIMESTAMP
               AND lower(trim(departure.statut_depart)) IN (
                   'prevu', 'prévu', 'programme', 'programmé', 'scheduled'
               )
             ORDER BY departure.date_depart, departure.id_depart",
            [
                'route_id' => $routeId,
                'departure_date' => $date,
            ]
        );

        $departures = [];
        foreach ($rows as $row) {
            $departures[] = [
                'id' => (int) $row['id_depart'],
                'time' => (string) $row['departure_time'],
                'status' => (string) $row['statut_depart'],
                'vehicle_number' => (string) ($row['num_voiture'] ?? ''),
                'vehicle_type' => (string) ($row['vehicle_type'] ?? ''),
            ];
        }

        return $departures;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function queryRows(string $sql, array $params = []): array
    {
        $records = $this->query($sql, $params);
        if (!is_array($records)) {
            throw new LogicException('Expected a collection of route records.');
        }

        $rows = [];
        foreach ($records as $record) {
            if (!$record instanceof ActiveRecord) {
                throw new LogicException('Unexpected route query result.');
            }
            $rows[] = $record->toArray();
        }

        return $rows;
    }

<<<<<<< Updated upstream
<<<<<<< Updated upstream
    private function stationName(string $label): string
    {
        return self::cityName($label);
    }

    /** @return array<int,array<string,mixed>> */
    public function listWithDetails(): array
    {
        return $this->db->runQuery(
            'SELECT t.id_trajet, t.id_gare_routier_depart, t.id_gare_routier_destinateur,
                    t.distance, gd.libele AS gare_depart, ga.libele AS gare_arrivee,
                    (SELECT ft.frais_trajet FROM frais_trajet ft
                     WHERE ft.id_trajet = t.id_trajet
                     ORDER BY ft.date_frais DESC, ft.id_frais_trajet DESC LIMIT 1) AS tarif_actuel,
                    (SELECT COUNT(*) FROM depart_trajet d WHERE d.id_trajet = t.id_trajet) AS nombre_departs
             FROM trajet t
             JOIN gare_routier gd ON gd.id_gare_routier = t.id_gare_routier_depart
             JOIN gare_routier ga ON ga.id_gare_routier = t.id_gare_routier_destinateur
             ORDER BY t.id_trajet'
        )->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function stations(): array
    {
        return $this->db->runQuery('SELECT id_gare_routier, libele FROM gare_routier ORDER BY libele')->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function details(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT t.id_trajet, t.id_gare_routier_depart, t.id_gare_routier_destinateur,
                    t.distance, gd.libele AS gare_depart, ga.libele AS gare_arrivee,
                    (SELECT ft.frais_trajet FROM frais_trajet ft
                     WHERE ft.id_trajet = t.id_trajet
                     ORDER BY ft.date_frais DESC, ft.id_frais_trajet DESC LIMIT 1) AS tarif_actuel
             FROM trajet t
             JOIN gare_routier gd ON gd.id_gare_routier = t.id_gare_routier_depart
             JOIN gare_routier ga ON ga.id_gare_routier = t.id_gare_routier_destinateur
             WHERE t.id_trajet = ?', [$id]
        )->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return array<int,array<string,mixed>> */
    public function fareHistory(int $id): array
    {
        return $this->db->runQuery(
            'SELECT id_frais_trajet, frais_trajet, date_frais
             FROM frais_trajet WHERE id_trajet = ?
             ORDER BY date_frais DESC, id_frais_trajet DESC', [$id]
        )->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function departures(int $id): array
    {
        return $this->db->runQuery(
            'SELECT d.id_depart, d.date_depart, d.statut_depart,
                    v.num_voiture, tv.libele AS type_voiture, tv.nombre_place_voiture
             FROM depart_trajet d
             JOIN voiture v ON v.id_voiture = d.id_voiture
             JOIN type_voiture tv ON tv.id_type_voiture = v.id_type_voiture
             WHERE d.id_trajet = ? ORDER BY d.date_depart DESC', [$id]
        )->fetchAll();
    }

    public function routeExists(int $departureId, int $arrivalId, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM trajet
                WHERE (id_gare_routier_depart = ? AND id_gare_routier_destinateur = ?)
                   OR (id_gare_routier_depart = ? AND id_gare_routier_destinateur = ?)';
        $params = [$departureId, $arrivalId, $arrivalId, $departureId];
        if ($excludeId !== null) {
            $sql .= ' AND id_trajet <> ?';
            $params[] = $excludeId;
        }
        $row = $this->db->runQuery($sql, $params)->fetch();
        return is_array($row) && (int) $row['total'] > 0;
    }

    public function createRoute(int $departureId, int $arrivalId, int $distance, float $fare): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('INSERT INTO trajet (id_gare_routier_depart, id_gare_routier_destinateur, distance) VALUES (?, ?, ?)', [$departureId, $arrivalId, $distance]);
            $id = (int) $this->db->lastInsertId();
            $this->db->runQuery('INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais) VALUES (?, ?, CURRENT_DATE)', [$id, $fare]);
            $this->db->commit();
            return $id;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function updateRoute(int $id, int $departureId, int $arrivalId, int $distance, ?float $fare): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('UPDATE trajet SET id_gare_routier_depart = ?, id_gare_routier_destinateur = ?, distance = ? WHERE id_trajet = ?', [$departureId, $arrivalId, $distance, $id]);
            if ($fare !== null) {
                $this->db->runQuery('INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais) VALUES (?, ?, CURRENT_DATE)', [$id, $fare]);
            }
            $this->db->commit();
            return true;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** @return array<string,int> */
    public function deletionDependencies(int $id): array
    {
        $departures = $this->db->runQuery('SELECT COUNT(*) AS total FROM depart_trajet WHERE id_trajet = ?', [$id])->fetch();
        $reservations = $this->db->runQuery('SELECT COUNT(*) AS total FROM reservation r JOIN depart_trajet d ON d.id_depart = r.id_depart WHERE d.id_trajet = ?', [$id])->fetch();
        $payments = $this->db->runQuery('SELECT COUNT(*) AS total FROM paiement p JOIN reservation r ON r.id_reservation = p.id_reservation JOIN depart_trajet d ON d.id_depart = r.id_depart WHERE d.id_trajet = ?', [$id])->fetch();
        return [
            'departures' => is_array($departures) ? (int) $departures['total'] : 0,
            'reservations' => is_array($reservations) ? (int) $reservations['total'] : 0,
            'payments' => is_array($payments) ? (int) $payments['total'] : 0,
        ];
    }

    public function deleteRoute(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('DELETE FROM frais_trajet WHERE id_trajet = ?', [$id]);
            $this->db->runQuery('DELETE FROM trajet WHERE id_trajet = ?', [$id]);
            $this->db->commit();
            return true;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
=======
>>>>>>> Stashed changes
=======
>>>>>>> Stashed changes
}
