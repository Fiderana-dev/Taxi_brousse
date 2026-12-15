<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Admin\Controller\AdminController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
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
            'CREATE TABLE admin (
                id_admin INTEGER PRIMARY KEY,
                nom_admin TEXT NOT NULL,
                email_admin TEXT NOT NULL UNIQUE,
                mdp_admin TEXT NOT NULL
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
        $insert = $this->db->prepare(
            'INSERT INTO admin (id_admin, nom_admin, email_admin, mdp_admin)
             VALUES (1, :name, :email, :password)'
        );
        $insert->execute([
            'name' => 'Administrateur test',
            'email' => 'admin@example.com',
            'password' => password_hash('strong test password', PASSWORD_DEFAULT),
        ]);

        $this->sessionPath = sys_get_temp_dir() . '/flight_admin_test_' . bin2hex(random_bytes(8));
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'admin-controller',
            'save_path' => $this->sessionPath,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->sessionPath)) {
            $entries = scandir($this->sessionPath);
            if ($entries !== false) {
                foreach ($entries as $entry) {
                    if ($entry !== '.' && $entry !== '..') {
                        $path = $this->sessionPath . DIRECTORY_SEPARATOR . $entry;
                        if (is_file($path)) {
                            unlink($path);
                        }
                    }
                }
            }
            rmdir($this->sessionPath);
        }
    }

    public function testAdminLoginUsesExistingHashedCredentialsAndSeparateSessionRole(): void
    {
        $this->session->set('admin_login_csrf_token', 'valid-token');
        $this->session->set('user_id', 9);
        $this->session->set('user_name', 'Client');
        $app = $this->createAppMock([
            'email' => 'ADMIN@example.com',
            'password' => 'strong test password',
            'csrf_token' => 'valid-token',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/paiements');

        $controller = new AdminController($app, $this->db, $this->session);
        $controller->login();

        $this->assertSame(1, $this->session->get('admin_id'));
        $this->assertSame('Administrateur test', $this->session->get('admin_name'));
        $this->assertNull($this->session->get('user_id'));
        $this->assertNull($this->session->get('user_name'));

        $event = $this->db->runQuery('SELECT * FROM journal_actions')->fetch();
        $this->assertIsArray($event);
        $this->assertSame('admin_login', $event['action']);
        $this->assertSame('admin:1', $event['cible']);
        $this->assertNull($event['id_utilisateur']);
        $this->assertStringContainsString('"admin_name":"Administrateur test"', (string) $event['details']);
        $this->assertStringNotContainsString('strong test password', (string) $event['details']);
    }

    public function testInvalidAdminCredentialsAreLoggedWithoutPlainEmail(): void
    {
        $this->session->set('admin_login_csrf_token', 'valid-token');
        $app = $this->createAppMock([
            'email' => 'unknown@example.com',
            'password' => 'incorrect password',
            'csrf_token' => 'valid-token',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Admin/Views/admin_connexion',
            $this->callback(static function (array $data): bool {
                return $data['error'] === 'Adresse e-mail ou mot de passe incorrect.';
            })
        );

        (new AdminController($app, $this->db, $this->session))->login();

        $event = $this->db->runQuery('SELECT * FROM journal_actions')->fetch();
        $this->assertIsArray($event);
        $this->assertSame('admin_login_failed', $event['action']);
        $this->assertSame('admin_login', $event['cible']);
        $this->assertNull($event['id_utilisateur']);
        $this->assertSame(
            hash('sha256', 'unknown@example.com'),
            json_decode((string) $event['details'], true)['email_hash']
        );
        $this->assertStringNotContainsString('unknown@example.com', (string) $event['details']);
    }

    public function testAdminLogoutIsLoggedOnlyAfterValidCsrf(): void
    {
        $this->session->set('admin_id', 1);
        $this->session->set('admin_name', 'Administrateur test');
        $this->session->set('admin_payment_csrf_token', 'valid-token');
        $bad = $this->createAppMock(['csrf_token' => 'wrong-token']);
        $bad->expects($this->once())->method('redirect')->with('/admin/paiements');
        (new AdminController($bad, $this->db, $this->session))->logout();
        $this->assertSame(0, (int) $this->db->runQuery('SELECT COUNT(*) FROM journal_actions')->fetchColumn());
        $this->assertSame(1, $this->session->get('admin_id'));

        $this->session->set('admin_payment_csrf_token', 'valid-token');
        $good = $this->createAppMock(['csrf_token' => 'valid-token']);
        $good->expects($this->once())->method('redirect')->with('/admin/connexion');
        (new AdminController($good, $this->db, $this->session))->logout();

        $event = $this->db->runQuery('SELECT * FROM journal_actions')->fetch();
        $this->assertIsArray($event);
        $this->assertSame('admin_logout', $event['action']);
        $this->assertSame('admin:1', $event['cible']);
        $this->assertNull($event['id_utilisateur']);
        $this->assertNull($this->session->get('admin_id'));
    }

    public function testInvalidAdminCsrfDoesNotAuthenticate(): void
    {
        $this->session->set('admin_login_csrf_token', 'expected-token');
        $app = $this->createAppMock([
            'email' => 'admin@example.com',
            'password' => 'strong test password',
            'csrf_token' => 'wrong-token',
        ]);
        $app->expects($this->once())->method('render')->with(
            'Admin/Views/admin_connexion',
            $this->callback(static function (array $data): bool {
                return $data['error'] === 'La session du formulaire a expiré. Réessayez.'
                    && is_string($data['csrf_token']);
            })
        );

        $controller = new AdminController($app, $this->db, $this->session);
        $controller->login();

        $this->assertNull($this->session->get('admin_id'));
    }

    public function testUnauthenticatedAdminCannotOpenQueueOrValidatePayment(): void
    {
        $app = $this->createAppMock([]);
        $app->expects($this->exactly(2))->method('redirect')->with('/admin/connexion');

        $controller = new AdminController($app, $this->db, $this->session);
        $controller->payments();
        $controller->validatePayment();

        $this->assertNull($this->session->get('admin_id'));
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
