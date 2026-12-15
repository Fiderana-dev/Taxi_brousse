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
        $history = $this->db->runQuery(
            'SELECT ancien_statut, nouveau_statut, id_acteur
             FROM historique_statut_reservation WHERE id_reservation = 1 ORDER BY id DESC LIMIT 1'
        )->fetch();
        $this->assertIsArray($history);
        $this->assertSame('confirmée', $history['ancien_statut']);
        $this->assertSame('annulée', $history['nouveau_statut']);
        $this->assertSame(1, (int) $history['id_acteur']);
        $this->assertFalse($reservations->cancel(1, 2)); // un autre client ne peut pas l'annuler
    }

    public function testDashboardAlertsAndFilteredListsUseDatabaseCriteria(): void
    {
        // Véhicule de 4 places : seuil fixe = 3 places libres restantes.
        $this->db->exec("INSERT INTO voiture (id_voiture, id_type_voiture, num_voiture) VALUES (3, 1, 'EF-3')");
        for ($seat = 1; $seat <= 4; $seat++) {
            $this->db->exec('INSERT INTO place_voiture (id_place_voiture, id_voiture, numero_place) VALUES (' . (31 + $seat) . ', 3, ' . $seat . ')');
        }
        // D10 futur avec 1 place occupée -> 3 libres : stock bas.
        // D11 futur sans réservation -> 4 libres : pas d'alerte.
        // D12 passé avec réservation en attente -> en retard (et hors stock, passé).
        // D13 futur annulé -> exclu des deux alertes.
        $this->db->exec(
            "INSERT INTO depart_trajet (id_depart, id_trajet, id_voiture, date_depart, statut_depart) VALUES
                (10, 1, 3, datetime('now', '+1 day'), 'prevu'),
                (11, 2, 3, datetime('now', '+2 days'), 'prevu'),
                (12, 3, 3, datetime('now', '-1 day'), 'prevu'),
                (13, 1, 3, datetime('now', '+2 days'), 'annulé')"
        );
        $this->db->exec(
            "INSERT INTO reservation
                (id_reservation, id_utilisateur, id_depart, nombre_place_reservation,
                 montant_reservation, statut_reservation, expires_at, deleted_at)
             VALUES
                (10, 1, 10, 1, 8000, 'confirmée', NULL, NULL),
                (11, 1, 12, 1, 12000, 'en attente', datetime('now', '-10 minutes'), NULL),
                (12, 2, 13, 1, 8000, 'confirmée', NULL, NULL),
                (13, 1, 12, 1, 12000, 'en attente', datetime('now', '-10 minutes'), datetime('now'))"
        );
        $this->db->exec(
            "INSERT INTO detail_reservation (id_detail_reservation, id_reservation, id_place_voiture, prix) VALUES
                (10, 10, 32, 8000), (11, 11, 32, 12000), (12, 12, 32, 8000), (13, 13, 33, 12000)"
        );

        $reservations = new Reservation($this->db);
        $alerts = $reservations->alerts();

        $this->assertCount(2, $alerts);
        $this->assertSame('⚠', $alerts[0]['icon']);
        $this->assertStringContainsString('Stock bas : 1 départ(s)', $alerts[0]['label']);
        $this->assertStringContainsString('3 places libres ou moins', $alerts[0]['label']);
        $this->assertSame('/admin/reservations?alerte=stock-bas', $alerts[0]['url']);
        $this->assertSame('⏰', $alerts[1]['icon']);
        $this->assertStringContainsString('Réservations en retard : 1 réservation(s)', $alerts[1]['label']);
        $this->assertSame('/admin/reservations?alerte=en-retard', $alerts[1]['url']);

        $lowStock = $reservations->listAll('', '', 'recent', '', 'stock-bas');
        $this->assertCount(1, $lowStock);
        $this->assertSame(10, (int) $lowStock[0]['id_reservation']);

        $late = $reservations->listAll('', '', 'recent', '', 'en-retard');
        $this->assertCount(1, $late);
        $this->assertSame(11, (int) $late[0]['id_reservation']);

        // Hors filtre alerte : les 3 réservations du jeu de base + les 3 non supprimées ajoutées.
        $this->assertCount(6, $reservations->listAll('', '', 'recent', ''));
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
