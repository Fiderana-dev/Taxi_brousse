<?php

declare(strict_types=1);

namespace App\Features\Home\Controller;

use flight\Engine;
use flight\Session;

class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function index(): void
    {
        $this->app->render('Home/Views/welcome', [
            'is_authenticated' => is_int($this->session->get('user_id'))
                && $this->session->get('user_id') > 0,
        ]);
    }
}
