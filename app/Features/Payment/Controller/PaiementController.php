<?php

declare(strict_types=1);

namespace App\Features\Payment\Controller;

use App\Features\Payment\Model\Paiement;
use App\Features\Authentication\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use RuntimeException;

class PaiementController
{
    /** @var Engine */
    private $app;

    /** @var Paiement */
    private $paiement;

    /** @var Utilisateur */
    private $utilisateur;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->paiement = new Paiement($db);
        $this->utilisateur = new Utilisateur($db);
        $this->session = $session;
    }

    public function index(): void
    {
        $userId = $this->authenticatedUserId();
        if ($userId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $reservationId = $this->parseId($this->app->request()->query['reservation_id'] ?? null);
        $checkout = $reservationId === null
            ? null
            : $this->paiement->getCheckout($reservationId, $userId);
        $error = $this->takeFlash('payment_error');
        $success = $this->takeFlash('payment_success');
        if ($checkout === null && $error === null) {
            $error = 'Réservation introuvable pour ce compte.';
        }

        $csrfToken = null;
        if ($checkout !== null && $checkout['can_submit']) {
            $csrfToken = bin2hex(random_bytes(32));
            $this->session->set('payment_csrf_token', $csrfToken);
        }

        $this->app->render('Payment/Views/paiement', [
            'checkout' => $checkout,
            'csrf_token' => $csrfToken,
            'error' => $error,
            'success' => $success,
            'is_authenticated' => true,
        ]);
    }

    public function submit(): void
    {
        $userId = $this->authenticatedUserId();
        if ($userId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $data = $this->app->request()->data;
        $csrfToken = $data['csrf_token'] ?? null;
        $expectedToken = $this->session->get('payment_csrf_token');
        if (
            !is_string($csrfToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $csrfToken)
        ) {
            $this->session->set('payment_error', 'Le formulaire a expiré. Réessayez.');
            $this->redirectToReservation($data['reservation_id'] ?? null);
            return;
        }
        $this->session->delete('payment_csrf_token');

        $reservationId = $this->parseId($data['reservation_id'] ?? null);
        $reference = $data['reference_paiement'] ?? null;
        if ($reservationId === null || !is_string($reference)) {
            $this->session->set('payment_error', 'Les informations de paiement sont invalides.');
            $this->redirectToReservation($reservationId);
            return;
        }

        try {
            $paymentId = $this->paiement->startOrangeMoneyPayment(
                $reservationId,
                $userId,
                $reference
            );
        } catch (RuntimeException $exception) {
            $this->session->set('payment_error', $exception->getMessage());
            $this->redirectToReservation($reservationId);
            return;
        }

        $this->session->set(
            'payment_success',
            'Référence enregistrée. Un administrateur vérifiera le paiement avant de confirmer la réservation.'
        );
        $this->redirectToReservation($reservationId, $paymentId);
    }

    private function authenticatedUserId(): ?int
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) || $userId < 1 || !$this->utilisateur->isActiveId($userId)) {
            $this->session->delete('user_id');
            $this->session->delete('user_name');
            return null;
        }

        return $userId;
    }

    /**
     * @param mixed $value
     */
    private function parseId($value): ?int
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
     * @param mixed $value
     */
    private function redirectToReservation($value, ?int $paymentId = null): void
    {
        $reservationId = $this->parseId($value);
        $url = '/paiement';
        $query = [];
        if ($reservationId !== null) {
            $query['reservation_id'] = $reservationId;
        }
        if ($paymentId !== null) {
            $query['payment_id'] = $paymentId;
        }
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        $this->app->redirect($url);
    }

    private function takeFlash(string $key): ?string
    {
        $value = $this->session->get($key);
        if (is_string($value)) {
            $this->session->delete($key);
            return $value;
        }

        return null;
    }
}
