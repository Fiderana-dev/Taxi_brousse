<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Features\Reservation\Model\Reservation;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

class ReservationModelTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Reservation */
    private $model;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->applySqlFile(dirname(__DIR__, 3) . '/database/taxi_brousse.sql');

        $this->db->exec(
            "INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, telephone_utilisateur, mdp_utilisateur)
             VALUES
                (1, 'Client', 'client@example.com', '000', 'hash'),
                (2, 'Autre', 'autre@example.com', '111', 'hash')"
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele)
             VALUES (1, 'Gare A - Région A'), (2, 'Gare B - Région B')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur)
             VALUES (1, 1, 2)'
        );
        $this->db->exec(
            "INSERT INTO type_voiture
                (id_type_voiture, libele, nombre_place_voiture)
             VALUES (1, 'Minibus A', 2), (2, 'Minibus B', 2)"
        );
        $this->db->exec(
            "INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture)
             VALUES (1, 1, 'CAR-1'), (2, 2, 'CAR-2')"
        );
        $this->db->exec(
            "INSERT INTO depart_trajet
                (id_depart, id_trajet, id_voiture, date_depart, statut_depart)
             VALUES
                (1, 1, 1, datetime('now', '+1 day'), 'prevu'),
                (2, 1, 2, datetime('now', '+2 days'), 'prevu'),
                (3, 1, 1, datetime('now', '+3 days'), 'annulé')"
        );
        $this->applySqlFile(
            dirname(__DIR__, 3) . '/migrations/20261209130000_reservation_integrity_fixes.sql'
        );
        $this->db->exec(
            "INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais)
             VALUES (1, 2500, date('now'))"
        );

        $this->model = new Reservation($this->db);
    }

    public function testSeatMapUsesVehicleAndShowsActiveReservationsUnavailable(): void
    {
        $this->insertReservationWithSeat(1, 1, 1, 'en attente', "datetime('now', '+5 minutes')");

        $date = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $selection = $this->model->getSeatSelection(1, 1, $date);

        $this->assertIsArray($selection);
        $this->assertSame('CAR-1', $selection['vehicle_number']);
        $this->assertSame('Minibus A', $selection['vehicle_type']);
        $this->assertSame(2500.0, $selection['unit_price']);
        $this->assertSame([
            ['id' => 1, 'number' => 1, 'available' => false],
            ['id' => 2, 'number' => 2, 'available' => true],
        ], $selection['seats']);
        $this->assertNull($this->model->getSeatSelection(1, 3, $date));
        $this->assertNull($this->model->getSeatSelection(2, 1, $date));
    }

    public function testCreatesPendingReservationAndDetailsUsingDatabaseFare(): void
    {
        $result = $this->model->createPendingReservation(1, 1, 1, $this->queryString(
            "SELECT date(datetime('now', '+1 day'))"
        ), [1, 2]);

        $this->assertSame(2, $result['seat_count']);
        $this->assertSame(5000.0, $result['total']);
        $this->assertSame('en attente', $this->queryString(
            'SELECT statut_reservation FROM reservation WHERE id_reservation = ' . $result['id']
        ));
        $this->assertSame(
            2,
            (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM detail_reservation WHERE id_reservation = ?',
                [$result['id']]
            )
        );
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM paiement'));

        $secondsUntilExpiry = (float) $this->db->fetchField(
            'SELECT (julianday(expires_at) - julianday(CURRENT_TIMESTAMP)) * 86400
             FROM reservation WHERE id_reservation = ?',
            [$result['id']]
        );
        $this->assertGreaterThan(590, $secondsUntilExpiry);
        $this->assertLessThan(610, $secondsUntilExpiry);

        $owned = $this->model->getOwnedReservation($result['id'], 1);
        $this->assertIsArray($owned);
        $this->assertSame([1, 2], $owned['seats']);
        $this->assertNull($this->model->getOwnedReservation($result['id'], 2));
    }

    public function testRejectsForeignVehicleUnavailableDuplicateAndUnpricedSeats(): void
    {
        $date = $this->queryString("SELECT date(datetime('now', '+1 day'))");
        $otherVehicleSeatId = (int) $this->db->fetchField(
            'SELECT id_place_voiture FROM place_voiture WHERE id_voiture = 2 AND numero_place = 1'
        );

        try {
            $this->model->createPendingReservation(1, 1, 1, $date, [1, 1]);
            $this->fail('A duplicate seat in the same submission must be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('sélection des places', $exception->getMessage());
        }

        try {
            $this->model->createPendingReservation(1, 1, 1, $date, [$otherVehicleSeatId]);
            $this->fail('A seat from a different vehicle must not be accepted.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('véhicule du départ', $exception->getMessage());
        }

        $this->insertReservationWithSeat(1, 1, 1, 'en attente', "datetime('now', '+5 minutes')");
        try {
            $this->model->createPendingReservation(1, 1, 1, $date, [1]);
            $this->fail('An already held seat must not be accepted.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('vient d’être réservée', $exception->getMessage());
        }

        $this->db->exec('DELETE FROM frais_trajet');
        try {
            $this->model->createPendingReservation(1, 1, 1, $date, [2]);
            $this->fail('A reservation must not be created without a fare.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tarif', $exception->getMessage());
        }

        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservation'));
    }

    public function testRollsBackReservationAndDetailsWhenASeatInsertFails(): void
    {
        $this->db->exec(
            "CREATE TRIGGER reject_second_selected_seat
             BEFORE INSERT ON detail_reservation
             WHEN NEW.id_place_voiture = 2
             BEGIN SELECT RAISE(ABORT, 'forced_detail_insert_failure'); END"
        );

        try {
            $this->model->createPendingReservation(
                1,
                1,
                1,
                $this->queryString("SELECT date(datetime('now', '+1 day'))"),
                [1, 2]
            );
            $this->fail('The detail insert error must abort the complete operation.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('forced_detail_insert_failure', $exception->getMessage());
        }

        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservation'));
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM detail_reservation'));
    }

    private function insertReservationWithSeat(
        int $userId,
        int $departureId,
        int $seatId,
        string $status,
        string $expiresAtExpression
    ): void {
        $this->db->exec(
            "INSERT INTO reservation
                (id_utilisateur, id_depart, nombre_place_reservation, montant_reservation,
                 statut_reservation, expires_at)
             VALUES ({$userId}, {$departureId}, 1, 2500, '{$status}', {$expiresAtExpression})"
        );
        $reservationId = (int) $this->db->lastInsertId();
        $this->db->runQuery(
            'INSERT INTO detail_reservation (id_reservation, id_place_voiture, prix)
             VALUES (?, ?, 2500)',
            [$reservationId, $seatId]
        );
    }

    private function queryString(string $sql): string
    {
        $statement = $this->db->query($sql);
        $this->assertNotFalse($statement);
        $value = $statement->fetchColumn();
        $this->assertIsString($value);

        return $value;
    }

    private function applySqlFile(string $path): void
    {
        $sql = file_get_contents($path);
        $this->assertNotFalse($sql, 'Unable to read SQL file: ' . $path);

        $command = new MigrateCommand([]);
        $splitSql = new ReflectionMethod(MigrateCommand::class, 'splitSql');
        $splitSql->setAccessible(true);

        /** @var array<int,string> $statements */
        $statements = $splitSql->invoke($command, $sql);
        foreach ($statements as $statement) {
            $this->db->exec($statement);
        }
    }
}
