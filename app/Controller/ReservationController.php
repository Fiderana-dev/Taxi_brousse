<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Reservation;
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

    /** @var Reservation */
    private $reservation;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->trajet = new Trajet($db);
        $this->reservation = new Reservation($db);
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
        $rawDepartureRegion = $query['region'] ?? null;
        $rawDestinationRegion = $query['destination_region'] ?? null;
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

        $rawRouteId = $query['trajet_id'] ?? null;
        $parsedRouteId = $this->parseOptionalId($rawRouteId);
        $routeId = $parsedRouteId ?? 0;
        if ($parsedRouteId === null && $rawRouteId !== null && $rawRouteId !== '') {
            $error = 'Le trajet sélectionné est invalide.';
        }
        $selectedRoute = null;
        foreach ($stationPairs as $stationPair) {
            if ($stationPair['id'] === $routeId) {
                $selectedRoute = $stationPair;
                break;
            }
        }
        if ($routeId > 0 && $selectedRoute === null) {
            $error = 'Le trajet sélectionné ne correspond pas aux régions choisies.';
            $routeId = 0;
        }

        $availableDates = $routeId > 0
            ? $this->trajet->getAvailableDepartureDates($routeId)
            : [];
        $rawDepartureDate = $query['date_depart'] ?? null;
        $departureDate = is_string($rawDepartureDate) ? trim($rawDepartureDate) : '';
        if ($departureDate !== '' && !in_array($departureDate, $availableDates, true)) {
            $departureDate = '';
            $error = 'Aucun départ disponible à cette date pour le trajet choisi.';
        }

        $departures = $routeId > 0 && $departureDate !== ''
            ? $this->trajet->getAvailableDepartures($routeId, $departureDate)
            : [];

        $rawDepartureId = $query['depart_id'] ?? null;
        $parsedDepartureId = $this->parseOptionalId($rawDepartureId);
        $departureId = $parsedDepartureId ?? 0;
        if ($parsedDepartureId === null && $rawDepartureId !== null && $rawDepartureId !== '') {
            $error = 'Le départ sélectionné est invalide.';
        }
        $selectedDeparture = null;
        if ($departureId > 0) {
            foreach ($departures as $departure) {
                if ($departure['id'] === $departureId) {
                    $selectedDeparture = $departure;
                    break;
                }
            }

            if ($selectedDeparture === null) {
                $error = 'Le départ sélectionné est inexistant ou indisponible.';
            }
        }

        $seatSelection = $selectedDeparture !== null
            ? $this->reservation->getSeatSelection($routeId, $departureId, $departureDate)
            : null;
        if ($selectedDeparture !== null && $seatSelection === null) {
            $selectedDeparture = null;
            $error = 'Ce départ n’est plus disponible.';
        }

        $rawReservationId = $query['reservation_id'] ?? null;
        $parsedReservationId = $this->parseOptionalId($rawReservationId);
        $reservationConfirmation = $parsedReservationId !== null
            ? $this->reservation->getOwnedReservation($parsedReservationId, $userId)
            : null;
        if (
            $rawReservationId !== null
            && $rawReservationId !== ''
            && $reservationConfirmation === null
        ) {
            $error = 'La réservation demandée est introuvable.';
        }

        $seatError = $this->session->get('reservation_error');
        if (is_string($seatError)) {
            $this->session->delete('reservation_error');
        } else {
            $seatError = null;
        }

        $csrfToken = null;
        if ($seatSelection !== null) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('seat_selection_csrf_token', $csrfToken);
        }

        $this->app->render('reservation', [
            'is_authenticated' => true,
            'regions' => $regions,
            'destination_regions' => $destinationRegions,
            'departure_region' => $departureRegion,
            'destination_region' => $destinationRegion,
            'station_pairs' => $stationPairs,
            'route_id' => $routeId,
            'selected_route' => $selectedRoute,
            'available_dates' => $availableDates,
            'departure_date' => $departureDate,
            'departure_id' => $departureId,
            'departures' => $departures,
            'selected_departure' => $selectedDeparture,
            'seat_selection' => $seatSelection,
            'csrf_token' => $csrfToken,
            'seat_error' => $seatError,
            'reservation_confirmation' => $reservationConfirmation,
            'error' => $error,
        ]);
    }

    public function selectSeats(): void
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) || $userId < 1 || !$this->utilisateur->isActiveId($userId)) {
            $this->session->delete('user_id');
            $this->session->delete('user_name');
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        $csrfToken = $data['csrf_token'] ?? null;
        $expectedToken = $this->session->get('seat_selection_csrf_token');
        if (
            !is_string($csrfToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $csrfToken)
        ) {
            $this->session->set('reservation_error', 'Le formulaire a expiré. Réessayez.');
            $this->redirectToSeatSelection($data);
            return;
        }
        $this->session->delete('seat_selection_csrf_token');

        $routeId = $this->parseOptionalId($data['trajet_id'] ?? null);
        $departureId = $this->parseOptionalId($data['depart_id'] ?? null);
        $date = $data['date_depart'] ?? null;
        $seatValues = $data['places'] ?? null;
        if (
            $routeId === null
            || $departureId === null
            || !is_string($date)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1
            || !is_array($seatValues)
        ) {
            $this->session->set('reservation_error', 'La sélection du trajet ou des places est invalide.');
            $this->redirectToSeatSelection($data);
            return;
        }

        $seatIds = [];
        foreach ($seatValues as $seatValue) {
            $seatId = $this->parseOptionalId($seatValue);
            if ($seatId === null) {
                $this->session->set('reservation_error', 'La sélection des places est invalide.');
                $this->redirectToSeatSelection($data);
                return;
            }
            $seatIds[] = $seatId;
        }

        try {
            $reservation = $this->reservation->createPendingReservation(
                $userId,
                $routeId,
                $departureId,
                $date,
                $seatIds
            );
        } catch (\RuntimeException $exception) {
            $this->session->set('reservation_error', $exception->getMessage());
            $this->redirectToSeatSelection($data);
            return;
        }

        $this->redirectToSeatSelection($data, $reservation['id']);
    }

    /**
     * @param mixed $value
     */
    private function parseOptionalId($value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (!is_string($value) || $value === '' || !ctype_digit($value)) {
            return null;
        }

        $id = (int) $value;
        return $id > 0 ? $id : null;
    }

    /**
     * @param mixed $data
     */
    private function redirectToSeatSelection($data, ?int $reservationId = null): void
    {
        $query = [];
        if (is_array($data) || $data instanceof \ArrayAccess) {
            foreach (['region', 'destination_region', 'date_depart'] as $key) {
                $value = $data[$key] ?? null;
                if (is_string($value)) {
                    $query[$key] = $value;
                }
            }
            foreach (['trajet_id', 'depart_id'] as $key) {
                $id = $this->parseOptionalId($data[$key] ?? null);
                if ($id !== null) {
                    $query[$key] = $id;
                }
            }
        }
        if ($reservationId !== null) {
            $query['reservation_id'] = $reservationId;
        }

        $url = '/reservation';
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        $this->app->redirect($url);
    }
}
