<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Payment\Controller\PaiementController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PaiementControllerTest extends TestCase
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
                nom_utilisateur TEXT NOT NULL,
                email_utilisateur TEXT NOT NULL,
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
            'CREATE TABLE depart_trajet (
                id_depart INTEGER PRIMARY KEY,
                id_trajet INTEGER NOT NULL,
                date_depart TEXT NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE reservation (
                id_reservation INTEGER PRIMARY KEY,
                id_utilisateur INTEGER NOT NULL,
                id_depart INTEGER NOT NULL,
                nombre_place_reservation INTEGER NOT NULL,
                montant_reservation NUMERIC NOT NULL,
                statut_reservation TEXT NOT NULL,
                expires_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE detail_reservation (
                id_detail_reservation INTEGER PRIMARY KEY,
                id_reservation INTEGER NOT NULL,
                prix NUMERIC NOT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE paiement (
                id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation INTEGER NOT NULL,
                montant_paiement NUMERIC NOT NULL,
                date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
                mode_paiement TEXT,
                statut_paiement TEXT NOT NULL,
                reference_paiement TEXT
            )'
        );
        $this->db->exec(
            "INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, status_utilisateur)
             VALUES (1, 'Client', 'client@example.com', 1), (2, 'Autre', 'other@example.com', 1)"
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele)
             VALUES (1, 'Gare A'), (2, 'Gare B')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur)
             VALUES (1, 1, 2)'
        );
        $this->db->exec(
            "INSERT INTO depart_trajet (id_depart, id_trajet, date_depart)
             VALUES (1, 1, datetime('now', '+1 day'))"
        );
        $this->db->exec(
            "INSERT INTO reservation
                (id_reservation, id_utilisateur, id_depart, nombre_place_reservation,
                 montant_reservation, statut_reservation, expires_at)
             VALUES
                (1, 1, 1, 1, 3500, 'en attente', datetime('now', '+10 minutes')),
                (2, 2, 1, 1, 3500, 'en attente', datetime('now', '+10 minutes'))"
        );
        $this->db->exec(
            'INSERT INTO detail_reservation
                (id_detail_reservation, id_reservation, prix)
             VALUES (1, 1, 3500), (2, 2, 3500)'
        );
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'payment-controller',
        ]);
    }

    public function testAuthenticatedClientSubmitsReferenceWithoutAutoConfirmingReservation(): void
    {
        $this->session->set('user_id', 1);
        $this->session->set('payment_csrf_token', 'valid-token');
        $app = $this->createAppMock([], [
            'csrf_token' => 'valid-token',
            'reservation_id' => '1',
            'reference_paiement' => 'OM-REF-5001',
        ]);
        $app->expects($this->once())->method('redirect')->with(
            $this->callback(static function (string $url): bool {
                return strpos($url, '/paiement?') === 0
                    && strpos($url, 'reservation_id=1') !== false
                    && strpos($url, 'payment_id=1') !== false;
            })
        );

        $controller = new PaiementController($app, $this->db, $this->session);
        $controller->submit();

        $this->assertSame(
            'en attente',
            $this->db->runQuery('SELECT statut_paiement FROM paiement')->fetchColumn()
        );
        $this->assertSame(
            'en attente',
            $this->db->runQuery('SELECT statut_reservation FROM reservation WHERE id_reservation = 1')->fetchColumn()
        );
        $this->assertSame(
            3500.0,
            (float) $this->db->runQuery('SELECT montant_paiement FROM paiement')->fetchColumn()
        );
    }

    public function testUnauthenticatedClientCannotSubmitPayment(): void
    {
        $app = $this->createAppMock([], [
            'csrf_token' => 'valid-token',
            'reservation_id' => '1',
            'reference_paiement' => 'OM-REF-5002',
        ]);
        $app->expects($this->once())->method('redirect')->with('/connexion');

        $controller = new PaiementController($app, $this->db, $this->session);
        $controller->submit();

        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM paiement')->fetchColumn());
    }

    public function testClientCannotViewAnotherUsersReservationPaymentSummary(): void
    {
        $this->session->set('user_id', 1);
        $app = $this->createAppMock(['reservation_id' => '2']);
        $app->expects($this->once())->method('render')->with(
            'Payment/Views/paiement',
            $this->callback(static function (array $data): bool {
                return $data['checkout'] === null
                    && $data['error'] === 'Réservation introuvable pour ce compte.';
            })
        );

        $controller = new PaiementController($app, $this->db, $this->session);
        $controller->index();
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $data
     * @return Engine&MockObject
     */
    private function createAppMock(array $query, array $data = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'query' => new Collection($query),
            'data' => new Collection($data),
        ]);

        return $app;
    }
}
