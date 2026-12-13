<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\MotDePasseOublieController;
use App\Controller\VerificationEmailController;
use App\Middleware\EmailVerifiedMiddleware;
use App\Model\Reservation;
use App\Model\Utilisateur;
use App\Utils\Audit;
use App\Utils\Flash;
use App\Utils\Mailer;
use App\Utils\RateLimiter;
use App\Utils\Tokens;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/** Niveau 3, partie 1 : sécurité des comptes et traçabilité. */
class Level3SecurityTest extends TestCase
{
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;
    /** @var string */
    private $sessionPath;
    /** @var string */
    private $mailLog;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        Fixtures::load($this->db);

        $this->sessionPath = sys_get_temp_dir() . '/level3_session_' . bin2hex(random_bytes(6));
        mkdir($this->sessionPath, 0700, true);
        $this->session = new Session([
            'test_mode' => true,
            'save_path' => $this->sessionPath,
        ]);

        $this->mailLog = sys_get_temp_dir() . '/level3_mail_' . bin2hex(random_bytes(6)) . '.log';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->sessionPath . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        if (is_dir($this->sessionPath)) {
            rmdir($this->sessionPath);
        }
        if (is_file($this->mailLog)) {
            unlink($this->mailLog);
        }

        parent::tearDown();
    }

    public function testTokensAreHashedFormatCheckedAndExpire(): void
    {
        $token = Tokens::generate();
        $this->assertTrue(Tokens::validFormat($token));
        $this->assertNotSame($token, Tokens::hash($token));
        $this->assertSame(hash('sha256', $token), Tokens::hash($token));
        $this->assertFalse(Tokens::validFormat('short'));
        $this->assertTrue(Tokens::isExpired(Tokens::expiry(-5)));
        $this->assertFalse(Tokens::isExpired(Tokens::expiry(30)));
        $this->assertTrue(Tokens::isExpired(null));
    }

    public function testRateLimiterAllowsThreeRequestsPerHour(): void
    {
        $this->assertTrue(RateLimiter::allow($this->db, 'password_reset_attempt', 'clienta@example.com'));
        $this->assertTrue(RateLimiter::allow($this->db, 'password_reset_attempt', 'clienta@example.com'));
        $this->assertTrue(RateLimiter::allow($this->db, 'password_reset_attempt', 'clienta@example.com'));
        $this->assertFalse(RateLimiter::allow($this->db, 'password_reset_attempt', 'clienta@example.com'));
    }

    public function testResetRequestStoresOnlyHashAndLogsLinkForExistingAccount(): void
    {
        $this->session->set('reset_request_csrf_token', 'jeton');
        $app = $this->createApp(['email' => 'clienta@example.com', 'csrf_token' => 'jeton']);
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $this->controllerWithApp($app)->request();

        $row = $this->db->runQuery(
            'SELECT reset_token_hash, reset_expires_at FROM utilisateur WHERE id_utilisateur = 1'
        )->fetch();
        $this->assertIsArray($row);
        $this->assertIsString($row['reset_token_hash']);
        $log = (string) file_get_contents($this->mailLog);
        $this->assertStringContainsString('/mot-de-passe-reinitialiser/', $log);
        preg_match('#/mot-de-passe-reinitialiser/([a-f0-9]{64})#', $log, $matches);
        $resetToken = $matches[1] ?? '';
        $this->assertNotSame('', $resetToken);
        $this->assertSame($row['reset_token_hash'], Tokens::hash($resetToken));
    }

    public function testResetIsSingleUseAndRejectsExpiredTokens(): void
    {
        $token = Tokens::generate();
        $this->db->runQuery(
            'UPDATE utilisateur SET reset_token_hash = ?, reset_expires_at = ? WHERE id_utilisateur = 1',
            [Tokens::hash($token), Tokens::expiry(30)]
        );
        $this->session->set('reset_new_password_csrf_token', 'jeton');

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'password' => 'nouveauMotDePasse',
            'confirmation' => 'nouveauMotDePasse',
        ]);
        $app->expects($this->once())->method('redirect')->with('/connexion');
        $this->controllerWithApp($app)->reset($token);

        $row = $this->db->runQuery(
            'SELECT mdp_utilisateur, reset_token_hash FROM utilisateur WHERE id_utilisateur = 1'
        )->fetch();
        $this->assertIsArray($row);
        $this->assertTrue(password_verify('nouveauMotDePasse', (string) $row['mdp_utilisateur']));
        $this->assertNull($row['reset_token_hash']);

        $second = $this->createApp([
            'csrf_token' => 'jeton',
            'password' => 'encoreUnMotDePasse',
            'confirmation' => 'encoreUnMotDePasse',
        ]);
        $second->expects($this->once())->method('render')->with(
            'mot-de-passe-reinitialiser',
            $this->callback(static function (array $data): bool {
                return isset($data['error']) && is_string($data['error']);
            })
        );
        $this->controllerWithApp($second)->reset($token);
    }

    public function testEmailVerificationMovesPendingAddressAndIsSingleUse(): void
    {
        $token = Tokens::generate();
        $this->db->runQuery(
            'UPDATE utilisateur SET pending_email = ?, verification_token_hash = ?, verification_expires_at = ?
             WHERE id_utilisateur = 1',
            ['nouveau@example.com', Tokens::hash($token), Tokens::expiry(1440)]
        );

        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/profil');
        $this->verificationController($app)->verify($token);

        $row = $this->db->runQuery(
            'SELECT email_utilisateur, pending_email, email_verified_at FROM utilisateur WHERE id_utilisateur = 1'
        )->fetch();
        $this->assertIsArray($row);
        $this->assertSame('nouveau@example.com', $row['email_utilisateur']);
        $this->assertNull($row['pending_email']);
        $this->assertNotNull($row['email_verified_at']);
        $this->assertTrue($this->session->get('email_verified'));

        $again = $this->createApp();
        $again->expects($this->once())->method('redirect')->with('/verification-email');
        $this->verificationController($again)->verify($token);
    }

    public function testUnverifiedClientIsBlockedByMiddleware(): void
    {
        $this->session->set('user_id', 1);
        $this->session->set('role', 'user');
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/verification-email');
        $app->expects($this->once())->method('halt')->with(303);

        (new EmailVerifiedMiddleware($app, $this->session, new Flash($this->session)))->before([]);
    }

    public function testVerifiedClientAndGuestsPassMiddleware(): void
    {
        $app = $this->createApp();
        $app->expects($this->never())->method('redirect');
        $middleware = new EmailVerifiedMiddleware($app, $this->session, new Flash($this->session));
        $middleware->before([]);

        $this->session->set('user_id', 1);
        $this->session->set('role', 'user');
        $this->session->set('email_verified', true);
        $middleware->before([]);
    }

    public function testAuditJournalAndReservationStatusHistoryAreRecorded(): void
    {
        $audit = new Audit($this->db);
        $audit->log(1, 'test_action', 'ressource:1', ['cle' => 'valeur']);
        $rows = $audit->latest(10);
        $this->assertCount(1, $rows);
        $this->assertSame('test_action', $rows[0]['action']);

        $reservations = new Reservation($this->db);
        $this->assertTrue($reservations->cancel(2, 1));
        $history = $reservations->statusHistory(2);
        $this->assertCount(1, $history);
        $this->assertSame('en attente', $history[0]['ancien_statut']);
        $this->assertSame('annulée', $history[0]['nouveau_statut']);
    }

    private function controllerWithApp(Engine $app): MotDePasseOublieController
    {
        return new MotDePasseOublieController(
            $app,
            $this->db,
            $this->session,
            new Flash($this->session),
            new Mailer($this->mailLog),
            new Audit($this->db)
        );
    }

    private function verificationController(Engine $app): VerificationEmailController
    {
        return new VerificationEmailController(
            $app,
            $this->db,
            $this->session,
            new Flash($this->session),
            new Mailer($this->mailLog),
            new Audit($this->db)
        );
    }

    /**
     * @param array<string,string> $data
     * @return Engine&MockObject
     */
    private function createApp(array $data = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render', 'redirect', 'halt', 'response'])
            ->getMock();
        $requestObject = (object) [
            'method' => 'POST',
            'query' => new Collection([]),
            'data' => new Collection($data),
        ];
        $app->method('request')->willReturn($requestObject);
        $app->method('response')->willReturn(new Response());
        $app->method('get')->willReturn('/');

        return $app;
    }
}
