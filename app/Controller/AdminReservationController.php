<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Reservation;
use App\Utils\Audit;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/** Suivi des réservations par le gestionnaire : filtres, statuts, suppression. */
class AdminReservationController
{
    /** @var Engine */
    private $app;

    /** @var Reservation */
    private $reservations;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    /** @var Audit */
    private $audit;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Flash $flash,
        ?Audit $audit = null
    ) {
        $this->app = $app;
        $this->reservations = new Reservation($db);
        $this->session = $session;
        $this->flash = $flash;
        $this->audit = $audit ?? new Audit($db);
    }

    private function actorId(): ?int
    {
        $id = $this->session->get('user_id');
        return is_int($id) && $id > 0 ? $id : null;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $status = $this->stringValue($query['statut'] ?? null);
        if (!in_array($status, $this->reservations->statuses(), true)) {
            $status = '';
        }
        $date = $this->stringValue($query['date'] ?? null);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = '';
        }
        $client = $this->stringValue($query['client'] ?? null);
        if (strlen($client) > 80) {
            $client = substr($client, 0, 80);
        }
        $rawSort = $query['tri'] ?? null;
        $sort = is_string($rawSort) && in_array($rawSort, ['recent', 'ancien', 'montant', 'statut'], true)
            ? $rawSort
            : 'recent';
        $rawAlert = $query['alerte'] ?? null;
        $alert = is_string($rawAlert) && in_array($rawAlert, ['stock-bas', 'en-retard'], true)
            ? $rawAlert
            : '';

        $rows = $this->reservations->listAll($status, $date, $sort, $client, $alert);
        $total = 0.0;
        foreach ($rows as $row) {
            if ($row['statut_reservation'] === 'confirmée') {
                $total += (float) $row['montant_reservation'];
            }
        }

        $this->app->render('admin/reservations/index', [
            'reservations' => $rows,
            'statuts' => $this->reservations->statuses(),
            'statut' => $status,
            'date' => $date,
            'client' => $client,
            'alerte' => $alert,
            'sort' => $sort,
            'total_confirme' => $total,
            'ca_global' => $this->reservations->sumConfirmed(),
            'success' => $this->flash->get('admin_reservations_success'),
            'error' => $this->flash->get('admin_reservations_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Réservations'],
            ],
        ]);
    }

    /** @param mixed $params */
    public function show($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        $reservation = $id !== null ? $this->reservations->detail($id) : null;
        if ($reservation === null) {
            $this->app->halt(404, 'Réservation introuvable');
            return;
        }

        $this->app->render('admin/reservations/show', [
            'reservation' => $reservation,
            'status_history' => $this->reservations->statusHistory((int) $reservation['id_reservation']),
            'success' => $this->flash->get('admin_reservations_success'),
            'error' => $this->flash->get('admin_reservations_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Réservations', 'url' => '/admin/reservations'],
                ['label' => 'Réservation n° ' . (int) $reservation['id_reservation']],
            ],
        ]);
    }

    /** @param mixed $params */
    public function confirm($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validAction()) {
            $this->fail('Action refusée : formulaire expiré.', '/admin/reservations');
            return;
        }
        if (!$this->reservations->confirm($id, $this->actorId())) {
            $this->fail('Seules les réservations en attente peuvent être confirmées.', '/admin/reservations/' . $id);
            return;
        }
        $this->audit->log($this->actorId(), 'reservation_confirmed', 'reservation:' . $id);
        $this->reservations->syncTotals($id);
        $this->flash->set('admin_reservations_success', 'Réservation confirmée. Le total a été recalculé.');
        $this->app->redirect('/admin/reservations/' . $id);
    }

    /** @param mixed $params */
    public function cancel($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validAction()) {
            $this->fail('Action refusée : formulaire expiré.', '/admin/reservations');
            return;
        }
        if (!$this->reservations->cancel($id)) {
            $this->fail('Cette réservation ne peut pas être annulée.', '/admin/reservations/' . $id);
            return;
        }
        $this->reservations->syncTotals($id);
        $this->audit->log($this->actorId(), 'reservation_cancelled', 'reservation:' . $id);
        $this->flash->set('admin_reservations_success', 'Réservation annulée par le gestionnaire.');
        $this->app->redirect('/admin/reservations/' . $id);
    }

    /**
     * Suppression normale : la ligne est marquée deleted_at, les lignes restent.
     *
     * @param mixed $params
     */
    public function softDelete($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validAction()) {
            $this->fail('Action refusée : formulaire expiré.', '/admin/reservations');
            return;
        }
        if (!$this->reservations->softDelete($id)) {
            $this->fail('Réservation introuvable.', '/admin/reservations');
            return;
        }
        $this->audit->log($this->actorId(), 'reservation_soft_deleted', 'reservation:' . $id);
        $this->flash->set('admin_reservations_success', 'Réservation archivée (suppression logique).');
        $this->app->redirect('/admin/reservations');
    }

    /** @param mixed $params */
    public function restore($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validAction()) {
            $this->fail('Action refusée : formulaire expiré.', '/admin/reservations');
            return;
        }
        if (!$this->reservations->restore($id)) {
            $this->fail('Réservation introuvable ou déjà restaurée.', '/admin/reservations');
            return;
        }
        $this->audit->log($this->actorId(), 'reservation_restored', 'reservation:' . $id);
        $this->flash->set('admin_reservations_success', 'Réservation restaurée. Les données liées restent inchangées.');
        $this->app->redirect('/admin/reservations/' . $id);
    }

    /** @param mixed $params */
    public function destroyPermanently($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validAction()) {
            $this->fail('Action refusée : formulaire expiré.', '/admin/reservations');
            return;
        }
        if (!$this->reservations->hardDelete($id)) {
            $this->fail('Réservation introuvable.', '/admin/reservations');
            return;
        }
        $this->audit->log($this->actorId(), 'reservation_hard_deleted', 'reservation:' . $id);
        $this->flash->set('admin_reservations_success', 'Réservation supprimée définitivement avec ses lignes et paiements.');
        $this->app->redirect('/admin/reservations');
    }

    private function fail(string $message, string $url): void
    {
        $this->flash->set('admin_reservations_error', $message);
        $this->app->redirect($url);
    }

    private function validAction(): bool
    {
        $data = $this->app->request()->data;
        $token = $data['csrf_token'] ?? null;
        $expected = $this->session->get('admin_reservations_csrf');

        return is_string($token)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $token);
    }

    private function csrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('admin_reservations_csrf', $token);
        return $token;
    }

    /** @param mixed $value */
    private function stringValue($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /** @param mixed $value */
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
}
