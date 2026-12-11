<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Profil et paramètres. Le champ « rôle » n'est jamais lu dans la requête :
 * il est déterminé par la session à la connexion et ne peut pas être modifié
 * depuis ces écrans.
 */
class ProfilController
{
    /** @var Engine */
    private $app;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Flash $flash)
    {
        $this->app = $app;
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
        $this->flash = $flash;
    }

    public function index(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $this->renderProfile(null, [], 200);
    }

    public function update(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        $name = $this->stringValue($data['nom'] ?? null);
        $email = strtolower($this->stringValue($data['email'] ?? null));
        $phone = $this->stringValue($data['telephone'] ?? null);
        $old = ['nom' => $name, 'email' => $email, 'telephone' => $phone];
        $errors = [];

        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $errors['form'] = 'La session du formulaire a expiré. Veuillez réessayer.';
            $this->renderProfile($errors['form'], $old, 400, $errors);
            return;
        }
        if ($name === '' || strlen($name) > 100) {
            $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if ($email === '' || strlen($email) > 50 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (50 caractères maximum).';
        }
        if ($this->isAdminSession()) {
            if ($email !== '' && $this->utilisateur->adminEmailExists($email, $this->userId())) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        } elseif ($phone === '' || strlen($phone) > 20) {
            $errors['telephone'] = 'Le téléphone est obligatoire (20 caractères maximum).';
        }

        if ($errors !== []) {
            $this->renderProfile('Vérifiez les champs indiqués.', $old, 422, $errors);
            return;
        }

        $updated = $this->isAdminSession()
            ? $this->utilisateur->updateAdminProfile($this->userId(), $name, $email)
            : $this->utilisateur->updateProfile($this->userId(), $name, $email, $phone);
        if (!$updated) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            $this->renderProfile($errors['email'], $old, 422, $errors);
            return;
        }

        $this->session->set('user_name', $name);
        $this->flash->set('profil_success', 'Vos informations ont été mises à jour.');
        $this->app->redirect('/profil');
    }

    public function passwordForm(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $this->renderPassword(null, 200);
    }

    public function changePassword(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        $current = is_string($data['ancien_mdp'] ?? null) ? (string) $data['ancien_mdp'] : '';
        $new = is_string($data['nouveau_mdp'] ?? null) ? (string) $data['nouveau_mdp'] : '';
        $confirmation = is_string($data['confirmation_mdp'] ?? null) ? (string) $data['confirmation_mdp'] : '';
        $errors = [];

        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $errors['form'] = 'La session du formulaire a expiré. Veuillez réessayer.';
            $this->renderPassword($errors['form'], 400, $errors);
            return;
        }
        if ($current === '') {
            $errors['ancien_mdp'] = 'Saisissez votre mot de passe actuel.';
        }
        if (strlen($new) < 8 || strlen($new) > 72) {
            $errors['nouveau_mdp'] = 'Le nouveau mot de passe doit contenir entre 8 et 72 caractères.';
        }
        if (!hash_equals($new, $confirmation)) {
            $errors['confirmation_mdp'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->renderPassword('Vérifiez les champs indiqués.', 422, $errors);
            return;
        }

        $changed = $this->isAdminSession()
            ? $this->utilisateur->changeAdminPassword($this->userId(), $current, $new)
            : $this->utilisateur->changePassword($this->userId(), $current, $new);
        if (!$changed) {
            $errors['ancien_mdp'] = 'Votre mot de passe actuel est incorrect.';
            $this->renderPassword($errors['ancien_mdp'], 422, $errors);
            return;
        }

        $this->session->regenerate(true);
        $this->flash->set('profil_success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profil');
    }

    /**
     * @param array<string,string> $errors
     * @param array<string,string> $old
     */
    private function renderProfile(?string $error, array $old, int $status, array $errors = []): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $admin = $this->isAdminSession();
        $profile = $admin
            ? $this->utilisateur->adminProfile($this->userId())
            : $this->utilisateur->profile($this->userId());
        $values = [
            'nom' => $old['nom'] ?? ($admin ? (string) ($profile['nom_admin'] ?? '') : (string) ($profile['nom_utilisateur'] ?? '')),
            'email' => $old['email'] ?? ($admin ? (string) ($profile['email_admin'] ?? '') : (string) ($profile['email_utilisateur'] ?? '')),
            'telephone' => $old['telephone'] ?? ($admin ? '' : (string) ($profile['telephone_utilisateur'] ?? '')),
        ];

        $this->app->render('profil/index', [
            'profile' => $values,
            'is_admin' => $admin,
            'role' => $this->sessionRole(),
            'error' => $error,
            'errors' => $errors,
            'success' => $this->flash->get('profil_success'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mon profil'],
            ],
        ]);
    }

    /** @param array<string,string> $errors */
    private function renderPassword(?string $error, int $status, array $errors = []): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->app->render('profil/mot-de-passe', [
            'error' => $error,
            'errors' => $errors,
            'success' => $this->flash->get('profil_success'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mon profil', 'url' => '/profil'],
                ['label' => 'Mot de passe'],
            ],
        ]);
    }

    private function csrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('profil_csrf_token', $token);
        return $token;
    }

    /** @param mixed $token */
    private function validCsrf($token): bool
    {
        $expected = $this->session->get('profil_csrf_token');
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    /** @param mixed $value */
    private function stringValue($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function isAuthenticated(): bool
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) && $userId > 0;
    }

    private function userId(): int
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) ? $userId : 0;
    }

    private function sessionRole(): string
    {
        $role = $this->session->get('role');
        return is_string($role) ? $role : 'user';
    }

    private function isAdminSession(): bool
    {
        return in_array($this->sessionRole(), ['admin', 'gestionnaire'], true);
    }
}
