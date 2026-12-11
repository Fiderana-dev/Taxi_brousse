<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Reservation;
use App\Model\Trajet;
use App\Model\TypeVoiture;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class Level2ModelTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        Fixtures::load($this->db);
    }

    public function testSoftDeletedRouteDisappearsFromListsAndCatalogueThenCanBeRestored(): void
    {
        $trajets = new Trajet($this->db);
        $this->assertCount(3, $trajets->listWithDetails());
        $this->assertCount(3, $trajets->catalogRows('', 0, '', 'distance'));

        $this->assertTrue($trajets->softDelete(1));
        $this->assertCount(2, $trajets->listWithDetails());
        $this->assertCount(2, $trajets->catalogRows('', 0, '', 'distance'));
        $this->assertNull($trajets->details(1));
        $this->assertNotNull($trajets->details(1, true));
        $this->assertCount(0, $trajets->getStationPairs('Analamanga', 'Vakinankaratra'));
        $this->assertCount(0, $trajets->getAvailableDepartures(1, date('Y-m-d', strtotime('+1 day'))));

        $this->assertTrue($trajets->restore(1));
        $this->assertCount(3, $trajets->listWithDetails());
        $this->assertNotNull($trajets->details(1));
    }

    public function testSoftDeletedCategoryIsHiddenButItsVehiclesRemain(): void
    {
        $types = new TypeVoiture($this->db);
        $trajets = new Trajet($this->db);

        $this->assertCount(2, $types->listWithVehicleCount());
        $this->assertCount(2, $trajets->categories());
        $this->assertTrue($types->softDelete(1));
        $this->assertCount(1, $types->listWithVehicleCount());
        $this->assertCount(1, $trajets->categories());
        $this->assertSame(1, $types->vehicleCount(1));
        $this->assertTrue($types->restore(1));
        $this->assertCount(2, $types->listWithVehicleCount());
    }

    public function testReservationFiltersAndTotalsMatchDashboardSum(): void
    {
        $reservations = new Reservation($this->db);

        $all = $reservations->listForUser(1, '', '', 'recent');
        $this->assertCount(2, $all); // la réservation archivée n°4 est exclue
        $this->assertCount(1, $reservations->listForUser(2, '', '', 'recent'));
        $this->assertCount(1, $reservations->listForUser(1, 'confirmée', '', 'recent'));
        $this->assertCount(1, $reservations->listAll('en attente', '', 'recent', 'Client A'));

        $stats = $reservations->stats('7j');
        $this->assertSame(1, $stats['en_attente']);
        $this->assertSame(16000.0, $stats['ca_confirme']);
        $this->assertSame($stats['ca_confirme'], $reservations->sumConfirmed());
        $this->assertSame($stats['ca_confirme'], $this->sumConfirmedRows($reservations->listAll('', '', 'recent', '')));
    }

    public function testSoftDeleteThenHardDeleteCascadesLinesAndPayments(): void
    {
        $reservations = new Reservation($this->db);

        $this->assertTrue($reservations->softDelete(1));
        $this->assertNull($reservations->detail(1));
        $this->assertCount(2, $reservations->listAll('', '', 'recent', ''));

        $this->assertTrue($reservations->hardDelete(1));
        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) AS total FROM detail_reservation WHERE id_reservation = 1')->fetch()['total']);
        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) AS total FROM paiement WHERE id_reservation = 1')->fetch()['total']);
        $this->assertSame(0.0, $reservations->sumConfirmed()); // la n°4 reste archivée
    }

    public function testCancelRecalculatesTotalFromLinesAndFreesSeat(): void
    {
        $reservations = new Reservation($this->db);
        $this->assertTrue($reservations->cancel(1, 1));
        $reservations->syncTotals(1);

        $detail = $reservations->detail(1, 1);
        $this->assertIsArray($detail);
        $this->assertSame('annulée', $detail['statut_reservation']);
        $this->assertSame(16000.0, (float) $detail['montant_reservation']);
        $this->assertSame(16000.0, (float) $detail['total_lignes']);
        $this->assertFalse($reservations->cancel(1, 2)); // un autre client ne peut pas l'annuler
    }

    public function testDailySeriesUsesHoursForOneDayAndDaysForLongerPeriods(): void
    {
        $reservations = new Reservation($this->db);
        $hours = $reservations->dailySeries('jour');
        $days = $reservations->dailySeries('30j');

        $this->assertNotSame([], $hours);
        $this->assertStringEndsWith(' h', $hours[0]['libelle']);
        $this->assertNotSame([], $days);
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}$/', $days[0]['libelle']);
    }

    /** @param array<int,array<string,mixed>> $rows */
    private function sumConfirmedRows(array $rows): float
    {
        $total = 0.0;
        foreach ($rows as $row) {
            if ($row['statut_reservation'] === 'confirmée') {
                $total += (float) $row['montant_reservation'];
            }
        }

        return $total;
    }
}
