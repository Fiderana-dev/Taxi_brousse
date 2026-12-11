<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Trajet;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class TrajetTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Trajet */
    private $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE gare_routier (
                id_gare_routier INTEGER PRIMARY KEY,
                libele TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE trajet (
                id_trajet INTEGER PRIMARY KEY,
                id_gare_routier_depart INTEGER NOT NULL,
                id_gare_routier_destinateur INTEGER NOT NULL,
                deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE type_voiture (
                id_type_voiture INTEGER PRIMARY KEY,
                libele TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE voiture (
                id_voiture INTEGER PRIMARY KEY,
                id_type_voiture INTEGER NOT NULL,
                num_voiture TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE depart_trajet (
                id_depart INTEGER PRIMARY KEY,
                id_trajet INTEGER NOT NULL,
                id_voiture INTEGER NOT NULL,
                date_depart TEXT NOT NULL,
                statut_depart TEXT
            )'
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES
                (1, 'Gare routière Antananarivo - Analamanga'),
                (2, 'Gare routière Toamasina - Atsinanana'),
                (3, 'Gare routière Fianarantsoa - Haute Matsiatra'),
                (4, 'Gare routière Ambanja - Diana')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur)
             VALUES (1, 1, 2), (2, 1, 3), (3, 2, 1)'
        );
        $this->db->exec(
            "INSERT INTO type_voiture (id_type_voiture, libele) VALUES (1, 'Minibus')"
        );
        $this->db->exec(
            "INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture)
             VALUES (1, 1, 'TEST-001')"
        );
        $this->db->exec(
            "INSERT INTO depart_trajet
                (id_depart, id_trajet, id_voiture, date_depart, statut_depart)
             VALUES
                (1, 1, 1, datetime('now', '+1 day'), 'prevu'),
                (2, 1, 1, datetime('now', '+1 day', '+1 hour'), 'annulé'),
                (3, 1, 1, datetime('now', '+1 day', '+2 hours'), 'effectué'),
                (4, 1, 1, datetime('now', '-1 day'), 'prevu'),
                (5, 2, 1, datetime('now', '+1 day'), 'prevu')"
        );

        $this->model = new Trajet($this->db);
    }

    public function testListsOnlyRegionsAndDestinationsWithMatchingRoutes(): void
    {
        $this->assertSame(
            ['Analamanga', 'Atsinanana'],
            $this->model->getDepartureRegions()
        );
        $this->assertSame(
            ['Atsinanana', 'Haute Matsiatra'],
            $this->model->getDestinationRegions('Analamanga')
        );
        $this->assertSame([], $this->model->getDestinationRegions('Diana'));
    }

    public function testReturnsOnlyStationPairsForSelectedRegions(): void
    {
        $this->assertSame(
            [[
                'id' => 2,
                'departure_station' => 'Antananarivo',
                'destination_station' => 'Fianarantsoa',
            ]],
            $this->model->getStationPairs('Analamanga', 'Haute Matsiatra')
        );
        $this->assertSame(
            [],
            $this->model->getStationPairs('Analamanga', 'Diana')
        );
    }

    public function testListsOnlyFutureScheduledDeparturesForSelectedRouteAndDate(): void
    {
        $availableDate = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $availableTime = $this->queryString(
            "SELECT strftime('%H:%M', datetime('now', '+1 day'))"
        );

        $this->assertSame(
            [$availableDate],
            $this->model->getAvailableDepartureDates(1)
        );
        $this->assertSame(
            [[
                'id' => 1,
                'time' => $availableTime,
                'status' => 'prevu',
                'vehicle_number' => 'TEST-001',
                'vehicle_type' => 'Minibus',
            ]],
            $this->model->getAvailableDepartures(1, $availableDate)
        );
        $this->assertSame([], $this->model->getAvailableDepartures(3, $availableDate));
        $this->assertSame([], $this->model->getAvailableDepartures(1, 'not-a-date'));
    }

    private function queryString(string $sql): string
    {
        $statement = $this->db->query($sql);
        $this->assertNotFalse($statement);
        $value = $statement->fetchColumn();
        $this->assertIsString($value);

        return $value;
    }

    public function testDepartureCitiesAreOrderedByNumberOfRoutes(): void
    {
        $this->assertSame(['Antananarivo', 'Toamasina'], $this->model->departureCities());
    }

    public function testStationLabelsAreSplitIntoCityAndRegion(): void
    {
        $label = 'Gare routière Antananarivo - Analamanga';

        $this->assertSame('Antananarivo', Trajet::cityName($label));
        $this->assertSame('Analamanga', Trajet::regionName($label));
        $this->assertSame('Antananarivo', Trajet::cityName('Antananarivo'));
        $this->assertSame('', Trajet::regionName('Antananarivo'));
    }
}
