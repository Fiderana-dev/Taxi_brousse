<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ConnexionController;
use App\Controller\ProfilController;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProfilAndLogoutControllerTest extends TestCase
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
            'test_session_id' => 'profil-' . bin2hex(random_bytes(4)),
        ]);
        $this->flash = new Flash($this->session);
    }

    public function testProfileUpdateIgnoresRoleFieldAndSavesOldInputOnError(): void
    {
        $this->login(1, 'user');
        $this->session->set('profil_csrf_token', 'jeton');
        $app = $this->createApp([], [
            'csrf_token' => 'jeton',
            'nom' => 'Nouveau Nom',
            'email' => 'nouveau@example.com',
            'telephone' => '0329999999',
            'role' => 'admin',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profil');
        (new ProfilController($app, $this->db, $this->session, $this->flash))->update();

        $row = $this->db->runQuery(
            'SELECT nom_utilisateur, email_utilisateur, telephone_utilisateur, pending_email
             FROM utilisateur WHERE id_utilisateur = 1'
        )->fetch();
        $this->assertIsArray($row);
        $this->assertSame('Nouveau Nom', $row['nom_utilisateur']);
        // Nouvelle adresse en attente : l'ancienne reste active jusqu'à vérification.
        $this->assertSame('clienta@example.com', $row['email_utilisateur']);
        $this->assertSame('nouveau@example.com', $row['pending_email']);
        $this->assertSame('0329999999', $row['telephone_utilisateur']);
        $this->assertSame('user', $this->session->get('role'));
        $this->assertFalse($this->session->get('email_verified'));

        $invalid = $this->createApp([], [
            'csrf_token' => 'jeton',
            'nom' => 'A',
            'email' => 'adresse-invalide',
            'telephone' => '0329999999',
        ]);
        $invalid->expects($this->once())->method('render')->with(
            'profil/index',
            $this->callback(static function (array $data): bool {
                return isset($data['errors']['email'])
                    && $data['profile']['email'] === 'adresse-invalide'
                    && $data['profile']['nom'] === 'A';
            })
        );
        (new ProfilController($invalid, $this->db, $this->session, $this->flash))->update();
    }

    public function testPasswordChangeRequiresCurrentPasswordThenRehashes(): void
    {
        $this->login(1, 'user');
        $this->session->set('profil_csrf_token', 'jeton');

        $wrong = $this->createApp([], [
            'csrf_token' => 'jeton', 'ancien_mdp' => 'faux',
            'nouveau_mdp' => 'nouveau123', 'confirmation_mdp' => 'nouveau123',
        ]);
        $wrong->expects($this->once())->method('render')->with(
            'profil/mot-de-passe',
            $this->callback(static function (array $data): bool {
                return isset($data['errors']['ancien_mdp']);
            })
        );
        (new ProfilController($wrong, $this->db, $this->session, $this->flash))->changePassword();

        // Le rendu d'erreur régénère le jeton : on le repose avant le second envoi.
        $this->session->set('profil_csrf_token', 'jeton');
        $good = $this->createApp([], [
            'csrf_token' => 'jeton', 'ancien_mdp' => 'client123',
            'nouveau_mdp' => 'nouveau123', 'confirmation_mdp' => 'nouveau123',
        ]);
        $good->expects($this->once())->method('redirect')->with('/profil');
        (new ProfilController($good, $this->db, $this->session, $this->flash))->changePassword();

        $row = $this->db->runQuery('SELECT mdp_utilisateur FROM utilisateur WHERE id_utilisateur = 1')->fetch();
        $this->assertIsArray($row);
        $this->assertTrue(password_verify('nouveau123', (string) $row['mdp_utilisateur']));
    }

    public function testManagerCanUpdateAdminProfileWithoutTouchingRole(): void
    {
        $this->login(2, 'gestionnaire');
        $this->session->set('profil_csrf_token', 'jeton');
        $app = $this->createApp([], [
            'csrf_token' => 'jeton', 'nom' => 'Nouveau gestionnaire',
            'email' => 'gestion2@example.com', 'role' => 'admin',
        ]);
        $app->expects($this->once())->method('redirect')->with('/profil');
        (new ProfilController($app, $this->db, $this->session, $this->flash))->update();

        $row = $this->db->runQuery('SELECT nom_admin, email_admin FROM admin WHERE id_admin = 2')->fetch();
        $this->assertIsArray($row);
        $this->assertSame('Nouveau gestionnaire', $row['nom_admin']);
        $this->assertSame('gestionnaire', $this->session->get('role'));
    }

    public function testLogoutClearsSessionOnlyWithValidCsrf(): void
    {
        $this->login(1, 'user');
        $this->session->set('logout_csrf_token', 'jeton');

        $bad = $this->createApp([], ['csrf_token' => 'faux']);
        $bad->expects($this->once())->method('redirect')->with('/');
        (new ConnexionController($bad, $this->db, $this->session, $this->flash))->logout();
        $this->assertSame(1, $this->session->get('user_id'));

        $good = $this->createApp([], ['csrf_token' => 'jeton']);
        $good->expects($this->once())->method('redirect')->with('/');
        (new ConnexionController($good, $this->db, $this->session, $this->flash))->logout();
        $this->assertNull($this->session->get('user_id'));
        $this->assertNull($this->session->get('role'));
        $this->assertSame('Vous êtes déconnecté. À bientôt !', $this->flash->peek('deconnexion_success'));
    }

    private function login(int $id, string $role): void
    {
        $this->session->set('user_id', $id);
        $this->session->set('user_name', 'Client');
        $this->session->set('role', $role);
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
        $app->method('response')->willReturn(new Response());

        return $app;
    }
}
