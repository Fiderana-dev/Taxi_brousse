<?php

declare(strict_types=1);

namespace App\Features\Authentication\Controller;

use App\Features\Authentication\Model\Utilisateur;
use App\Utils\Mailer;
use App\Utils\Tokens;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class InscriptionController
{
    /** @var Engine */
    private $app;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    /** @var Mailer */
    private $mailer;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        ?Mailer $mailer = null
    ) {
        $this->app = $app;
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
        $root = (string) $app->get('app.project_root');
        if ($root === '') {
            $root = dirname(__DIR__, 4);
        }
        $this->mailer = $mailer ?? new Mailer($root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
            . 'log' . DIRECTORY_SEPARATOR . 'mail.log');
    }

    public function index(): void
    {
        if ($this->isAuthenticated()) {
            $this->app->redirect('/');
            return;
        }

        $this->renderForm();
    }

    public function register(): void
    {
        $data = $this->app->request()->data;
        $rawName = $data['nom_utilisateur'];
        $rawEmail = $data['email_utilisateur'];
        $rawPhone = $data['telephone_utilisateur'];
        $password = $data['mdp_utilisateur'];
        $confirmation = $data['confirmation_mdp'];
        $csrfToken = $data['csrf_token'];
        $expectedToken = $this->session->get('register_csrf_token');

        $name = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
        $phone = is_string($rawPhone) ? trim($rawPhone) : '';
        $old = [
            'nom_utilisateur' => $name,
            'email_utilisateur' => $email,
            'telephone_utilisateur' => $phone,
        ];

        if (
            !is_string($csrfToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $csrfToken)
        ) {
            $this->renderForm('La session du formulaire a expiré. Veuillez réessayer.', 400, $old);
            return;
        }

        $this->session->delete('register_csrf_token');

        if ($name === '' || strlen($name) > 100) {
            $this->renderForm('Le nom est obligatoire et ne doit pas dépasser 100 caractères.', 422, $old);
            return;
        }

        if (
            $email === ''
            || strlen($email) > 50
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $this->renderForm('Veuillez saisir une adresse e-mail valide.', 422, $old);
            return;
        }

        if ($phone === '' || strlen($phone) > 20) {
            $this->renderForm('Le téléphone est obligatoire et ne doit pas dépasser 20 caractères.', 422, $old);
            return;
        }

        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            $this->renderForm('Le mot de passe doit contenir entre 8 et 72 caractères.', 422, $old);
            return;
        }

        if (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
            $this->renderForm('Les mots de passe ne correspondent pas.', 422, $old);
            return;
        }

        if ($this->utilisateur->findByEmail($email, false) !== null) {
            $this->renderForm('Cette adresse e-mail est déjà utilisée.', 422, $old);
            return;
        }

        if (!$this->utilisateur->createAccount($name, $email, $phone, $password)) {
            $this->renderForm('Cette adresse e-mail est déjà utilisée.', 422, $old);
            return;
        }

        // Lien de vérification à usage unique, valable 24 h, stocké haché.
        $token = Tokens::generate();
        $this->utilisateur->startEmailVerification(
            (int) $this->utilisateur->id_utilisateur,
            $email,
            Tokens::hash($token),
            Tokens::expiry(1440)
        );
        $link = rtrim((string) $this->app->get('flight.base_url'), '/') . '/email/verifier/' . $token;
        $this->mailer->send(
            $email,
            'Vérifiez votre adresse e-mail — TransNosy',
            'Ouvrez ce lien pour vérifier votre adresse : ' . $link . PHP_EOL
            . 'Ce lien expire dans 24 heures et ne peut être utilisé qu\'une fois.'
        );

        $this->session->set(
            'register_success',
            'Votre compte a été créé. Vérifiez votre adresse e-mail (lien simulé dans app/log/mail.log) avant de réserver.'
        );
        $this->app->redirect('/connexion');
    }

    /**
     * @param array<string,string> $old
     */
    private function renderForm(?string $error = null, int $status = 200, array $old = []): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('register_csrf_token', $csrfToken);

        $this->app->render('Authentication/Views/inscriptions', [
            'csrf_token' => $csrfToken,
            'error' => $error,
            'old' => $old,
            'is_authenticated' => $this->isAuthenticated(),
        ]);
    }

    private function isAuthenticated(): bool
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) && $userId > 0;
    }
}
