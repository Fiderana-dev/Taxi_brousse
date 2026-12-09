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
     * @return array<int,array{departure_station:string,destination_station:string}>
     */
    public function getStationPairs(string $departureRegion, string $destinationRegion): array
    {
        $rows = $this->queryRows(
            "SELECT DISTINCT origin.libele AS departure_label,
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
                'departure_station' => $this->stationName((string) $row['departure_label']),
                'destination_station' => $this->stationName((string) $row['destination_label']),
            ];
        }

        return $pairs;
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
