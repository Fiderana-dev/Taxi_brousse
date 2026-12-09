<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Trajet;
use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ReservationController
{
    /** @var Engine */
    private $app;

    /** @var Trajet */
    private $trajet;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->trajet = new Trajet($db);
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
    }

    public function index(): void
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) || $userId < 1 || !$this->utilisateur->isActiveId($userId)) {
            $this->session->delete('user_id');
            $this->session->delete('user_name');
            $this->app->redirect('/connexion');
            return;
        }

        $regions = $this->trajet->getDepartureRegions();
        $query = $this->app->request()->query;
        $rawDepartureRegion = $query['region'];
        $rawDestinationRegion = $query['destination_region'];
        $error = null;

        $departureRegion = is_string($rawDepartureRegion) ? trim($rawDepartureRegion) : '';
        if ($departureRegion !== '' && !in_array($departureRegion, $regions, true)) {
            $departureRegion = '';
            $error = 'La région de départ sélectionnée est invalide.';
        }

        $destinationRegions = $departureRegion === ''
            ? []
            : $this->trajet->getDestinationRegions($departureRegion);
        $destinationRegion = is_string($rawDestinationRegion)
            ? trim($rawDestinationRegion)
            : '';

        if ($destinationRegion !== '' && !in_array($destinationRegion, $destinationRegions, true)) {
            $destinationRegion = '';
            $error = 'Aucun trajet disponible vers cette province depuis la région choisie.';
        }

        $stationPairs = $departureRegion !== '' && $destinationRegion !== ''
            ? $this->trajet->getStationPairs($departureRegion, $destinationRegion)
            : [];

        $this->app->render('reservation', [
            'is_authenticated' => true,
            'regions' => $regions,
            'destination_regions' => $destinationRegions,
            'departure_region' => $departureRegion,
            'destination_region' => $destinationRegion,
            'station_pairs' => $stationPairs,
            'error' => $error,
        ]);
    }
}
