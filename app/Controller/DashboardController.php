<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Reservation;
use flight\database\SimplePdo;
use flight\Engine;

/** Tableau de bord : indicateurs du jour, chiffre d'affaires et évolution. */
class DashboardController
{
    /** @var Engine */
    private $app;

    /** @var Reservation */
    private $reservations;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->reservations = new Reservation($db);
    }

    public function index(): void
    {
        $rawPeriod = $this->app->request()->query['periode'] ?? null;
        $period = is_string($rawPeriod) && in_array($rawPeriod, ['jour', '7j', '30j'], true)
            ? $rawPeriod
            : '7j';

        $this->app->render('admin/dashboard', [
            'period' => $period,
            'periods' => ['jour' => "Aujourd'hui", '7j' => '7 jours', '30j' => '30 jours'],
            'stats' => $this->reservations->stats($period),
            'alerts' => $this->reservations->alerts(),
            'series' => $this->reservations->dailySeries($period),
            'ca_global' => $this->reservations->sumConfirmed(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Tableau de bord'],
            ],
        ]);
    }
}
