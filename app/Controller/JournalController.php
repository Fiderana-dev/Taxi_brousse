<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Audit;
use flight\Engine;
use flight\Session;

/** Consultation du journal des actions sensibles (administration). */
final class JournalController
{
    /** @var Engine */
    private $app;
    /** @var Audit */
    private $audit;
    /** @var Session */
    private $session;

    public function __construct(Engine $app, Audit $audit, Session $session)
    {
        $this->app = $app;
        $this->audit = $audit;
        $this->session = $session;
    }

    public function index(): void
    {
        $role = $this->session->get('role');
        $id = $this->session->get('user_id');
        $isManager = is_string($role)
            && in_array($role, ['admin', 'gestionnaire'], true)
            && is_int($id) && $id > 0;

        if (!$isManager) {
            $this->app->redirect('/admin/connexion');
            return;
        }

        $this->app->render('admin/journal', [
            'actions' => $this->audit->latest(100),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Journal des actions'],
            ],
        ]);
    }
}
