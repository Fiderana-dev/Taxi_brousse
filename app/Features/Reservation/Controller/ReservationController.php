<?php

declare(strict_types=1);

namespace App\Features\Reservation\Controller;

use App\Features\Reservation\Model\Reservation;
use App\Features\Trips\Model\Trajet;
use App\Features\Authentication\Model\Utilisateur;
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

        $stations = $this->trajet->getStations();
        $stationsById = [];
        foreach ($stations as $station) {
            $stationsById[$station['id']] = $station;
        }

        $query = $this->app->request()->query;
        $error = null;

        $rawDepartureStationId = $query['gare_depart_id'] ?? null;
        $parsedDepartureStationId = $this->parseOptionalId($rawDepartureStationId);
        $departureStationId = $parsedDepartureStationId ?? 0;
        if (
            $parsedDepartureStationId === null
            && $rawDepartureStationId !== null
            && $rawDepartureStationId !== ''
        ) {
            $error = 'La gare de départ sélectionnée est invalide.';
        }

        $departureStation = $stationsById[$departureStationId] ?? null;
        if ($departureStationId > 0 && $departureStation === null) {
            $departureStationId = 0;
            $error = 'La gare de départ sélectionnée est invalide.';
        }

        $destinationStations = $departureStationId > 0
            ? $this->trajet->getDestinationStations($departureStationId)
            : [];
        $rawDestinationStationId = $query['gare_destination_id'] ?? null;
        $parsedDestinationStationId = $this->parseOptionalId($rawDestinationStationId);
        $destinationStationId = $parsedDestinationStationId ?? 0;
        if (
            $parsedDestinationStationId === null
            && $rawDestinationStationId !== null
            && $rawDestinationStationId !== ''
        ) {
            $error = 'La gare de destination sélectionnée est invalide.';
        }

        $selectedRoute = null;
        if ($destinationStationId > 0) {
            foreach ($destinationStations as $destinationStation) {
                if ($destinationStation['id'] === $destinationStationId) {
                    $selectedRoute = $this->trajet->getRouteBetweenStations(
                        $departureStationId,
                        $destinationStationId
                    );
                    break;
                }
            }
        }
        if ($destinationStationId > 0 && $selectedRoute === null) {
            $destinationStationId = 0;
            $error = 'Aucun trajet disponible entre les gares sélectionnées.';
        }
        $routeId = $selectedRoute['id'] ?? 0;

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

        $this->app->render('Reservation/Views/reservation', [
            'is_authenticated' => true,
            'stations' => $stations,
            'departure_station_id' => $departureStationId,
            'destination_stations' => $destinationStations,
            'destination_station_id' => $destinationStationId,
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
        $departureStationId = $this->parseOptionalId($data['gare_depart_id'] ?? null);
        $destinationStationId = $this->parseOptionalId($data['gare_destination_id'] ?? null);
        $selectedRoute = $departureStationId !== null && $destinationStationId !== null
            ? $this->trajet->getRouteBetweenStations($departureStationId, $destinationStationId)
            : null;
        $date = $data['date_depart'] ?? null;
        $seatValues = $data['places'] ?? null;
        if (
            $routeId === null
            || $selectedRoute === null
            || $selectedRoute['id'] !== $routeId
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
            foreach (['date_depart'] as $key) {
                $value = $data[$key] ?? null;
                if (is_string($value)) {
                    $query[$key] = $value;
                }
            }
            foreach (['gare_depart_id', 'gare_destination_id', 'trajet_id', 'depart_id'] as $key) {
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
