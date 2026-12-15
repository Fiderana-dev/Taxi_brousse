<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Reservation\Controller\ReservationController;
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
            'CREATE TABLE frais_trajet (
                id_frais_trajet INTEGER PRIMARY KEY,
                id_trajet INTEGER NOT NULL,
                frais_trajet NUMERIC NOT NULL,
                date_frais DATE
            )'
        );
        $this->db->exec(
            'CREATE TABLE place_voiture (
                id_place_voiture INTEGER PRIMARY KEY,
                id_voiture INTEGER NOT NULL,
                numero_place INTEGER NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE reservation (
                id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER NOT NULL,
                id_depart INTEGER NOT NULL,
                nombre_place_reservation INTEGER NOT NULL,
                montant_reservation NUMERIC NOT NULL,
                statut_reservation TEXT NOT NULL,
                expires_at TEXT,
                deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE historique_statut_reservation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation INTEGER NOT NULL,
                ancien_statut TEXT NULL,
                nouveau_statut TEXT NOT NULL,
                change_at TEXT NOT NULL,
                id_acteur INTEGER NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE detail_reservation (
                id_detail_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation INTEGER NOT NULL,
                id_place_voiture INTEGER NOT NULL,
                prix NUMERIC NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE paiement (
                id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation INTEGER NOT NULL
            )'
        );
        $this->db->exec(
            "INSERT INTO utilisateur (id_utilisateur, status_utilisateur) VALUES (1, 1)"
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES
                (1, 'Gare routière Antananarivo - Analamanga'),
                (2, 'Gare routière Toamasina - Atsinanana'),
                (3, 'Gare routière Ambanja - Diana')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur)
             VALUES (1, 1, 2)'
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
                (2, 1, 1, datetime('now', '+1 day', '+1 hour'), 'annulé')"
        );
        $this->db->exec(
            "INSERT INTO frais_trajet (id_frais_trajet, id_trajet, frais_trajet, date_frais)
             VALUES (1, 1, 2500, date('now'))"
        );
        $this->db->exec(
            'INSERT INTO place_voiture (id_place_voiture, id_voiture, numero_place)
             VALUES (1, 1, 1), (2, 1, 2)'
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

    public function testUnauthenticatedSeatSubmissionDoesNotCreateReservation(): void
    {
        $app = $this->createAppMock([], [
            'csrf_token' => 'valid-token',
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
            'trajet_id' => '1',
            'date_depart' => '2026-12-10',
            'depart_id' => '1',
            'places' => ['1'],
        ]);
        $app->expects($this->once())->method('redirect')->with('/connexion');

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->selectSeats();

        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM reservation')->fetchColumn());
        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM detail_reservation')->fetchColumn());
    }

    public function testAuthenticatedUserSeesDestinationsConnectedToTheSelectedStation(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock([
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Reservation/Views/reservation',
            $this->callback(static function (array $data): bool {
                return $data['is_authenticated'] === true
                    && $data['departure_station_id'] === 1
                    && $data['destination_station_id'] === 2
                    && $data['destination_stations'] === [[
                        'id' => 2,
                        'name' => 'Gare routière Toamasina - Atsinanana',
                    ]]
                    && $data['selected_route'] === [
                        'id' => 1,
                        'departure_station' => 'Gare routière Antananarivo - Analamanga',
                        'destination_station' => 'Gare routière Toamasina - Atsinanana',
                    ]
                    && $data['error'] === null;
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testReverseStationSelectionUsesTheSameBidirectionalRoute(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock([
            'gare_depart_id' => '2',
            'gare_destination_id' => '1',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Reservation/Views/reservation',
            $this->callback(static function (array $data): bool {
                return $data['route_id'] === 1
                    && $data['selected_route'] === [
                        'id' => 1,
                        'departure_station' => 'Gare routière Toamasina - Atsinanana',
                        'destination_station' => 'Gare routière Antananarivo - Analamanga',
                    ]
                    && $data['error'] === null;
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testAuthenticatedUserCanSelectOnlyAnAvailableDeparture(): void
    {
        $this->session->set('user_id', 1);
        $date = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $app = $this->createAppMock([
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
            'date_depart' => $date,
            'depart_id' => '1',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Reservation/Views/reservation',
            $this->callback(static function (array $data): bool {
                return $data['route_id'] === 1
                    && $data['departure_date'] !== ''
                    && $data['selected_departure']['id'] === 1
                    && $data['selected_departure']['vehicle_number'] === 'TEST-001'
                    && $data['error'] === null;
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testUnavailableDepartureIdIsRejected(): void
    {
        $this->session->set('user_id', 1);
        $date = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $app = $this->createAppMock([
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
            'trajet_id' => '1',
            'date_depart' => $date,
            'depart_id' => '2',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Reservation/Views/reservation',
            $this->callback(static function (array $data): bool {
                return $data['selected_departure'] === null
                    && $data['departures'][0]['id'] === 1
                    && is_string($data['error'])
                    && $data['error'] !== '';
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    public function testSeatSubmissionCreatesReservationFromServerFareAndRedirects(): void
    {
        $this->session->set('user_id', 1);
        $this->session->set('seat_selection_csrf_token', 'valid-token');
        $date = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $app = $this->createAppMock([], [
            'csrf_token' => 'valid-token',
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
            'trajet_id' => '1',
            'date_depart' => $date,
            'depart_id' => '1',
            'places' => ['1', '2'],
        ]);
        $app->expects($this->once())->method('redirect')
            ->with($this->stringContains('reservation_id='));

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->selectSeats();

        $this->assertSame(
            1,
            (int) $this->db->runQuery('SELECT COUNT(*) FROM reservation')->fetchColumn()
        );
        $this->assertSame(
            2,
            (int) $this->db->runQuery('SELECT COUNT(*) FROM detail_reservation')->fetchColumn()
        );
        $this->assertSame(
            5000.0,
            (float) $this->db->runQuery(
                'SELECT montant_reservation FROM reservation'
            )->fetchColumn()
        );
        $this->assertSame(
            1,
            (int) $this->db->runQuery('SELECT id_utilisateur FROM reservation')->fetchColumn()
        );
        $this->assertSame(
            'en attente',
            $this->db->runQuery('SELECT statut_reservation FROM reservation')->fetchColumn()
        );
        $this->assertSame(
            0,
            (int) $this->db->runQuery('SELECT COUNT(*) FROM paiement')->fetchColumn()
        );
        $history = $this->db->runQuery(
            'SELECT ancien_statut, nouveau_statut, id_acteur
             FROM historique_statut_reservation'
        )->fetch();
        $this->assertIsArray($history);
        $this->assertNull($history['ancien_statut']);
        $this->assertSame('en attente', $history['nouveau_statut']);
        $this->assertSame(1, (int) $history['id_acteur']);
    }

    public function testSeatSubmissionRejectsInvalidCsrfWithoutCreatingReservation(): void
    {
        $this->session->set('user_id', 1);
        $this->session->set('seat_selection_csrf_token', 'expected-token');
        $app = $this->createAppMock([], [
            'csrf_token' => 'wrong-token',
            'gare_depart_id' => '1',
            'gare_destination_id' => '2',
            'trajet_id' => '1',
            'date_depart' => '2026-12-10',
            'depart_id' => '1',
            'places' => ['1'],
        ]);
        $app->expects($this->once())->method('redirect')->with(
            $this->callback(static function (string $url): bool {
                return strpos($url, 'date_depart=2026-12-10') !== false
                    && strpos($url, 'gare_depart_id=1') !== false
                    && strpos($url, 'gare_destination_id=2') !== false
                    && strpos($url, 'trajet_id=1') !== false
                    && strpos($url, 'depart_id=1') !== false;
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->selectSeats();

        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM reservation')->fetchColumn());
        $this->assertSame(
            0,
            (int) $this->db->runQuery('SELECT COUNT(*) FROM historique_statut_reservation')->fetchColumn()
        );
    }

    public function testDestinationNotConnectedToDepartureStationIsRejected(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock([
            'gare_depart_id' => '1',
            'gare_destination_id' => '3',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Reservation/Views/reservation',
            $this->callback(static function (array $data): bool {
                return $data['destination_station_id'] === 0
                    && $data['destination_stations'] === [[
                        'id' => 2,
                        'name' => 'Gare routière Toamasina - Atsinanana',
                    ]]
                    && $data['selected_route'] === null
                    && is_string($data['error'])
                    && $data['error'] !== '';
            })
        );

        $controller = new ReservationController($app, $this->db, $this->session);
        $controller->index();
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed>|null $data
     * @return Engine&MockObject
     */
    private function createAppMock(array $query, ?array $data = null): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn((object) [
            'query' => new Collection($query),
            'data' => new Collection($data ?? []),
        ]);

        return $app;
    }

    private function queryString(string $sql): string
    {
        $statement = $this->db->query($sql);
        $this->assertNotFalse($statement);
        $value = $statement->fetchColumn();
        $this->assertIsString($value);

        return $value;
    }
}
