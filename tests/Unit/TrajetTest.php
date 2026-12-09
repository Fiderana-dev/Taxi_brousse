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
                id_gare_routier_destinateur INTEGER NOT NULL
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
                'departure_station' => 'Antananarivo',
                'destination_station' => 'Fianarantsoa',
            ]],
            $this->model->getStationPairs('Analamanga', 'Haute Matsiatra')
        );
        $this->assertSame([], $this->model->getStationPairs('Analamanga', 'Diana'));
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
