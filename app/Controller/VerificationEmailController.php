<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Utils\Audit;
use App\Utils\Flash;
use App\Utils\Mailer;
use App\Utils\RateLimiter;
use App\Utils\Tokens;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Vérification de l'adresse e-mail.
 *
 * Règle retenue : connexion et consultation autorisées, réservation et paiement
 * bloqués tant que email_verified_at est vide (voir EmailVerifiedMiddleware).
 */
final class VerificationEmailController
{
    private const VERIFY_MINUTES = 1440;
    private const CSRF_KEY = 'verification_csrf_token';

    /** @var Engine */
    private $app;
    /** @var Utilisateur */
    private $utilisateur;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;
    /** @var Flash */
    private $flash;
    /** @var Mailer */
    private $mailer;
    /** @var Audit */
    private $audit;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Flash $flash,
        Mailer $mailer,
        Audit $audit
    ) {
        $this->app = $app;
        $this->utilisateur = new Utilisateur($db);
        $this->db = $db;
        $this->session = $session;
        $this->flash = $flash;
        $this->mailer = $mailer;
        $this->audit = $audit;
    }

    public function index(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $id = $this->userId();
        $this->renderPage($this->utilisateur->isVerified($id));
    }

    public function resend(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        $expected = $this->session->get(self::CSRF_KEY);
        $provided = $data['csrf_token'] ?? null;
        if (
            !is_string($provided) || !is_string($expected)
            || $expected === '' || !hash_equals($expected, $provided)
        ) {
            $this->app->response()->status(400);
            $this->renderPage($this->utilisateur->isVerified($this->userId()), 'La session du formulaire a expiré.');
            return;
        }

        $id = $this->userId();
        $email = $this->utilisateur->verificationEmail($id);
        if ($email !== '' && RateLimiter::allow($this->db, 'verification_attempt', $email)) {
            $this->sendLink($id, $email);
        }

        $this->flash->set('verification_success', 'Si un compte correspond, un nouveau lien a été envoyé.');
        $this->app->redirect('/verification-email');
    }

    /** @param string $token Jeton brut de l'URL */
    public function verify(string $token): void
    {
        if (!Tokens::validFormat($token)) {
            $this->flash->set('verification_error', 'Ce lien de vérification est invalide.');
            $this->app->redirect('/verification-email');
            return;
        }

        $user = $this->utilisateur->findByVerificationHash(Tokens::hash($token));
        if ($user === null) {
            $this->flash->set('verification_error', 'Ce lien a expiré ou a déjà été utilisé. Demandez-en un nouveau.');
            $this->app->redirect('/verification-email');
            return;
        }

        $id = (int) $user->id_utilisateur;
        $this->utilisateur->completeVerification($id);
        $this->session->set('email_verified', true);
        $this->session->set('user_email', $this->utilisateur->verificationEmail($id));
        $this->audit->log($id, 'email_verified', 'utilisateur:' . $id);
        $this->flash->set('verification_success', 'Votre adresse e-mail est vérifiée. Vous pouvez réserver.');
        $this->app->redirect('/profil');
    }

    private function sendLink(int $id, string $email): void
    {
        $token = Tokens::generate();
        $this->utilisateur->startEmailVerification(
            $id,
            $email,
            Tokens::hash($token),
            Tokens::expiry(self::VERIFY_MINUTES)
        );
        $link = rtrim((string) $this->app->get('flight.base_url'), '/') . '/email/verifier/' . $token;
        $this->mailer->send(
            $email,
            'Vérifiez votre adresse e-mail — TransNosy',
            'Ouvrez ce lien pour vérifier votre adresse : ' . $link . PHP_EOL
            . 'Ce lien expire dans 24 heures et ne peut être utilisé qu\'une fois.'
        );
        $this->audit->log($id, 'verification_resent', 'utilisateur:' . $id);
    }

    private function renderPage(bool $verified, ?string $error = null): void
    {
        $csrf = bin2hex(random_bytes(32));
        $this->session->set(self::CSRF_KEY, $csrf);

        $this->app->render('verification-email', [
            'verified' => $verified,
            'email' => $this->utilisateur->verificationEmail($this->userId()),
            'csrf_token' => $csrf,
            'error' => $error,
            'success' => $this->flash->get('verification_success'),
            'flash_error' => $this->flash->get('verification_error'),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Vérification de l\'e-mail'],
            ],
        ]);
    }

    private function isAuthenticated(): bool
    {
        $id = $this->session->get('user_id');
        return is_int($id) && $id > 0;
    }

    private function userId(): int
    {
        $id = $this->session->get('user_id');
        return is_int($id) ? $id : 0;
    }
}
