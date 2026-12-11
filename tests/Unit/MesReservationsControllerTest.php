<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\MesReservationsController;
use App\Model\Reservation;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MesReservationsControllerTest extends TestCase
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
            'test_session_id' => 'mes-res-' . bin2hex(random_bytes(4)),
        ]);
        $this->flash = new Flash($this->session);
    }

    public function testGuestIsRedirectedToLogin(): void
    {
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/connexion');
        (new MesReservationsController($app, $this->db, $this->session, $this->flash))->index();
    }

    public function testUserSeesOnlyOwnActiveReservationsAndFilteredTotal(): void
    {
        $this->login(1);
        $app = $this->createApp(['statut' => 'confirmée']);
        $app->expects($this->once())->method('render')->with(
            'reservations/index',
            $this->callback(static function (array $data): bool {
                return count($data['reservations']) === 1
                    && $data['total_confirme'] === 16000.0
                    && $data['statut'] === 'confirmée';
            })
        );
        (new MesReservationsController($app, $this->db, $this->session, $this->flash))->index();
    }

    public function testUserCannotOpenAnotherUsersOrArchivedReservation(): void
    {
        $this->login(1);
        foreach (['3', '4', '999'] as $id) {
            $app = $this->createApp();
            $app->expects($this->once())->method('halt')->with(404);
            (new MesReservationsController($app, $this->db, $this->session, $this->flash))->show(['id' => $id]);
        }
    }

    public function testCancelRequiresCsrfAndFreesSeatThenSoftDeleteIsAllowed(): void
    {
        $this->login(1);
        $reservations = new Reservation($this->db);

        $bad = $this->createApp([], ['csrf_token' => 'mauvais']);
        $bad->expects($this->once())->method('redirect')->with('/mes-reservations');
        (new MesReservationsController($bad, $this->db, $this->session, $this->flash))->cancel(['id' => '2']);
        $this->assertSame('en attente', $this->status(2));

        $this->session->set('mes_reservations_csrf', 'jeton-valide');
        $ok = $this->createApp([], ['csrf_token' => 'jeton-valide']);
        $ok->expects($this->once())->method('redirect')->with('/mes-reservations/2');
        (new MesReservationsController($ok, $this->db, $this->session, $this->flash))->cancel(['id' => '2']);
        $this->assertSame('annulée', $this->status(2));
        $detail = $reservations->detail(2);
        $this->assertIsArray($detail);
        $this->assertSame(6000.0, (float) $detail['total_lignes']);

        $remove = $this->createApp([], ['csrf_token' => 'jeton-valide']);
        $remove->expects($this->once())->method('redirect')->with('/mes-reservations');
        (new MesReservationsController($remove, $this->db, $this->session, $this->flash))->softDelete(['id' => '2']);
        $this->assertNull($reservations->detail(2, 1));
    }

    public function testActiveReservationCannotBeRemovedFromList(): void
    {
        $this->login(1);
        $this->session->set('mes_reservations_csrf', 'jeton-valide');
        $app = $this->createApp([], ['csrf_token' => 'jeton-valide']);
        $app->expects($this->once())->method('redirect')->with('/mes-reservations/1');
        (new MesReservationsController($app, $this->db, $this->session, $this->flash))->softDelete(['id' => '1']);
        $this->assertNotNull((new Reservation($this->db))->detail(1, 1));
    }

    private function login(int $id): void
    {
        $this->session->set('user_id', $id);
        $this->session->set('user_name', 'Client');
        $this->session->set('role', 'user');
    }

    private function status(int $id): string
    {
        $row = $this->db->runQuery('SELECT statut_reservation FROM reservation WHERE id_reservation = ?', [$id])->fetch();
        return is_array($row) ? (string) $row['statut_reservation'] : '';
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
