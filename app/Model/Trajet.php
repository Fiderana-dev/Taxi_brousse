<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use LogicException;

/**
 * @property int $id_trajet
 */
class Trajet extends ActiveRecord
{
    protected string $primaryKey = 'id_trajet';

    /**
     * @param mixed $databaseConnection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'trajet');
    }

    /**
     * @return array<int,string>
     */
    public function getDepartureRegions(): array
    {
        $rows = $this->queryRows(
            "SELECT DISTINCT trim(substr(origin.libele, instr(origin.libele, ' - ') + 3)) AS region
             FROM trajet route
             JOIN gare_routier origin
               ON origin.id_gare_routier = route.id_gare_routier_depart
             WHERE instr(origin.libele, ' - ') > 0
             ORDER BY region COLLATE NOCASE"
        );

        return array_values(array_map(
            static function (array $row): string {
                return (string) $row['region'];
            },
            $rows
        ));
    }

    /**
     * @return array<int,string>
     */
    public function getDestinationRegions(string $departureRegion): array
    {
        $rows = $this->queryRows(
            "SELECT DISTINCT trim(substr(destination.libele, instr(destination.libele, ' - ') + 3))
                 AS region
             FROM trajet route
             JOIN gare_routier origin
               ON origin.id_gare_routier = route.id_gare_routier_depart
             JOIN gare_routier destination
               ON destination.id_gare_routier = route.id_gare_routier_destinateur
             WHERE instr(origin.libele, ' - ') > 0
               AND instr(destination.libele, ' - ') > 0
               AND trim(substr(origin.libele, instr(origin.libele, ' - ') + 3)) = :departure_region
             ORDER BY region COLLATE NOCASE",
            ['departure_region' => $departureRegion]
        );

        return array_values(array_map(
            static function (array $row): string {
                return (string) $row['region'];
            },
            $rows
        ));
    }

    /**
     * @return array<int,array{id:int,departure_station:string,destination_station:string}>
     */
    public function getStationPairs(string $departureRegion, string $destinationRegion): array
    {
        $rows = $this->queryRows(
            "SELECT route.id_trajet, origin.libele AS departure_label,
                    destination.libele AS destination_label
             FROM trajet route
             JOIN gare_routier origin
               ON origin.id_gare_routier = route.id_gare_routier_depart
             JOIN gare_routier destination
               ON destination.id_gare_routier = route.id_gare_routier_destinateur
             WHERE instr(origin.libele, ' - ') > 0
               AND instr(destination.libele, ' - ') > 0
               AND trim(substr(origin.libele, instr(origin.libele, ' - ') + 3)) = :departure_region
               AND trim(substr(destination.libele, instr(destination.libele, ' - ') + 3))
                   = :destination_region
             ORDER BY departure_label COLLATE NOCASE, destination_label COLLATE NOCASE",
            [
                'departure_region' => $departureRegion,
                'destination_region' => $destinationRegion,
            ]
        );

        $pairs = [];
        foreach ($rows as $row) {
            $pairs[] = [
                'id' => (int) $row['id_trajet'],
                'departure_station' => $this->stationName((string) $row['departure_label']),
                'destination_station' => $this->stationName((string) $row['destination_label']),
            ];
        }

        return $pairs;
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

    private function stationName(string $label): string
    {
        $prefix = 'Gare routière ';
        if (strpos($label, $prefix) === 0) {
            $label = substr($label, strlen($prefix));
        }

        $separator = strpos($label, ' - ');
        return trim($separator === false ? $label : substr($label, 0, $separator));
    }
}
