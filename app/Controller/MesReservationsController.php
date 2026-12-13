<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Reservation;
use App\Model\Utilisateur;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Espace client : liste, détail, annulation et suppression logique des
 * réservations (les « commandes » du projet). Un client ne voit que les siennes.
 */
class MesReservationsController
{
    /** @var Engine */
    private $app;

    /** @var Reservation */
    private $reservations;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Flash $flash)
    {
        $this->app = $app;
        $this->reservations = new Reservation($db);
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
        $this->flash = $flash;
    }

    public function index(): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return;
        }

        $query = $this->app->request()->query;
        $status = $this->stringValue($query['statut'] ?? null);
        if (!in_array($status, $this->reservations->statuses(), true)) {
            $status = '';
        }
        $date = $this->stringValue($query['date'] ?? null);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = '';
        }
        $rawSort = $query['tri'] ?? null;
        $sort = is_string($rawSort) && in_array($rawSort, ['recent', 'ancien', 'montant', 'statut'], true)
            ? $rawSort
            : 'recent';

        $rows = $this->reservations->listForUser($userId, $status, $date, $sort);
        $total = 0.0;
        foreach ($rows as $row) {
            if ($row['statut_reservation'] === 'confirmée') {
                $total += (float) $row['montant_reservation'];
            }
        }

        $this->app->render('reservations/index', [
            'reservations' => $rows,
            'statuts' => $this->reservations->statuses(),
            'statut' => $status,
            'date' => $date,
            'sort' => $sort,
            'total_confirme' => $total,
            'success' => $this->flash->get('reservations_success'),
            'error' => $this->flash->get('reservations_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mes réservations'],
            ],
        ]);
    }

    /** @param mixed $params */

    public function show($params): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return;
        }

        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        $reservation = $id !== null ? $this->reservations->detail($id, $userId) : null;
        if ($reservation === null) {
            $this->app->halt(404, 'Réservation introuvable');
            return;
        }

        $this->app->render('reservations/show', [
            'reservation' => $reservation,
            'status_history' => $this->reservations->statusHistory((int) $reservation['id_reservation']),
            'success' => $this->flash->get('reservations_success'),
            'error' => $this->flash->get('reservations_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Mes réservations', 'url' => '/mes-reservations'],
                ['label' => 'Réservation n° ' . (int) $reservation['id_reservation']],
            ],
        ]);
    }

    /**
     * Annulation client : seules ses propres réservations en attente ou
     * confirmées peuvent être annulées ; les lignes restent en place et le
     * total est recalculé depuis celles-ci.
     *
     * @param mixed $params
     */
    public function cancel($params): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return;
        }
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validCsrf($this->postToken(), 'mes_reservations_csrf')) {
            $this->flash->set('reservations_error', 'Action refusée : formulaire expiré ou réservation invalide.');
            $this->app->redirect('/mes-reservations');
            return;
        }

        if (!$this->reservations->cancel($id, $userId)) {
            $this->flash->set('reservations_error', 'Cette réservation ne peut plus être annulée.');
            $this->app->redirect('/mes-reservations/' . $id);
            return;
        }
        $this->reservations->syncTotals($id);
        $this->flash->set('reservations_success', 'Réservation annulée. Les places sont de nouveau disponibles.');
        $this->app->redirect('/mes-reservations/' . $id);
    }

    /**
     * Suppression normale (logique) par le client : la ligne est conservée
     * avec deleted_at, les données liées restent intactes.
     *
     * @param mixed $params
     */
    public function softDelete($params): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return;
        }
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        if ($id === null || !$this->validCsrf($this->postToken(), 'mes_reservations_csrf')) {
            $this->flash->set('reservations_error', 'Action refusée : formulaire expiré ou réservation invalide.');
            $this->app->redirect('/mes-reservations');
            return;
        }

        $reservation = $this->reservations->detail($id, $userId);
        if ($reservation === null || !in_array($reservation['statut_reservation'], ['annulée', 'expirée'], true)) {
            $this->flash->set('reservations_error', 'Seules les réservations annulées ou expirées peuvent être retirées de votre liste.');
            $this->app->redirect('/mes-reservations/' . $id);
            return;
        }

        $this->reservations->softDelete($id, $userId);
        $this->flash->set('reservations_success', 'Réservation retirée de votre liste.');
        $this->app->redirect('/mes-reservations');
    }

    private function currentUserId(): ?int
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) || $userId < 1 || !$this->utilisateur->isActiveId($userId)) {
            $this->session->delete('user_id');
            $this->session->delete('user_name');
            $this->session->delete('role');
            $this->app->redirect('/connexion');
            return null;
        }

        return $userId;
    }

    private function csrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('mes_reservations_csrf', $token);
        return $token;
    }

    /** @return mixed */
    private function postToken()
    {
        $data = $this->app->request()->data;
        return $data['csrf_token'] ?? null;
    }

    /** @param mixed $token */
    private function validCsrf($token, string $key): bool
    {
        $expected = $this->session->get($key);
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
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
