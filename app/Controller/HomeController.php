<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

class HomeController
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->render('welcome');
    }
}
