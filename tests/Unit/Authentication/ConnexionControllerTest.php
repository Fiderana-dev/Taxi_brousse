<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Authentication\Controller\ConnexionController;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConnexionControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var string */
    private $sessionPath;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE utilisateur (
                id_utilisateur INTEGER PRIMARY KEY,
                nom_utilisateur TEXT NOT NULL,
                email_utilisateur TEXT NOT NULL UNIQUE,
                mdp_utilisateur TEXT NOT NULL,
                status_utilisateur INTEGER NOT NULL DEFAULT 1,
                email_verified_at TEXT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE journal_actions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER NULL,
                action TEXT NOT NULL,
                cible TEXT NOT NULL,
                details TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $this->sessionPath = sys_get_temp_dir() . '/flight_auth_test_' . bin2hex(random_bytes(8));
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'connexion-controller',
            'save_path' => $this->sessionPath,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->sessionPath)) {
            rmdir($this->sessionPath);
        }
    }

    public function testSuccessfulLoginVerifiesPasswordAndSetsAuthenticatedSession(): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, mdp_utilisateur, status_utilisateur)
             VALUES (1, :name, :email, :password, 1)'
        );
        $insert->execute([
            'name' => 'Utilisateur test',
            'email' => 'test@example.com',
            'password' => password_hash('correct horse battery staple', PASSWORD_DEFAULT),
        ]);

        $this->session->set('login_csrf_token', 'valid-token');
        $app = $this->createAppMock([
            'email' => 'test@example.com',
            'password' => 'correct horse battery staple',
            'csrf_token' => 'valid-token',
        ]);
        $app->expects($this->once())->method('redirect')->with('/');

        $controller = new ConnexionController($app, $this->db, $this->session);
        $controller->login();

        $this->assertSame(1, $this->session->get('user_id'));
        $this->assertSame('Utilisateur test', $this->session->get('user_name'));
    }

    public function testInvalidCsrfTokenDoesNotAuthenticateUser(): void
    {
        $this->session->set('login_csrf_token', 'expected-token');
        $app = $this->createAppMock([
            'email' => 'test@example.com',
            'password' => 'any-password',
            'csrf_token' => 'wrong-token',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Authentication/Views/connexion',
            $this->callback(static function (array $data): bool {
                return $data['error'] === 'La session du formulaire a expiré. Veuillez réessayer.'
                    && is_string($data['csrf_token']);
            })
        );

        $controller = new ConnexionController($app, $this->db, $this->session);
        $controller->login();

        $this->assertNull($this->session->get('user_id'));
    }

    public function testLogoutClearsSessionAndRecordsSuccessfulLogout(): void
    {
        $this->session->set('logout_csrf_token', 'valid-token');
        $this->session->set('user_id', 1);
        $this->session->set('user_name', 'Utilisateur test');
        $this->session->set('role', 'user');
        $this->session->set('email_verified', true);
        $app = $this->createAppMock(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/');

        $controller = new ConnexionController($app, $this->db, $this->session);
        $controller->logout();

        $this->assertNull($this->session->get('user_id'));
        $this->assertNull($this->session->get('user_name'));
        $this->assertNull($this->session->get('role'));
        $this->assertNull($this->session->get('email_verified'));
        $this->assertNull($this->session->get('logout_csrf_token'));
        $this->assertSame(
            'Vous êtes déconnecté. À bientôt !',
            $this->session->get('deconnexion_success')
        );
        $this->assertSame(
            ['logout', 'session', 1],
            $this->db->runQuery(
                'SELECT action, cible, id_utilisateur FROM journal_actions'
            )->fetch(\PDO::FETCH_NUM)
        );
    }

    public function testLogoutWithInvalidCsrfTokenKeepsSessionIntact(): void
    {
        $this->session->set('logout_csrf_token', 'expected-token');
        $this->session->set('user_id', 1);
        $app = $this->createAppMock(['csrf_token' => 'wrong-token']);
        $app->expects($this->once())->method('redirect')->with('/');

        $controller = new ConnexionController($app, $this->db, $this->session);
        $controller->logout();

        $this->assertSame(1, $this->session->get('user_id'));
        $this->assertSame('expected-token', $this->session->get('logout_csrf_token'));
        $this->assertSame(0, (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM journal_actions'
        )->fetchColumn());
    }

    public function testSuccessfulLoginUpgradesLegacyPlaintextPassword(): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO utilisateur
                (id_utilisateur, nom_utilisateur, email_utilisateur, mdp_utilisateur, status_utilisateur)
             VALUES (1, :name, :email, :password, 1)'
        );
        $insert->execute([
            'name' => 'Utilisateur test',
            'email' => 'test@example.com',
            'password' => 'legacy password',
        ]);

        $this->session->set('login_csrf_token', 'valid-token');
        $app = $this->createAppMock([
            'email' => 'test@example.com',
            'password' => 'legacy password',
            'csrf_token' => 'valid-token',
        ]);
        $app->expects($this->once())->method('redirect')->with('/');

        $controller = new ConnexionController($app, $this->db, $this->session);
        $controller->login();

        $storedHash = (string) $this->db->runQuery(
            'SELECT mdp_utilisateur FROM utilisateur WHERE id_utilisateur = 1'
        )->fetchColumn();
        $this->assertNotSame('legacy password', $storedHash);
        $this->assertTrue(password_verify('legacy password', $storedHash));
    }

    public function testLogoutClearsSessionOnlyWithValidCsrf(): void
    {
        $this->session->set('logout_csrf_token', 'valid-logout-token');
        $this->session->set('user_id', 1);
        $this->session->set('user_name', 'Utilisateur test');
        $this->session->set('role', 'user');

        $flash = new Flash($this->session);

        $badApp = $this->createAppMock(['csrf_token' => 'wrong-token']);
        $badApp->expects($this->once())->method('redirect')->with('/');
        $controller = new ConnexionController($badApp, $this->db, $this->session, null, $flash);
        $controller->logout();
        $this->assertSame(1, $this->session->get('user_id'));

        $goodApp = $this->createAppMock(['csrf_token' => 'valid-logout-token']);
        $goodApp->expects($this->once())->method('redirect')->with('/');
        $controller = new ConnexionController($goodApp, $this->db, $this->session, null, $flash);
        $controller->logout();

        $this->assertNull($this->session->get('user_id'));
        $this->assertNull($this->session->get('role'));
        $this->assertSame('Vous êtes déconnecté. À bientôt !', $flash->peek('deconnexion_success'));
    }

    /**
     * @param array<string,string> $data
     * @return Engine&MockObject
     */
    private function createAppMock(array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'response'])
            ->getMock();

        $app->method('request')->willReturn((object) ['data' => new Collection($data)]);
        $app->method('response')->willReturn(new Response());

        return $app;
    }
}
