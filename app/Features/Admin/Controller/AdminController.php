<?php

declare(strict_types=1);

namespace App\Features\Admin\Controller;

use App\Features\Admin\Model\Admin;
use App\Features\Payment\Model\Paiement;
use App\Utils\Audit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use RuntimeException;

class AdminController
{
    /** @var Engine */
    private $app;

    /** @var Admin */
    private $admin;

    /** @var Paiement */
    private $paiement;

    /** @var Session */
    private $session;

    /** @var Audit */
    private $audit;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Audit $audit = null)
    {
        $this->app = $app;
        $this->admin = new Admin($db);
        $this->paiement = new Paiement($db);
        $this->session = $session;
        $this->audit = $audit ?? new Audit($db);
    }

    public function loginPage(): void
    {
        if ($this->isAuthenticated()) {
            $this->app->redirect('/admin/paiements');
            return;
        }

        $this->renderLogin();
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $csrfToken = $data['csrf_token'] ?? null;
        if (!$this->hasValidCsrf($csrfToken)) {
            $this->renderLogin('La session du formulaire a expiré. Réessayez.', 400);
            return;
        }
        $this->session->delete('admin_login_csrf_token');

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $email = is_string($email) ? strtolower(trim($email)) : '';
        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($email) > 50
            || !is_string($password)
            || $password === ''
            || strlen($password) > 4096
        ) {
            $this->audit->log(
                null,
                'admin_login_failed',
                'admin_login',
                ['email_hash' => hash('sha256', $email)]
            );
            $this->renderLogin('Adresse e-mail ou mot de passe incorrect.', 401);
            return;
        }

        $admin = $this->admin->findByEmail($email);
        if ($admin === null || !$admin->verifyPassword($password)) {
            $this->audit->log(
                null,
                'admin_login_failed',
                'admin_login',
                ['email_hash' => hash('sha256', $email)]
            );
            $this->renderLogin('Adresse e-mail ou mot de passe incorrect.', 401);
            return;
        }

        $adminId = (int) $admin->id_admin;
        $adminName = (string) $admin->nom_admin;
        $this->session->regenerate(true);
        $this->session->delete('user_id');
        $this->session->delete('user_name');
        $this->session->set('admin_id', $adminId);
        $this->session->set('admin_name', $adminName);
        $this->audit->log(null, 'admin_login', 'admin:' . $adminId, [
            'admin_id' => $adminId,
            'admin_name' => $adminName,
        ]);
        $this->app->redirect('/admin/paiements');
    }

    public function logout(): void
    {
        if (!$this->isAuthenticated()) {
            $this->app->redirect('/admin/connexion');
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->hasValidCsrf($data['csrf_token'] ?? null, 'admin_payment_csrf_token')) {
            $this->session->set('admin_payment_error', 'Le formulaire a expiré. Réessayez.');
            $this->app->redirect('/admin/paiements');
            return;
        }

        $adminId = $this->session->get('admin_id');
        if (is_int($adminId)) {
            $this->audit->log(null, 'admin_logout', 'admin:' . $adminId, [
                'admin_id' => $adminId,
                'admin_name' => (string) $this->session->get('admin_name', ''),
            ]);
        }
        $this->session->delete('admin_id');
        $this->session->delete('admin_name');
        $this->session->delete('admin_payment_csrf_token');
        $this->session->regenerate(true);
        $this->app->redirect('/admin/connexion');
    }

    public function payments(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $error = $this->takeFlash('admin_payment_error');
        $success = $this->takeFlash('admin_payment_success');
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('admin_payment_csrf_token', $csrfToken);

        $this->app->render('Admin/Views/admin_paiements', [
            'payments' => $this->paiement->getAdminPayments(),
            'admin_name' => (string) $this->session->get('admin_name', ''),
            'csrf_token' => $csrfToken,
            'error' => $error,
            'success' => $success,
            'is_authenticated' => false,
        ]);
    }

    public function validatePayment(): void
    {
        $this->updatePayment('validatePayment', 'Paiement vérifié et réservation confirmée.');
    }

    public function refusePayment(): void
    {
        $this->updatePayment('refusePayment', 'Paiement refusé. Une nouvelle tentative est possible avant expiration.');
    }

    public function refundPayment(): void
    {
        $this->updatePayment('refundPayment', 'Paiement marqué comme remboursé. La réservation reste confirmée.');
    }

    /**
     * @param mixed $value
     */
    private function hasValidCsrf($value, string $key = 'admin_login_csrf_token'): bool
    {
        $expected = $this->session->get($key);
        return is_string($value)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $value);
    }

    private function requireAdmin(): bool
    {
        if ($this->isAuthenticated()) {
            return true;
        }

        $this->session->delete('admin_id');
        $this->session->delete('admin_name');
        $this->app->redirect('/admin/connexion');
        return false;
    }

    private function isAuthenticated(): bool
    {
        $adminId = $this->session->get('admin_id');
        if (!is_int($adminId) || $adminId < 1 || !$this->admin->isValidId($adminId)) {
            return false;
        }

        return true;
    }

    private function renderLogin(?string $error = null, int $status = 200): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('admin_login_csrf_token', $csrfToken);
        $this->app->render('Admin/Views/admin_connexion', [
            'csrf_token' => $csrfToken,
            'error' => $error,
            'is_authenticated' => false,
        ]);
    }

    private function updatePayment(string $operation, string $successMessage): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->hasValidCsrf($data['csrf_token'] ?? null, 'admin_payment_csrf_token')) {
            $this->session->set('admin_payment_error', 'Le formulaire a expiré. Réessayez.');
            $this->app->redirect('/admin/paiements');
            return;
        }

        $paymentId = $this->parseId($data['payment_id'] ?? null);
        if ($paymentId === null) {
            $this->session->set('admin_payment_error', 'L’identifiant du paiement est invalide.');
            $this->app->redirect('/admin/paiements');
            return;
        }

        try {
            if ($operation === 'validatePayment') {
                $rawAdminId = $this->session->get('admin_id');
                $actorId = is_int($rawAdminId) && $rawAdminId > 0 ? $rawAdminId : null;
                $this->paiement->validatePayment($paymentId, $actorId);
            } else {
                $this->paiement->{$operation}($paymentId);
            }
        } catch (RuntimeException $exception) {
            $this->session->set('admin_payment_error', $exception->getMessage());
            $this->app->redirect('/admin/paiements');
            return;
        }

        $rawAdmin = $this->session->get('admin_id');
        $adminId = is_int($rawAdmin) && $rawAdmin > 0 ? $rawAdmin : null;
        $this->audit->log($adminId, 'payment_' . $operation, 'paiement:' . $paymentId);
        $this->session->set('admin_payment_success', $successMessage);
        $this->app->redirect('/admin/paiements');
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
