<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Flash;
use flight\Engine;
use flight\Session;

/**
 * Bloque réservation et paiement tant que l'e-mail n'est pas vérifié.
 * La consultation du catalogue et du profil reste libre.
 */
final class EmailVerifiedMiddleware
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;
    /** @var Flash */
    private $flash;

    public function __construct(Engine $app, Session $session, Flash $flash)
    {
        $this->app = $app;
        $this->session = $session;
        $this->flash = $flash;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $id = $this->session->get('user_id');
        if (!is_int($id) || $id < 1) {
            return; // Les contrôleurs gèrent déjà les invités.
        }

        $role = $this->session->get('role');
        if (is_string($role) && in_array($role, ['admin', 'gestionnaire'], true)) {
            return;
        }

        if ($this->session->get('email_verified') === true) {
            return;
        }

        $this->flash->set(
            'verification_error',
            'Vérifiez votre adresse e-mail avant de réserver ou de payer.'
        );
        $this->app->redirect('/verification-email');
        $this->app->halt(303);
    }
}
