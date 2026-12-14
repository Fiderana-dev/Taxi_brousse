<?php

declare(strict_types=1);

namespace App\Features\Authentication\Controller;

use App\Features\Authentication\Model\Utilisateur;
use App\Utils\Audit;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ConnexionController
{
    /** @var Engine */
    private $app;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    /** @var SimplePdo */
    private $db;

    /** @var Audit */
    private $audit;

    /** @var Flash */
    private $flash;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        ?Flash $flash = null,
        ?Audit $audit = null
    ) {
        $this->app = $app;
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
        $this->db = $db;
        $this->flash = $flash ?? new Flash($session);
        $this->audit = $audit ?? new Audit($db);
    }

    public function index(): void
    {
        if ($this->isAuthenticated()) {
            $this->app->redirect('/');
            return;
        }

        $success = $this->session->get('register_success');
        if (is_string($success)) {
            $this->session->delete('register_success');
        } else {
            $success = $this->session->get('login_success');
            if (is_string($success)) {
                $this->session->delete('login_success');
            }
        }

        $this->renderForm(null, 200, is_string($success) ? $success : null);
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = $data['email'];
        $password = $data['password'];
        $csrfToken = $data['csrf_token'];
        $expectedToken = $this->session->get('login_csrf_token');

        if (is_string($email)) {
            $email = strtolower(trim($email));
        }

        if (
            !is_string($csrfToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $csrfToken)
        ) {
            $this->renderForm('La session du formulaire a expiré. Veuillez réessayer.', 400);
            return;
        }

        $this->session->delete('login_csrf_token');

        if (
            !is_string($email)
            || !is_string($password)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($email) > 50
            || $password === ''
            || strlen($password) > 4096
        ) {
            $this->renderForm('Adresse e-mail ou mot de passe incorrect.', 401);
            return;
        }

        $user = $this->utilisateur->findByEmail($email);
        if ($user === null || !$user->verifyPassword($password)) {
            $admin = $this->db->runQuery(
                'SELECT id_admin, nom_admin, email_admin, mdp_admin
                 FROM admin WHERE lower(email_admin) = ? LIMIT 1',
                [$email]
            )->fetch();

            if (is_array($admin) && is_string($admin['mdp_admin'])
                && password_verify($password, (string) $admin['mdp_admin'])) {
                $this->session->regenerate(true);
                $this->session->set('user_id', (int) $admin['id_admin']);
                $this->session->set('user_name', (string) $admin['nom_admin']);
                $this->session->set('role', (int) $admin['id_admin'] === 2 ? 'gestionnaire' : 'admin');
                $this->session->set('email_verified', true);
                $this->audit->log((int) $admin['id_admin'], 'admin_login', 'admin:' . (int) $admin['id_admin']);
                $this->app->redirect('/admin/trajets');
                return;
            }

            $this->audit->log(null, 'login_failed', 'email', ['email_hash' => hash('sha256', $email)]);
            $this->renderForm('Adresse e-mail ou mot de passe incorrect.', 401);
            return;
        }

        $verified = $user->email_verified_at !== null && $user->email_verified_at !== '';
        $this->session->regenerate(true);
        $this->session->delete('admin_id');
        $this->session->delete('admin_name');
        $this->session->set('user_id', (int) $user->id_utilisateur);
        $this->session->set('user_name', (string) $user->nom_utilisateur);
        $this->session->set('role', 'user');
        $this->session->set('email_verified', $verified);
        $this->audit->log((int) $user->id_utilisateur, 'login', 'utilisateur:' . (int) $user->id_utilisateur);
        $this->app->redirect('/');
    }

    public function logout(): void
    {
        $data = $this->app->request()->data;
        $token = $data['csrf_token'] ?? null;
        $expected = $this->session->get('logout_csrf_token');

        if (
            !is_string($token)
            || !is_string($expected)
            || $expected === ''
            || !hash_equals($expected, $token)
        ) {
            $this->app->redirect('/');
            return;
        }

        $rawUserId = $this->session->get('user_id');
        $userId = is_int($rawUserId) && $rawUserId > 0 ? $rawUserId : null;

        foreach (['user_id', 'user_name', 'role', 'email_verified', 'logout_csrf_token'] as $key) {
            $this->session->delete($key);
        }

        $this->audit->log($userId, 'logout', 'session');
        $this->session->regenerate(true);
        $this->flash->set('deconnexion_success', 'Vous êtes déconnecté. À bientôt !');
        $this->app->redirect('/');
    }

    private function renderForm(?string $error = null, int $status = 200, ?string $success = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('login_csrf_token', $csrfToken);

        $this->app->render('Authentication/Views/connexion', [
            'csrf_token' => $csrfToken,
            'error' => $error,
            'success' => $success,
            'is_authenticated' => $this->isAuthenticated(),
        ]);
    }

    private function isAuthenticated(): bool
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) && $userId > 0;
    }
}
