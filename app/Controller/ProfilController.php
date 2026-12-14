<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Utils\Audit;
use App\Utils\Flash;
use App\Utils\Mailer;
use App\Utils\Tokens;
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

    /** @var Mailer */
    private $mailer;

    /** @var Audit */
    private $audit;

    /** @var SimplePdo */
    private $db;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Flash $flash,
        ?Mailer $mailer = null,
        ?Audit $audit = null
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
        $this->flash = $flash;
        $root = (string) $app->get('app.project_root');
        if ($root === '') {
            $root = dirname(__DIR__, 2);
        }
        $this->mailer = $mailer ?? new Mailer(
            $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'mail.log'
        );
        $this->audit = $audit ?? new Audit($db);
        $this->db = $db;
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

        // Une nouvelle adresse reste en attente jusqu'à vérification : l'ancienne
        // adresse est conservée tant que le lien n'a pas été confirmé.
        if (!$this->isAdminSession()) {
            $profile = $this->utilisateur->profile($this->userId());
            $currentEmail = is_array($profile) ? strtolower((string) ($profile['email_utilisateur'] ?? '')) : '';
            if ($currentEmail !== '' && $email !== $currentEmail) {
                if ($this->utilisateur->emailExists($email, $this->userId())) {
                    $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
                    $this->renderProfile($errors['email'], $old, 422, $errors);
                    return;
                }

                $this->utilisateur->updateProfile($this->userId(), $name, $currentEmail, $phone);
                $token = Tokens::generate();
                $this->utilisateur->startEmailVerification(
                    $this->userId(),
                    $email,
                    Tokens::hash($token),
                    Tokens::expiry(1440)
                );
                $this->session->set('email_verified', false);
                $link = rtrim((string) $this->app->get('flight.base_url'), '/') . '/email/verifier/' . $token;
                $this->mailer->send(
                    $email,
                    'Vérifiez votre nouvelle adresse — TransNosy',
                    'Ouvrez ce lien pour confirmer votre nouvelle adresse : ' . $link . PHP_EOL
                    . 'Votre ancienne adresse reste active jusqu\'à confirmation.'
                );
                $this->audit->log($this->userId(), 'email_change_requested', 'utilisateur:' . $this->userId());
                $this->flash->set('profil_success', 'Nouvelle adresse enregistrée : confirmez-la par le lien envoyé.');
                $this->app->redirect('/profil');
                return;
            }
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
        $this->audit->log($this->userId(), 'password_changed', 'utilisateur:' . $this->userId());
        $this->flash->set('profil_success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profil');
    }

    public function updatePreferences(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->renderProfile('La session du formulaire a expiré. Veuillez réessayer.', [], 400, ['form' => 'Session expirée']);
            return;
        }

        $language = $data['langue'] ?? null;
        $language = is_string($language) && in_array($language, ['fr', 'en'], true) ? $language : 'fr';
        $notifications = ($data['notifications'] ?? null) === '1' ? 1 : 0;
        $ownerType = $this->isAdminSession() ? 'admin' : 'user';

        $this->db->runQuery(
            'INSERT INTO user_preference(owner_type, owner_id, langue, notifications, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT(owner_type, owner_id) DO UPDATE SET
               langue=excluded.langue,
               notifications=excluded.notifications,
               updated_at=excluded.updated_at',
            [$ownerType, $this->userId(), $language, $notifications, date('Y-m-d H:i:s')]
        );
        $this->session->set('preferred_language', $language);
        $this->session->set('notifications_enabled', $notifications === 1);
        $this->audit->log($this->userId(), 'preferences_updated', $ownerType.':'.$this->userId(), [
            'langue' => $language,
            'notifications' => $notifications,
        ]);
        $this->flash->set('profil_success', $language === 'fr'
            ? 'Vos préférences ont été enregistrées.'
            : 'Your preferences have been saved.');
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
        $ownerType = $admin ? 'admin' : 'user';
        $preference = $this->db->runQuery(
            'SELECT langue, notifications FROM user_preference WHERE owner_type=? AND owner_id=?',
            [$ownerType, $this->userId()]
        )->fetch();
        $language = is_array($preference) && in_array($preference['langue'], ['fr', 'en'], true)
            ? (string) $preference['langue']
            : 'fr';
        $notifications = is_array($preference) ? (int) $preference['notifications'] === 1 : true;

        $this->app->render('profil/index', [
            'profile' => $values,
            'preferences' => ['langue' => $language, 'notifications' => $notifications],
            'email_verified' => !$admin && $this->session->get('email_verified') === true,
            'pending_email' => $admin ? null : $this->utilisateur->pendingEmail($this->userId()),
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
