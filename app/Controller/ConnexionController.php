<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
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

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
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
            $this->renderForm('Adresse e-mail ou mot de passe incorrect.', 401);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user->id_utilisateur);
        $this->session->set('user_name', (string) $user->nom_utilisateur);
        $this->app->redirect('/');
    }

    private function renderForm(?string $error = null, int $status = 200, ?string $success = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('login_csrf_token', $csrfToken);

        $this->app->render('connexion', [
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
