<?php

declare(strict_types=1);

namespace App\Features\Home\Controller;

use App\Utils\Flash;
use flight\Engine;
use flight\Session;

class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    public function __construct(Engine $app, Session $session, ?Flash $flash = null)
    {
        $this->app = $app;
        $this->session = $session;
        $this->flash = $flash ?? new Flash($session);
    }

    public function index(): void
    {
        $this->app->render('Home/Views/welcome', [
            'is_authenticated' => is_int($this->session->get('user_id'))
                && $this->session->get('user_id') > 0,
            'flash_success' => $this->flash->get('deconnexion_success'),
        ]);
    }
}
