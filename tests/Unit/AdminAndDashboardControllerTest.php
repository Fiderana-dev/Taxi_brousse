<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminReservationController;
use App\Controller\DashboardController;
use App\Model\Reservation;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminAndDashboardControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        Fixtures::load($this->db);
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'admin-res-' . bin2hex(random_bytes(4)),
        ]);
        $this->flash = new Flash($this->session);
    }

    public function testAdminListFiltersAndDisplaysConsistentTotals(): void
    {
        $app = $this->createApp(['statut' => 'confirmée', 'client' => 'Client A']);
        $app->expects($this->once())->method('render')->with(
            'admin/reservations/index',
            $this->callback(static function (array $data): bool {
                return count($data['reservations']) === 1
                    && $data['total_confirme'] === 16000.0
                    && $data['ca_global'] === 16000.0;
            })
        );
        (new AdminReservationController($app, $this->db, $this->session, $this->flash))->index();
    }

    public function testAdminListAppliesAlertFilterFromDashboardLink(): void
    {
        $app = $this->createApp(['alerte' => 'stock-bas']);
        $app->expects($this->once())->method('render')->with(
            'admin/reservations/index',
            $this->callback(static function (array $data): bool {
                // Le jeu de base n'a aucun départ à 3 places libres ou moins.
                return $data['alerte'] === 'stock-bas'
                    && $data['reservations'] === [];
            })
        );
        (new AdminReservationController($app, $this->db, $this->session, $this->flash))->index();
    }


    public function testConfirmChangesStatusAndKeepsLineTotal(): void
    {
        $this->session->set('admin_reservations_csrf', 'jeton');
        $app = $this->createApp([], ['csrf_token' => 'jeton']);
        $app->expects($this->once())->method('redirect')->with('/admin/reservations/2');
        (new AdminReservationController($app, $this->db, $this->session, $this->flash))->confirm(['id' => '2']);

        $reservation = (new Reservation($this->db))->detail(2);
        $this->assertIsArray($reservation);
        $this->assertSame('confirmée', $reservation['statut_reservation']);
        $this->assertSame(6000.0, (float) $reservation['montant_reservation']);
        $this->assertSame((float) $reservation['montant_reservation'], (float) $reservation['total_lignes']);
    }

    public function testHardDeleteRequiresCsrf(): void
    {
        $bad = $this->createApp([], ['csrf_token' => 'faux']);
        $bad->expects($this->once())->method('redirect')->with('/admin/reservations');
        (new AdminReservationController($bad, $this->db, $this->session, $this->flash))->destroyPermanently(['id' => '1']);
        $this->assertNotNull((new Reservation($this->db))->detail(1));
    }

    public function testDashboardTotalsMatchReservationListAndInvalidPeriodFallsBack(): void
    {
        $app = $this->createApp(['periode' => 'invalide']);
        $app->expects($this->once())->method('render')->with(
            'admin/dashboard',
            $this->callback(static function (array $data): bool {
                return $data['period'] === '7j'
                    && $data['stats']['du_jour'] === 3
                    && $data['stats']['en_attente'] === 1
                    && $data['stats']['ca_confirme'] === 16000.0
                    && $data['stats']['ca_confirme'] === $data['ca_global']
                    && $data['alerts'] === []
                    && count($data['series']) >= 1;
            })
        );
        (new DashboardController($app, $this->db))->index();
    }

    public function testDashboardViewShowsAlertIconTextAndFilteredListLink(): void
    {
        $base_url = '/';
        $csp_nonce = 'test-nonce';
        $is_authenticated = true;
        $user_role = 'admin';
        $email_verified = true;
        $logout_csrf_token = '';
        $breadcrumbs = [];
        $period = '7j';
        $periods = [];
        $stats = [];
        $series = [];
        $ca_global = 0.0;
        $alerts = [
            [
                'icon' => '⚠',
                'label' => 'Stock bas : 1 départ(s) à venir avec 3 places libres ou moins',
                'url' => '/admin/reservations?alerte=stock-bas',
            ],
            [
                'icon' => '⏰',
                'label' => 'Réservations en retard : 2 réservation(s) en attente avec un départ déjà passé',
                'url' => '/admin/reservations?alerte=en-retard',
            ],
        ];

        ob_start();
        require dirname(__DIR__, 2) . '/app/views/admin/dashboard.php';
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('⚠', $html);
        $this->assertStringContainsString('Stock bas : 1 départ(s) à venir avec 3 places libres ou moins', $html);
        $this->assertStringContainsString('href="/admin/reservations?alerte=stock-bas"', $html);
        $this->assertStringContainsString('⏰', $html);
        $this->assertStringContainsString('href="/admin/reservations?alerte=en-retard"', $html);
    }


    /**
     * @param array<string,string> $query
     * @param array<string,string> $data
     * @return Engine&MockObject
     */
    private function createApp(array $query = [], array $data = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt', 'response'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'query' => new Collection($query),
            'data' => new Collection($data),
        ]);

        return $app;
    }
}
