<?php

declare(strict_types=1);

namespace App\Features\Trips\Controller;

use App\Features\Trips\Model\Trajet;
use App\Utils\Audit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TrajetController
{
    private Engine $app;
    private Trajet $trajets;
    private Session $session;
    private Audit $audit;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Audit $audit = null)
    {
        $this->app = $app;
        $this->trajets = new Trajet($db);
        $this->session = $session;
        $this->audit = $audit ?? new Audit($db);
    }

    public function index(): void
    {
        $this->app->render('Trips/Views/trajets_index', [
            'trajets' => $this->trajets->listWithDetails(),
            'success' => $this->flash('trajets_success'),
            'is_authenticated' => true,
        ]);
    }

    public function create(): void
    {
        $this->renderForm('Trips/Views/trajets_create', null, [], 200);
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
            $this->renderForm('Trips/Views/trajets_create', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }

        $depart = filter_var($old['depart'], FILTER_VALIDATE_INT);
        $arrivee = filter_var($old['arrivee'], FILTER_VALIDATE_INT);
        $distance = filter_var($old['distance'], FILTER_VALIDATE_INT);
        $tarif = filter_var($old['tarif'], FILTER_VALIDATE_FLOAT);

        if ($depart === false || $arrivee === false || $depart === $arrivee) {
            $this->renderForm('Trips/Views/trajets_create', 'Choisissez deux gares différentes.', $old, 422);
            return;
        }
        if ($distance === false || $distance <= 0) {
            $this->renderForm('Trips/Views/trajets_create', 'La distance doit être un nombre entier positif.', $old, 422);
            return;
        }
        if ($tarif === false || $tarif <= 0) {
            $this->renderForm('Trips/Views/trajets_create', 'Le tarif doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->trajets->routeExists((int) $depart, (int) $arrivee)) {
            $this->renderForm('Trips/Views/trajets_create', 'Ce trajet existe déjà.', $old, 422);
            return;
        }

        $this->session->delete('admin_trajets_csrf');
        $id = $this->trajets->createRoute((int) $depart, (int) $arrivee, (int) $distance, (float) $tarif);
        $this->session->set('trajets_success', 'Trajet créé avec succès.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function show(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $details = $this->trajets->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $csrf = bin2hex(random_bytes(32));
        $this->session->set('admin_trajets_csrf', $csrf);
        $this->app->render('Trips/Views/trajets_show', [
            'trajet' => $details,
            'tarifs' => $this->trajets->fareHistory($id),
            'departs' => $this->trajets->departures($id),
            'error' => $this->flash('trajets_error'),
            'success' => $this->flash('trajets_success'),
            'is_authenticated' => true,
            'csrf_token' => $csrf,
        ]);
    }

    /** @param array<string,mixed> $params */
    public function edit(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $details = $this->trajets->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }
        $this->renderForm('Trips/Views/trajets_edit', null, [
            'id' => $id,
            'depart' => (string) $details['id_gare_routier_depart'],
            'arrivee' => (string) $details['id_gare_routier_destinateur'],
            'distance' => (string) $details['distance'],
            'tarif' => '',
        ], 200);
    }

    /** @param array<string,mixed> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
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
            $this->renderForm('Trips/Views/trajets_edit', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $depart = filter_var($old['depart'], FILTER_VALIDATE_INT);
        $arrivee = filter_var($old['arrivee'], FILTER_VALIDATE_INT);
        $distance = filter_var($old['distance'], FILTER_VALIDATE_INT);
        $rawFare = trim($old['tarif']);

        if ($depart === false || $arrivee === false || $depart === $arrivee) {
            $this->renderForm('Trips/Views/trajets_edit', 'Choisissez deux gares différentes.', $old, 422);
            return;
        }
        if ($distance === false || $distance <= 0) {
            $this->renderForm('Trips/Views/trajets_edit', 'La distance doit être un nombre entier positif.', $old, 422);
            return;
        }
        if ($this->trajets->routeExists((int) $depart, (int) $arrivee, $id)) {
            $this->renderForm('Trips/Views/trajets_edit', 'Ce trajet existe déjà.', $old, 422);
            return;
        }

        $fare = null;
        if ($rawFare !== '') {
            $validatedFare = filter_var($rawFare, FILTER_VALIDATE_FLOAT);
            if ($validatedFare === false || $validatedFare <= 0) {
                $this->renderForm('Trips/Views/trajets_edit', 'Le nouveau tarif doit être strictement positif.', $old, 422);
                return;
            }
            $fare = (float) $validatedFare;
        }

        $this->session->delete('admin_trajets_csrf');
        $this->trajets->updateRoute($id, (int) $depart, (int) $arrivee, (int) $distance, $fare);
        $this->session->set('trajets_success', 'Trajet modifié avec succès.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function destroy(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $dependencies = $this->trajets->deletionDependencies($id);
        if ($dependencies['departures'] > 0 || $dependencies['reservations'] > 0 || $dependencies['payments'] > 0) {
            $this->session->set('trajets_error', 'Suppression impossible : ce trajet possède ' . $dependencies['departures']
                . ' départ(s), ' . $dependencies['reservations'] . ' réservation(s) et ' . $dependencies['payments'] . ' paiement(s).');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $this->session->delete('admin_trajets_csrf');
        if (!$this->trajets->softDelete($id)) {
            $this->session->set('trajets_error', 'Trajet introuvable ou déjà supprimé.');
            $this->app->redirect('/admin/trajets');
            return;
        }
        $actor = $this->session->get('user_id');
        $this->audit->log(is_int($actor) ? $actor : null, 'route_soft_deleted', 'trajet:' . $id);
        $this->session->set('trajets_success', 'Trajet déplacé dans la corbeille.');
        $this->app->redirect('/admin/trajets');
    }

    /** @param array<string,mixed> $params */
    public function restore(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets');
            return;
        }
        $this->session->delete('admin_trajets_csrf');
        if (!$this->trajets->restore($id)) {
            $this->session->set('trajets_error', 'Trajet introuvable ou déjà restauré.');
            $this->app->redirect('/admin/trajets');
            return;
        }
        $actor = $this->session->get('user_id');
        $this->audit->log(is_int($actor) ? $actor : null, 'route_restored', 'trajet:' . $id);
        $this->session->set('trajets_success', 'Trajet restauré. Les données liées ne sont pas restaurées automatiquement.');
        $this->app->redirect('/admin/trajets/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function destroyPermanently(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null, 'admin_trajets_csrf')) {
            $this->session->set('trajets_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/trajets');
            return;
        }
        $dependencies = $this->trajets->deletionDependencies($id);
        if ($dependencies['departures'] > 0 || $dependencies['reservations'] > 0 || $dependencies['payments'] > 0) {
            $this->session->set('trajets_error', 'Suppression définitive impossible : des données liées existent encore.');
            $this->app->redirect('/admin/trajets/' . $id);
            return;
        }
        $this->session->delete('admin_trajets_csrf');
        if (!$this->trajets->deleteRoute($id)) {
            $this->session->set('trajets_error', 'Trajet introuvable.');
            $this->app->redirect('/admin/trajets');
            return;
        }
        $actor = $this->session->get('user_id');
        $this->audit->log(is_int($actor) ? $actor : null, 'route_hard_deleted', 'trajet:' . $id);
        $this->session->set('trajets_success', 'Trajet supprimé définitivement.');
        $this->app->redirect('/admin/trajets');
    }

    /** @param array<string,string|int> $old */
    private function renderForm(string $view, ?string $error, array $old, int $status): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        $csrf = bin2hex(random_bytes(32));
        $this->session->set('admin_trajets_csrf', $csrf);
        $this->app->render($view, [
            'error' => $error,
            'old' => $old,
            'gares' => $this->trajets->stations(),
            'csrf_token' => $csrf,
            'is_authenticated' => true,
        ]);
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
        $value = $this->session->get($key);
        if (is_string($value)) {
            $this->session->delete($key);
            return $value;
        }
        return null;
    }
}
