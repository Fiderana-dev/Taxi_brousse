<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Authentication\Controller\InscriptionController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class InscriptionControllerTest extends TestCase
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
                id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
                date_inscription DATE DEFAULT CURRENT_DATE,
                nom_utilisateur VARCHAR(100) NOT NULL,
                email_utilisateur VARCHAR(50) NOT NULL UNIQUE,
                telephone_utilisateur VARCHAR(20) NOT NULL,
                mdp_utilisateur VARCHAR(255) NOT NULL,
                status_utilisateur INTEGER DEFAULT 1,
                email_verified_at TEXT NULL,
                pending_email VARCHAR(50) NULL,
                verification_token_hash TEXT NULL,
                verification_expires_at TEXT NULL,
                reset_token_hash TEXT NULL,
                reset_expires_at TEXT NULL
            )'
        );

        $this->sessionPath = sys_get_temp_dir() . '/flight_register_test_' . bin2hex(random_bytes(8));
        $this->session = new Session([
            'test_mode' => true,
            'test_session_id' => 'inscription-controller',
            'save_path' => $this->sessionPath,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->sessionPath)) {
            rmdir($this->sessionPath);
        }
    }

    public function testRegistrationStoresHashedPasswordAndRedirectsToLogin(): void
    {
        $this->session->set('register_csrf_token', 'valid-token');
        $app = $this->createAppMock($this->validForm());
        $app->expects($this->once())->method('redirect')->with('/connexion');

        $controller = new InscriptionController($app, $this->db, $this->session);
        $controller->register();

        $row = $this->db->runQuery(
            'SELECT nom_utilisateur, email_utilisateur, telephone_utilisateur, mdp_utilisateur
             FROM utilisateur WHERE email_utilisateur = ?',
            ['nouveau@example.com']
        )->fetch(\PDO::FETCH_ASSOC);

        $this->assertIsArray($row);
        $this->assertSame('Nouveau Client', $row['nom_utilisateur']);
        $this->assertSame('nouveau@example.com', $row['email_utilisateur']);
        $this->assertSame('+261 34 00 000 00', $row['telephone_utilisateur']);
        $this->assertNotSame('motdepasse123', $row['mdp_utilisateur']);
        $this->assertTrue(password_verify('motdepasse123', $row['mdp_utilisateur']));
        $this->assertSame(
            'Votre compte a été créé. Vérifiez votre adresse e-mail (lien simulé dans app/log/mail.log) avant de réserver.',
            $this->session->get('register_success')
        );
        $this->assertNull($this->session->get('user_id'));
    }

    public function testDuplicateEmailIsRejectedWithoutAddingAnAccount(): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO utilisateur
                (nom_utilisateur, email_utilisateur, telephone_utilisateur, mdp_utilisateur)
             VALUES (?, ?, ?, ?)'
        );
        $insert->execute([
            'Compte existant',
            'nouveau@example.com',
            '123456789',
            password_hash('existing password', PASSWORD_DEFAULT),
        ]);

        $this->session->set('register_csrf_token', 'valid-token');
        $app = $this->createAppMock($this->validForm());
        $app->expects($this->once())->method('render')->with(
            'Authentication/Views/inscriptions',
            $this->callback(static function (array $data): bool {
                return $data['error'] === 'Cette adresse e-mail est déjà utilisée.';
            })
        );

        $controller = new InscriptionController($app, $this->db, $this->session);
        $controller->register();

        $count = $this->db->runQuery(
            'SELECT COUNT(*) FROM utilisateur WHERE email_utilisateur = ?',
            ['nouveau@example.com']
        )->fetchColumn();
        $this->assertSame(1, (int) $count);
    }

    public function testInvalidCsrfTokenDoesNotCreateAnAccount(): void
    {
        $this->session->set('register_csrf_token', 'expected-token');
        $form = $this->validForm();
        $form['csrf_token'] = 'wrong-token';
        $app = $this->createAppMock($form);
        $app->expects($this->once())->method('render')->with(
            'Authentication/Views/inscriptions',
            $this->callback(static function (array $data): bool {
                return $data['error'] === 'La session du formulaire a expiré. Veuillez réessayer.';
            })
        );

        $controller = new InscriptionController($app, $this->db, $this->session);
        $controller->register();

        $count = $this->db->runQuery('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
        $this->assertSame(0, (int) $count);
    }

    /**
     * @return array<string,string>
     */
    private function validForm(): array
    {
        return [
            'nom_utilisateur' => 'Nouveau Client',
            'email_utilisateur' => 'nouveau@example.com',
            'telephone_utilisateur' => '+261 34 00 000 00',
            'mdp_utilisateur' => 'motdepasse123',
            'confirmation_mdp' => 'motdepasse123',
            'csrf_token' => 'valid-token',
        ];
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
