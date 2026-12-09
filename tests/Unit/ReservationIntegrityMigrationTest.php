<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

class ReservationIntegrityMigrationTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->applySqlFile(
            dirname(__DIR__, 2) . '/database/taxi_brousse.sql'
        );

        $this->db->exec(
            "INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, telephone_utilisateur, mdp_utilisateur)
             VALUES (1, 'Test', 'test@example.com', '000', 'hash')"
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
            "INSERT INTO type_voiture
                (id_type_voiture, libele, nombre_place_type_voiture)
             VALUES (1, 'Type A', 2), (2, 'Type B', 2)"
        );
        $this->db->exec(
            "INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture)
             VALUES (1, 1, 'CAR-1'), (2, 2, 'CAR-2')"
        );
        $this->db->exec(
            "INSERT INTO depart_trajet
                (id_depart, id_trajet, id_voiture, date_depart, statut_depart)
             VALUES
                (1, 1, 1, datetime('now', '+1 day'), 'programmé'),
                (2, 1, 1, datetime('now', '+2 days'), 'programmé'),
                (3, 1, 2, datetime('now', '+3 days'), 'programmé')"
        );

        $this->applySqlFile(
            dirname(__DIR__, 2) . '/migrations/20261209130000_reservation_integrity_fixes.sql'
        );
    }

    public function testSeatUniquenessIsScopedToDepartureAndVehicle(): void
    {
        $this->assertSame(4, (int) $this->db->fetchField('SELECT COUNT(*) FROM place_voiture'));
        $seatForFirstVehicle = (int) $this->db->fetchField(
            'SELECT id_place_voiture FROM place_voiture
             WHERE id_voiture = 1 AND numero_place = 1'
        );
        $seatForSecondVehicle = (int) $this->db->fetchField(
            'SELECT id_place_voiture FROM place_voiture
             WHERE id_voiture = 2 AND numero_place = 1'
        );

        $this->assertNull($this->reserveSeat(1, $seatForFirstVehicle));
        $this->assertNull($this->reserveSeat(2, $seatForFirstVehicle));
        $this->assertStringContainsString(
            'seat_unavailable_or_mismatched',
            (string) $this->reserveSeat(1, $seatForFirstVehicle)
        );
        $this->assertStringContainsString(
            'seat_unavailable_or_mismatched',
            (string) $this->reserveSeat(1, $seatForSecondVehicle)
        );
    }

    public function testReservationAndPaymentStatusesAreValidated(): void
    {
        $this->assertNull($this->insertReservationWithStatus('pending'));

        $reservationId = $this->insertReservationWithStatus('en attente');
        $this->assertNotNull($reservationId);

        try {
            $this->db->runQuery(
                "INSERT INTO paiement
                    (id_reservation, montant_paiement, statut_paiement)
                 VALUES (?, 0, 'paid')",
                [$reservationId]
            );
            $this->fail('An unsupported payment status must be rejected.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('invalid_payment', $exception->getMessage());
        }
    }

    public function testDemoFareMigrationAddsOnlyMissingRoutePrices(): void
    {
        $this->db->exec('UPDATE trajet SET distance = 245 WHERE id_trajet = 1');
        $this->db->exec(
            "INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais)
             VALUES (1, 1234, '2026-01-01')"
        );
        $this->db->exec(
            "INSERT INTO gare_routier (id_gare_routier, libele) VALUES (3, 'Gare C')"
        );
        $this->db->exec(
            'INSERT INTO trajet
                (id_trajet, id_gare_routier_depart, id_gare_routier_destinateur, distance)
             VALUES (2, 1, 3, 245)'
        );

        $migration = dirname(__DIR__, 2) . '/migrations/20261209153300_demo_route_fares.sql';
        $this->applySqlFile($migration);
        $this->applySqlFile($migration);

        $this->assertSame(
            1234.0,
            (float) $this->db->fetchField(
                'SELECT frais_trajet FROM frais_trajet WHERE id_trajet = 1'
            )
        );
        $this->assertSame(
            25000.0,
            (float) $this->db->fetchField(
                'SELECT frais_trajet FROM frais_trajet WHERE id_trajet = 2'
            )
        );
        $this->assertSame(
            2,
            (int) $this->db->fetchField('SELECT COUNT(*) FROM frais_trajet')
        );
    }

    private function reserveSeat(int $departureId, int $seatId): ?string
    {
        $this->db->beginTransaction();

        try {
            $reservationId = $this->insertReservationWithStatus('en attente', $departureId);
            if ($reservationId === null) {
                throw new RuntimeException('Unable to create the pending test reservation.');
            }
            $this->db->runQuery(
                'INSERT INTO detail_reservation (id_reservation, id_place_voiture, prix)
                 VALUES (?, ?, 0)',
                [$reservationId, $seatId]
            );
            $this->db->commit();
            return null;
        } catch (PDOException $exception) {
            $this->db->rollBack();
            return $exception->getMessage();
        }
    }

    private function insertReservationWithStatus(string $status, int $departureId = 1): ?int
    {
        try {
            $this->db->runQuery(
                'INSERT INTO reservation
                    (id_utilisateur, id_depart, nombre_place_reservation,
                     montant_reservation, statut_reservation, expires_at)
                 VALUES (1, ?, 1, 0, ?, datetime(\'now\', \'+10 minutes\'))',
                [$departureId, $status]
            );
            return (int) $this->db->lastInsertId();
        } catch (PDOException $exception) {
            return null;
        }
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
