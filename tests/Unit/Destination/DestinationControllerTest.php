<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Destination\Controller\DestinationController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DestinationControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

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
                distance INTEGER NOT NULL DEFAULT 0,
                deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE frais_trajet (
                id_frais_trajet INTEGER PRIMARY KEY,
                id_trajet INTEGER NOT NULL,
                frais_trajet REAL NOT NULL,
                date_frais TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE depart_trajet (
                id_depart INTEGER PRIMARY KEY,
                id_trajet INTEGER NOT NULL
            )'
        );

        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES
                (1, 'Gare routière Antananarivo - Analamanga'),
                (2, 'Gare routière Fianarantsoa - Haute Matsiatra'),
                (3, 'Gare routière Ambositra - Amoron''i Mania'),
                (4, 'Gare routière Toamasina - Atsinanana'),
                (5, 'Gare routière Antsirabe - Vakinankaratra')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance)
             VALUES
                (1, 1, 2, 360),
                (2, 1, 3, 370),
                (3, 1, 4, 700),
                (4, 2, 5, 242)'
        );
        $this->db->exec(
            "INSERT INTO frais_trajet (id_frais_trajet, id_trajet, frais_trajet, date_frais) VALUES
                (1, 1, 9000, '2026-01-01'),
                (2, 3, 12000, '2026-01-01')"
        );

        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'destination-controller',
        ]);
    }

    public function testDefaultDepartureIsTheBusiestCityAndCardsAreSortedByDistance(): void
    {
        $app = $this->createAppMock([]);
        $app->expects($this->once())->method('render')->with(
            'Destination/Views/destinations',
            $this->callback(static function (array $data): bool {
                return $data['departures'] === ['Antananarivo', 'Fianarantsoa']
                    && $data['departure'] === 'Antananarivo'
                    && $data['departure_region'] === 'Analamanga'
                    && $data['sort'] === 'proches'
                    && array_column($data['destinations'], 'city') === ['Fianarantsoa', 'Ambositra', 'Toamasina']
                    && $data['destinations'][0]['fare'] === 9000.0
                    && $data['destinations'][1]['fare'] === null
                    && $data['is_authenticated'] === false;
            })
        );

        (new DestinationController($app, $this->db, $this->session))->index();
    }

    public function testDepartureSearchAndSortQueryParametersAreApplied(): void
    {
        $app = $this->createAppMock([
            'depart' => 'Fianarantsoa',
            'q' => 'antsir',
            'tri' => 'az',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Destination/Views/destinations',
            $this->callback(static function (array $data): bool {
                return $data['departure'] === 'Fianarantsoa'
                    && $data['search'] === 'antsir'
                    && $data['sort'] === 'az'
                    && count($data['destinations']) === 1
                    && $data['destinations'][0]['city'] === 'Antsirabe'
                    && $data['destinations'][0]['region'] === 'Vakinankaratra';
            })
        );

        (new DestinationController($app, $this->db, $this->session))->index();
    }

    public function testInvalidQueryValuesFallBackToSafeDefaults(): void
    {
        $app = $this->createAppMock([
            'depart' => 'Ville inexistante',
            'tri' => 'invalide',
            'q' => '   ',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Destination/Views/destinations',
            $this->callback(static function (array $data): bool {
                return $data['departure'] === 'Antananarivo'
                    && $data['sort'] === 'proches'
                    && $data['search'] === ''
                    && count($data['destinations']) === 3;
            })
        );

        (new DestinationController($app, $this->db, $this->session))->index();
    }

    public function testCheapestSortKeepsUnpricedDestinationsLast(): void
    {
        $app = $this->createAppMock(['tri' => 'moins-cheres']);
        $app->expects($this->once())->method('render')->with(
            'Destination/Views/destinations',
            $this->callback(static function (array $data): bool {
                return array_column($data['destinations'], 'city')
                    === ['Fianarantsoa', 'Toamasina', 'Ambositra'];
            })
        );

        (new DestinationController($app, $this->db, $this->session))->index();
    }

    /**
     * @param array<string,string> $query
     * @return Engine&MockObject
     */
    private function createAppMock(array $query): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();

        $app->method('request')->willReturn((object) ['query' => new Collection($query)]);

        return $app;
    }
}
