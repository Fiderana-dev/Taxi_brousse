<?php

declare(strict_types=1);

namespace App\Features\Admin\Middleware;

use flight\Engine;
use flight\Session;

class AdminAuthMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $role = $this->session->get('role');
        if ($role !== 'admin' && $role !== 'gestionnaire') {
            $this->app->redirect('/connexion');
        }
    }
}
