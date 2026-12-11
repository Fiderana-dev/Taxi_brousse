<?php

declare(strict_types=1);

namespace App\Features\Destination\Controller;

use App\Features\Trips\Model\Trajet;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class DestinationController
{
    /** @var Engine */
    private $app;

    /** @var Trajet */
    private $trajets;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->trajets = new Trajet($db);
        $this->session = $session;
    }

    public function index(): void
    {
        $departures = $this->trajets->departureCities();
        $query = $this->app->request()->query;

        $rawDeparture = $query['depart'];
        $requestedDeparture = is_string($rawDeparture) ? trim($rawDeparture) : '';
        $departure = in_array($requestedDeparture, $departures, true)
            ? $requestedDeparture
            : ($departures[0] ?? '');

        $rawSearch = $query['q'];
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawSort = $query['tri'];
        $sort = is_string($rawSort) && in_array($rawSort, ['proches', 'moins-cheres', 'az'], true)
            ? $rawSort
            : 'proches';

        $destinationRows = [];
        $departureRegion = '';
        foreach ($this->trajets->listWithDetails() as $trajet) {
            if (Trajet::cityName((string) $trajet['gare_depart']) !== $departure) {
                continue;
            }

            $city = Trajet::cityName((string) $trajet['gare_arrivee']);
            if ($search !== '' && stripos($city, $search) === false) {
                continue;
            }

            if ($departureRegion === '') {
                $departureRegion = Trajet::regionName((string) $trajet['gare_depart']);
            }

            $fare = $trajet['tarif_actuel'];
            $destinationRows[] = [
                'city' => $city,
                'region' => Trajet::regionName((string) $trajet['gare_arrivee']),
                'distance' => (int) $trajet['distance'],
                'fare' => is_numeric($fare) ? (float) $fare : null,
            ];
        }

        $destinations = $this->sortDestinations($destinationRows, $sort);

        $this->app->render('Destination/Views/destinations', [
            'departures' => $departures,
            'departure' => $departure,
            'departure_region' => $departureRegion,
            'search' => $search,
            'sort' => $sort,
            'destinations' => $destinations,
            'is_authenticated' => is_int($this->session->get('user_id'))
                && $this->session->get('user_id') > 0,
        ]);
    }

    /**
     * @param array<int,array{city:string,region:string,distance:int,fare:?float}> $destinations
     * @return array<int,array{city:string,region:string,distance:int,fare:?float}>
     */
    private function sortDestinations(array $destinations, string $sort): array
    {
        /**
         * @param array{city:string,region:string,distance:int,fare:?float} $a
         * @param array{city:string,region:string,distance:int,fare:?float} $b
         */
        $compare = static function (array $a, array $b) use ($sort): int {
            if ($sort === 'az') {
                return strcasecmp($a['city'], $b['city']);
            }

            if ($sort === 'moins-cheres') {
                if ($a['fare'] === null || $b['fare'] === null) {
                    return ($a['fare'] === null ? 1 : 0) <=> ($b['fare'] === null ? 1 : 0);
                }

                return ($a['fare'] <=> $b['fare']) ?: ($a['distance'] <=> $b['distance']);
            }

            return ($a['distance'] <=> $b['distance']) ?: strcasecmp($a['city'], $b['city']);
        };

        usort($destinations, $compare);

        return $destinations;
    }
}
