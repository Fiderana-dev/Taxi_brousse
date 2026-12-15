<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\MigrateCommand;
use App\Features\Payment\Model\Paiement;
use App\Features\Reservation\Model\Reservation;
use App\Model\Reservation as ReservationLifecycle;
use flight\database\SimplePdo;
use PDOException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use RuntimeException;

class PaiementModelTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Reservation */
    private $reservation;

    /** @var Paiement */
    private $paiement;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        // Schéma canonique (niveau 2 + niveau 3) : statuts 'valide'/'refusé'
        // et table journal_actions sont présents.
        $this->applySqlFile(dirname(__DIR__, 3) . '/database/schema.sql');

        $this->db->exec(
            "INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur,
                 telephone_utilisateur, mdp_utilisateur)
             VALUES
                (1, 'Client', 'client@example.com', '000', 'hash'),
                (2, 'Autre', 'autre@example.com', '111', 'hash')"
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
            "INSERT INTO frais_trajet (id_trajet, frais_trajet, date_frais)
             VALUES (1, 2500, date('now'))"
        );
        $this->db->exec(
            "INSERT INTO type_voiture
                (id_type_voiture, libele, nombre_place_voiture)
             VALUES (1, 'Minibus', 2)"
        );
        $this->db->exec(
            "INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture)
             VALUES (1, 1, 'TEST-001')"
        );
        $this->db->exec(
            "INSERT INTO depart_trajet
                (id_depart, id_trajet, id_voiture, date_depart, statut_depart)
             VALUES (1, 1, 1, datetime('now', '+1 day'), 'prevu')"
        );
        $this->applySqlFile(
            dirname(__DIR__, 3) . '/migrations/20261209130000_reservation_integrity_fixes.sql'
        );
        $this->applySqlFile(
            dirname(__DIR__, 3) . '/migrations/20261209164500_manual_payment_validation.sql'
        );

        $this->reservation = new Reservation($this->db);
        $this->paiement = new Paiement($this->db);
    }

    public function testCreatesServerPricedPendingPaymentAndPreventsDuplicates(): void
    {
        $reservationId = $this->createReservation();

        $checkout = $this->paiement->getCheckout($reservationId, 1);
        $this->assertIsArray($checkout);
        $this->assertTrue($checkout['can_submit']);
        $this->assertSame(2, $checkout['seat_count']);
        $this->assertSame(5000.0, $checkout['total']);

        $paymentId = $this->paiement->startOrangeMoneyPayment(
            $reservationId,
            1,
            'OM-REF-1001'
        );
        $this->assertSame(
            $paymentId,
            $this->paiement->startOrangeMoneyPayment($reservationId, 1, 'OM-REF-1001')
        );
        $this->assertSame(
            5000.0,
            (float) $this->db->fetchField(
                'SELECT montant_paiement FROM paiement WHERE id_paiement = ?',
                [$paymentId]
            )
        );
        $this->assertSame(
            'en attente',
            $this->queryString('SELECT statut_paiement FROM paiement WHERE id_paiement = ' . $paymentId)
        );
        $this->assertSame(
            'en attente',
            $this->queryString('SELECT statut_reservation FROM reservation WHERE id_reservation = ' . $reservationId)
        );
        $history = $this->db->runQuery(
            'SELECT ancien_statut, nouveau_statut, id_acteur
             FROM historique_statut_reservation WHERE id_reservation = ?',
            [$reservationId]
        )->fetch();
        $this->assertIsArray($history);
        $this->assertNull($history['ancien_statut']);
        $this->assertSame('en attente', $history['nouveau_statut']);
        $this->assertSame(1, (int) $history['id_acteur']);
        $checkout = $this->paiement->getCheckout($reservationId, 1);
        $this->assertNotNull($checkout);
        $this->assertFalse($checkout['can_submit']);

        $this->expectException(RuntimeException::class);
        $this->paiement->startOrangeMoneyPayment($reservationId, 1, 'OM-REF-1002');
    }

    public function testOnlyAdminValidationCanConfirmAndDatabaseBlocksDirectConfirmation(): void
    {
        $reservationId = $this->createReservation();
        $paymentId = $this->paiement->startOrangeMoneyPayment($reservationId, 1, 'OM-REF-2001');

        try {
            $this->db->runQuery(
                "UPDATE reservation SET statut_reservation = 'confirmée'
                 WHERE id_reservation = ?",
                [$reservationId]
            );
            $this->fail('A reservation must not be confirmed without a valid payment.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('reservation_requires_valid_payment', $exception->getMessage());
        }

        $this->paiement->validatePayment($paymentId, 7);

        $this->assertSame(
            'valide',
            $this->queryString('SELECT statut_paiement FROM paiement WHERE id_paiement = ' . $paymentId)
        );
        $this->assertSame(
            'confirmée',
            $this->queryString('SELECT statut_reservation FROM reservation WHERE id_reservation = ' . $reservationId)
        );
        $this->assertNull(
            $this->db->fetchField('SELECT expires_at FROM reservation WHERE id_reservation = ?', [$reservationId])
        );
        $history = $this->db->runQuery(
            'SELECT ancien_statut, nouveau_statut, id_acteur
             FROM historique_statut_reservation WHERE id_reservation = ? ORDER BY id',
            [$reservationId]
        )->fetchAll();
        $this->assertCount(2, $history);
        $this->assertNull($history[0]['ancien_statut']);
        $this->assertSame('en attente', $history[0]['nouveau_statut']);
        $this->assertSame('en attente', $history[1]['ancien_statut']);
        $this->assertSame('confirmée', $history[1]['nouveau_statut']);
        $this->assertSame(7, (int) $history[1]['id_acteur']);

        $this->expectException(RuntimeException::class);
        $this->paiement->validatePayment($paymentId);
    }

    public function testPaymentAndStatusRemainUnchangedIfConfirmationHistoryCannotBeRecorded(): void
    {
        $reservationId = $this->createReservation();
        $paymentId = $this->paiement->startOrangeMoneyPayment($reservationId, 1, 'OM-REF-2002');
        $this->db->exec(
            "CREATE TRIGGER reject_confirmed_reservation_history
             BEFORE INSERT ON historique_statut_reservation
             WHEN NEW.nouveau_statut = 'confirmée'
             BEGIN SELECT RAISE(ABORT, 'forced_history_failure'); END"
        );

        try {
            $this->paiement->validatePayment($paymentId);
            $this->fail('A failed history write must roll back payment validation and reservation confirmation.');
        } catch (PDOException $exception) {
            $this->assertStringContainsString('forced_history_failure', $exception->getMessage());
        }

        $this->assertSame(
            'en attente',
            $this->queryString('SELECT statut_paiement FROM paiement WHERE id_paiement = ' . $paymentId)
        );
        $this->assertSame(
            'en attente',
            $this->queryString('SELECT statut_reservation FROM reservation WHERE id_reservation = ' . $reservationId)
        );
        $this->assertSame(
            1,
            (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM historique_statut_reservation WHERE id_reservation = ?',
                [$reservationId]
            )
        );
    }

    public function testHardDeleteRemovesReservationStatusHistory(): void
    {
        $reservationId = $this->createReservation();

        $this->assertTrue((new ReservationLifecycle($this->db))->hardDelete($reservationId));
        $this->assertSame(
            0,
            (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM historique_statut_reservation WHERE id_reservation = ?',
                [$reservationId]
            )
        );
    }

    public function testRefusedPaymentCanBeRetriedAndRefundKeepsReservationConfirmed(): void
    {
        $reservationId = $this->createReservation();
        $firstPaymentId = $this->paiement->startOrangeMoneyPayment(
            $reservationId,
            1,
            'OM-REF-3001'
        );
        $this->paiement->refusePayment($firstPaymentId);

        $secondPaymentId = $this->paiement->startOrangeMoneyPayment(
            $reservationId,
            1,
            'OM-REF-3002'
        );
        $this->paiement->validatePayment($secondPaymentId);
        $this->paiement->refundPayment($secondPaymentId);

        $this->assertSame(
            'refusé',
            $this->queryString('SELECT statut_paiement FROM paiement WHERE id_paiement = ' . $firstPaymentId)
        );
        $this->assertSame(
            'remboursé',
            $this->queryString('SELECT statut_paiement FROM paiement WHERE id_paiement = ' . $secondPaymentId)
        );
        $this->assertSame(
            'confirmée',
            $this->queryString('SELECT statut_reservation FROM reservation WHERE id_reservation = ' . $reservationId)
        );
    }

    public function testPaymentCannotBeSubmittedForAnotherUsersOrExpiredReservation(): void
    {
        $reservationId = $this->createReservation();
        try {
            $this->paiement->startOrangeMoneyPayment($reservationId, 2, 'OM-REF-4001');
            $this->fail('A user must not submit payment for another user reservation.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('introuvable', $exception->getMessage());
        }

        $this->db->runQuery(
            "UPDATE reservation SET expires_at = datetime('now', '-1 minute')
             WHERE id_reservation = ?",
            [$reservationId]
        );
        $this->expectException(RuntimeException::class);
        $this->paiement->startOrangeMoneyPayment($reservationId, 1, 'OM-REF-4002');
    }

    public function testAdminQueueIncludesServerAmountAndVerificationEligibility(): void
    {
        $reservationId = $this->createReservation();
        $paymentId = $this->paiement->startOrangeMoneyPayment(
            $reservationId,
            1,
            'OM-REF-6001'
        );

        $payments = $this->paiement->getAdminPayments();
        $this->assertCount(1, $payments);
        $this->assertSame($paymentId, (int) $payments[0]['id_paiement']);
        $this->assertSame(5000.0, (float) $payments[0]['montant_paiement']);
        $this->assertSame('Client', $payments[0]['nom_utilisateur']);
        $this->assertSame(1, (int) $payments[0]['can_validate']);
    }

    private function createReservation(): int
    {
        return $this->reservation->createPendingReservation(
            1,
            1,
            1,
            $this->queryString("SELECT date(datetime('now', '+1 day'))"),
            [1, 2]
        )['id'];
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
