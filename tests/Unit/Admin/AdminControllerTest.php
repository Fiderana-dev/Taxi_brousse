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
