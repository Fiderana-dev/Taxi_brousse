<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ReservationController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReservationControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id_utilisateur INTEGER PRIMARY KEY,
                status_utilisateur INTEGER NOT NULL
            )'
        );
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
            "INSERT INTO utilisateur (id_utilisateur, status_utilisateur) VALUES (1, 1)"
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES
                (1, 'Gare routière Antananarivo - Analamanga'),
                (2, 'Gare routière Toamasina - Atsinanana')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur)
             VALUES (1, 1, 2)'
        );
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'reservation-controller',
        ]);
    }

    public function testUnauthenticatedVisitorIsRedirected(): void
    {
        $app = $this->createAppMock([]);
        $app->expects($this->once())->method('redirect')->with('/connexion');
        $app->expects($this->never())->method('render');

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testAuthenticatedUserSeesOnlyTheSelectedAvailableRoute(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock([
            'region' => 'Analamanga',
            'destination_region' => 'Atsinanana',
        ]);
        $app->expects($this->once())->method('render')->with(
            'reservation',
            $this->callback(static function (array $data): bool {
                return $data['is_authenticated'] === true
                    && $data['regions'] === ['Analamanga']
                    && $data['destination_regions'] === ['Atsinanana']
                    && $data['station_pairs'] === [[
                        'departure_station' => 'Antananarivo',
                        'destination_station' => 'Toamasina',
                    ]]
                    && $data['error'] === null;
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testUnavailableDestinationIsRejected(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock([
            'region' => 'Analamanga',
            'destination_region' => 'Diana',
        ]);
        $app->expects($this->once())->method('render')->with(
            'reservation',
            $this->callback(static function (array $data): bool {
                return $data['destination_region'] === ''
                    && $data['station_pairs'] === []
                    && is_string($data['error'])
                    && $data['error'] !== '';
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    /**
     * @param array<string,string> $query
     * @return Engine&MockObject
     */
    private function createAppMock(array $query): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn((object) ['query' => new Collection($query)]);

        return $app;
    }
}
