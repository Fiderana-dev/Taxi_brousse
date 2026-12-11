<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Messages « one-shot » stockés en session : affichés une seule fois après une
 * redirection, puis effacés. Évite de dupliquer get()+delete() dans chaque
 * contrôleur et garantit un retour utilisateur après chaque action.
 */
final class Flash
{
    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function set(string $key, string $message): void
    {
        $this->session->set($key, $message);
    }

    /** Lit puis consomme le message. */
    public function get(string $key): ?string
    {
        $message = $this->peek($key);
        if ($message !== null) {
            $this->session->delete($key);
        }

        return $message;
    }

    /** Lit sans consommer (utile pour réafficher après une validation échouée). */
    public function peek(string $key): ?string
    {
        $message = $this->session->get($key);
        return is_string($message) && $message !== '' ? $message : null;
    }
}
