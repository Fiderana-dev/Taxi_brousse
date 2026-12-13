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
 * Mot de passe oublié : demande + réinitialisation à usage unique.
 *
 * Le message est identique que le compte existe ou non ; le lien est écrit
 * dans app/log/mail.log (envoi simulé, aucun SMTP configuré).
 */
final class MotDePasseOublieController
{
    private const RESET_MINUTES = 30;
    private const CSRF_KEY = 'reset_request_csrf_token';
    private const CSRF_RESET_KEY = 'reset_new_password_csrf_token';
    private const GENERIC_MESSAGE = 'Si cette adresse correspond à un compte, un lien de réinitialisation a été envoyé.';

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
        $this->renderRequest(null);
    }

    public function request(): void
    {
        $data = $this->app->request()->data;
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if (!$this->validCsrf($data['csrf_token'] ?? null, self::CSRF_KEY)) {
            $this->app->response()->status(400);
            $this->renderRequest('La session du formulaire a expiré. Veuillez réessayer.', $email);
            return;
        }
        $this->session->delete(self::CSRF_KEY);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 50) {
            $this->app->response()->status(422);
            $this->renderRequest('Saisissez une adresse e-mail valide.', $email);
            return;
        }

        // La limite s'applique aussi aux adresses inconnues : pas d'indice sur l'existence.
        $allowed = RateLimiter::allow($this->db, 'password_reset_attempt', $email);
        if ($allowed) {
            $user = $this->utilisateur->findByEmail($email, false);
            if ($user !== null) {
                $token = Tokens::generate();
                $this->utilisateur->startPasswordReset(
                    $email,
                    Tokens::hash($token),
                    Tokens::expiry(self::RESET_MINUTES)
                );
                $link = rtrim((string) $this->app->get('flight.base_url'), '/')
                    . '/mot-de-passe-reinitialiser/' . $token;
                $this->mailer->send(
                    $email,
                    'Réinitialisation du mot de passe — TransNosy',
                    'Ouvrez ce lien pour choisir un nouveau mot de passe : ' . $link . PHP_EOL
                    . 'Ce lien expire dans ' . self::RESET_MINUTES . ' minutes et ne peut servir qu\'une fois.'
                );
                $this->audit->log(
                    (int) $user->id_utilisateur,
                    'password_reset_requested',
                    'utilisateur:' . (int) $user->id_utilisateur
                );
            }
        }

        $this->flash->set('reset_success', self::GENERIC_MESSAGE);
        $this->app->redirect('/mot-de-passe-oublie');
    }

    /** @param string $token Jeton brut issu de l'URL */
    public function resetForm(string $token): void
    {
        if (!Tokens::validFormat($token)) {
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $this->renderReset($token, null);
    }

    /** @param string $token Jeton brut issu de l'URL */
    public function reset(string $token): void
    {
        $data = $this->app->request()->data;
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['confirmation'] ?? '');

        if (!Tokens::validFormat($token)) {
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        if (!$this->validCsrf($data['csrf_token'] ?? null, self::CSRF_RESET_KEY)) {
            $this->app->response()->status(400);
            $this->renderReset($token, 'La session du formulaire a expiré. Veuillez réessayer.');
            return;
        }
        $this->session->delete(self::CSRF_RESET_KEY);

        if (strlen($password) < 8 || strlen($password) > 72 || !hash_equals($password, $confirmation)) {
            $this->app->response()->status(422);
            $this->renderReset($token, 'Le mot de passe doit contenir 8 à 72 caractères et être confirmé à l\'identique.');
            return;
        }

        // Le jeton est haché en base : on ne stocke jamais le jeton brut.
        $user = $this->utilisateur->findByResetHash(Tokens::hash($token));
        if ($user === null) {
            $this->app->response()->status(400);
            $this->renderReset($token, 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
            return;
        }

        $id = (int) $user->id_utilisateur;
        $this->utilisateur->savePasswordHash($id, (string) password_hash($password, PASSWORD_DEFAULT));
        $this->utilisateur->clearResetToken($id);
        $this->session->regenerate(true);
        $this->audit->log($id, 'password_reset_completed', 'utilisateur:' . $id);

        $this->flash->set('login_success', 'Votre mot de passe a été réinitialisé. Connectez-vous.');
        $this->app->redirect('/connexion');
    }

    private function renderRequest(?string $error, string $email = ''): void
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set(self::CSRF_KEY, $token);

        $this->app->render('mot-de-passe-oublie', [
            'csrf_token' => $token,
            'email' => $email,
            'error' => $error,
            'success' => $this->flash->get('reset_success'),
            'is_authenticated' => false,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mot de passe oublié'],
            ],
        ]);
    }

    private function renderReset(string $token, ?string $error): void
    {
        $csrf = bin2hex(random_bytes(32));
        $this->session->set(self::CSRF_RESET_KEY, $csrf);

        $this->app->render('mot-de-passe-reinitialiser', [
            'token' => $token,
            'csrf_token' => $csrf,
            'error' => $error,
            'is_authenticated' => false,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mot de passe oublié', 'url' => '/mot-de-passe-oublie'],
                ['label' => 'Nouveau mot de passe'],
            ],
        ]);
    }

    /** @param mixed $provided */
    private function validCsrf($provided, string $key): bool
    {
        $expected = $this->session->get($key);
        return is_string($provided) && is_string($expected) && $expected !== '' && hash_equals($expected, $provided);
    }
}
