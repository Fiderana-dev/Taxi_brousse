<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Trajet;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TrajetController
{
    private Engine $app;
    private Trajet $trajets;
    private Session $session;
    private Flash $flashService;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Flash $flash = null)
    {
        $this->app = $app;
        $this->trajets = new Trajet($db);
        $this->session = $session;
        $this->flashService = $flash ?? new Flash($session);
    }

    public function index(): void
    {
        $archives = $this->app->request()->query['archives'] ?? null;
        $showArchived = is_string($archives) && $archives === '1';
        $this->app->render('admin/trajets/index', [
            'trajets' => $this->trajets->listWithDetails($showArchived),
            'archives' => $showArchived,
            'success' => $this->flash('trajets_success'),
            'error' => $this->flash('trajets_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Trajets'],
            ],
        ]);
    }

    public function create(): void
    {
        $this->renderForm('admin/trajets/create', null, [], 200);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $old = [
            'depart' => $this->stringValue($data['depart'] ?? null),
            'arrivee' => $this->stringValue($data['arrivee'] ?? null),
            'distance' => $this->stringValue($data['distance'] ?? null),
            'tarif' => $this->stringValue($data['tarif'] ?? null),
        ];
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->renderForm('admin/trajets/create', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }

        $depart = filter_var($old['depart'], FILTER_VALIDATE_INT);
        $arrivee = filter_var($old['arrivee'], FILTER_VALIDATE_INT);
        $distance = filter_var($old['distance'], FILTER_VALIDATE_INT);
        $tarif = filter_var($old['tarif'], FILTER_VALIDATE_FLOAT);

        if ($depart === false || $arrivee === false || $depart === $arrivee) {
            $this->renderForm('admin/trajets/create', 'Choisissez deux gares différentes.', $old, 422);
            return;
        }
        if ($distance === false || $distance <= 0) {
            $this->renderForm('admin/trajets/create', 'La distance doit être un nombre entier positif.', $old, 422);
            return;
        }
        if ($tarif === false || $tarif <= 0) {
            $this->renderForm('admin/trajets/create', 'Le tarif doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->trajets->routeExists((int) $depart, (int) $arrivee)) {
            $this->renderForm('admin/trajets/create', 'Ce trajet existe déjà.', $old, 422);
            return;
        }

        $this->session->delete('admin_trajets_csrf');
        $id = $this->trajets->createRoute((int) $depart, (int) $arrivee, (int) $distance, (float) $tarif);
        $this->session->set('trajets_success', 'Trajet créé avec succès.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /** @param mixed $params */
    public function show($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $details = $this->trajets->details($id, true);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $csrf = $this->csrfToken();
        $this->app->render('admin/trajets/show', [
            'trajet' => $details,
            'tarifs' => $this->trajets->fareHistory($id),
            'departs' => $this->trajets->departures($id),
            'error' => $this->flash('trajets_error'),
            'success' => $this->flash('trajets_success'),
            'is_authenticated' => true,
            'csrf_token' => $csrf,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Trajets', 'url' => '/admin/trajets'],
                ['label' => 'Trajet n° ' . $id],
            ],
        ]);
    }

    /** @param mixed $params */
    public function edit($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $details = $this->trajets->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $this->renderForm('admin/trajets/edit', null, [
            'id' => $id,
            'depart' => (string) $details['id_gare_routier_depart'],
            'arrivee' => (string) $details['id_gare_routier_destinateur'],
            'distance' => (string) $details['distance'],
            'tarif' => '',
        ], 200);
    }

    /** @param mixed $params */
    public function update($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $details = $this->trajets->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $data = $this->app->request()->data;
        $old = [
            'id' => (string) $id,
            'depart' => $this->stringValue($data['depart'] ?? null),
            'arrivee' => $this->stringValue($data['arrivee'] ?? null),
            'distance' => $this->stringValue($data['distance'] ?? null),
            'tarif' => $this->stringValue($data['tarif'] ?? null),
        ];
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->renderForm('admin/trajets/edit', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $depart = filter_var($old['depart'], FILTER_VALIDATE_INT);
        $arrivee = filter_var($old['arrivee'], FILTER_VALIDATE_INT);
        $distance = filter_var($old['distance'], FILTER_VALIDATE_INT);
        $rawFare = trim($old['tarif']);

        if ($depart === false || $arrivee === false || $depart === $arrivee) {
            $this->renderForm('admin/trajets/edit', 'Choisissez deux gares différentes.', $old, 422);
            return;
        }
        if ($distance === false || $distance <= 0) {
            $this->renderForm('admin/trajets/edit', 'La distance doit être un nombre entier positif.', $old, 422);
            return;
        }
        if ($this->trajets->routeExists((int) $depart, (int) $arrivee, $id)) {
            $this->renderForm('admin/trajets/edit', 'Ce trajet existe déjà.', $old, 422);
            return;
        }

        $fare = null;
        if ($rawFare !== '') {
            $validatedFare = filter_var($rawFare, FILTER_VALIDATE_FLOAT);
            if ($validatedFare === false || $validatedFare <= 0) {
                $this->renderForm('admin/trajets/edit', 'Le nouveau tarif doit être strictement positif.', $old, 422);
                return;
            }
            $fare = (float) $validatedFare;
        }

        $this->session->delete('admin_trajets_csrf');
        $this->trajets->updateRoute($id, (int) $depart, (int) $arrivee, (int) $distance, $fare);
        $this->session->set('trajets_success', 'Trajet modifié avec succès.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /**
     * Suppression normale : archivage logique, les départs et réservations restent intacts.
     *
     * @param mixed $params
     */
    public function destroy($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $this->session->delete('admin_trajets_csrf');
        if (!$this->trajets->softDelete($id)) {
            $this->session->set('trajets_error', 'Ce trajet est déjà archivé ou introuvable.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $this->session->set('trajets_success', 'Trajet archivé. Il n’apparaît plus dans les listes ni dans le catalogue.');
        $this->app->redirect('/admin/trajets');
    }

    /** @param mixed $params */
    public function restore($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets?archives=1');
            return;
        }
        $this->trajets->restore($id);
        $this->session->set('trajets_success', 'Trajet restauré.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /**
     * Suppression définitive réservée à l'administrateur (route déjà protégée
     * par AdminAuthMiddleware) : blocage si des données liées existent encore.
     *
     * @param mixed $params
     */
    public function destroyPermanently($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $details = $this->trajets->details($id, true);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $dependencies = $this->trajets->deletionDependencies($id);
        if ($dependencies['departures'] > 0 || $dependencies['reservations'] > 0 || $dependencies['payments'] > 0) {
            $this->session->set('trajets_error', 'Suppression définitive impossible : ce trajet possède ' . $dependencies['departures']
                . ' départ(s), ' . $dependencies['reservations'] . ' réservation(s) et ' . $dependencies['payments'] . ' paiement(s). Archivez-le plutôt.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $this->session->delete('admin_trajets_csrf');
        $this->trajets->deleteRoute($id);
        $this->session->set('trajets_success', 'Trajet supprimé définitivement.');
        $this->app->redirect('/admin/trajets');
    }

    /** @param array<string,string|int> $old */
    private function renderForm(string $view, ?string $error, array $old, int $status): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        $csrf = $this->csrfToken();
        $this->app->render($view, [
            'error' => $error,
            'old' => $old,
            'gares' => $this->trajets->stations(),
            'csrf_token' => $csrf,
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Trajets', 'url' => '/admin/trajets'],
                ['label' => isset($old['id']) && (int) $old['id'] > 0 ? 'Modifier' : 'Nouveau trajet'],
            ],
        ]);
    }

    private function csrfToken(): string
    {
        $csrf = bin2hex(random_bytes(32));
        $this->session->set('admin_trajets_csrf', $csrf);
        return $csrf;
    }

    private function validCsrf(mixed $token, string $key): bool
    {
        $expected = $this->session->get($key);
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function flash(string $key): ?string
    {
        return $this->flashService->get($key);
    }
}
