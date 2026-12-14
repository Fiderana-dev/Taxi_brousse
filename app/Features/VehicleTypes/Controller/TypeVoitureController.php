<?php

declare(strict_types=1);

namespace App\Features\VehicleTypes\Controller;

use App\Features\VehicleTypes\Model\TypeVoiture;
use App\Utils\Audit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TypeVoitureController
{
    private Engine $app;
    private TypeVoiture $types;
    private Session $session;
    private Audit $audit;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Audit $audit = null)
    {
        $this->app = $app;
        $this->types = new TypeVoiture($db);
        $this->session = $session;
        $this->audit = $audit ?? new Audit($db);
    }

    public function index(): void
    {
        $this->app->render('VehicleTypes/Views/types_index', [
            'types' => $this->types->listWithVehicleCount(),
            'success' => $this->flash('types_success'),
            'is_authenticated' => true,
        ]);
    }

    public function create(): void
    {
        $this->renderForm('VehicleTypes/Views/types_create', null, [], 200);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $old = [
            'libele' => $this->stringValue($data['libele'] ?? null),
            'nombre_place' => $this->stringValue($data['nombre_place'] ?? null),
        ];
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->renderForm('VehicleTypes/Views/types_create', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $name = trim($old['libele']);
        $capacity = filter_var($old['nombre_place'], FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name) > 100) {
            $this->renderForm('VehicleTypes/Views/types_create', 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.', $old, 422);
            return;
        }
        if ($capacity === false || $capacity <= 0) {
            $this->renderForm('VehicleTypes/Views/types_create', 'Le nombre de places doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->types->typeExists($name)) {
            $this->renderForm('VehicleTypes/Views/types_create', 'Ce type de voiture existe déjà.', $old, 422);
            return;
        }
        $this->session->delete('admin_types_csrf');
        $id = $this->types->createType($name, (int) $capacity);
        $this->session->set('types_success', 'Type de voiture créé avec succès.');
        $this->app->redirect('/admin/types/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function show(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $details = $this->types->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $this->app->render('VehicleTypes/Views/types_show', [
            'type' => $details,
            'voitures' => $this->types->vehicles($id),
            'error' => $this->flash('types_error'),
            'success' => $this->flash('types_success'),
            'is_authenticated' => true,
        ]);
    }

    /** @param array<string,mixed> $params */
    public function edit(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $details = $this->types->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $this->renderForm('VehicleTypes/Views/types_edit', null, [
            'id' => (string) $id,
            'libele' => (string) $details['libele'],
            'nombre_place' => (string) $details['nombre_place_voiture'],
        ], 200);
    }

    /** @param array<string,mixed> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($this->types->details($id) === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $data = $this->app->request()->data;
        $old = [
            'id' => (string) $id,
            'libele' => $this->stringValue($data['libele'] ?? null),
            'nombre_place' => $this->stringValue($data['nombre_place'] ?? null),
        ];
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->renderForm('VehicleTypes/Views/types_edit', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $name = trim($old['libele']);
        $capacity = filter_var($old['nombre_place'], FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name) > 100) {
            $this->renderForm('VehicleTypes/Views/types_edit', 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.', $old, 422);
            return;
        }
        if ($capacity === false || $capacity <= 0) {
            $this->renderForm('VehicleTypes/Views/types_edit', 'Le nombre de places doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->types->typeExists($name, $id)) {
            $this->renderForm('VehicleTypes/Views/types_edit', 'Ce type de voiture existe déjà.', $old, 422);
            return;
        }
        $this->session->delete('admin_types_csrf');
        $this->types->updateType($id, $name, (int) $capacity);
        $this->session->set('types_success', 'Type de voiture modifié avec succès. Les réservations existantes ne sont pas modifiées.');
        $this->app->redirect('/admin/types/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function destroy(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $vehicleCount = $this->types->vehicleCount($id);
        if ($vehicleCount > 0) {
            $this->session->set('types_error', 'Suppression impossible : ' . $vehicleCount . ' véhicule(s) utilisent encore ce type.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $this->session->delete('admin_types_csrf');
        if (!$this->types->softDelete($id)) {
            $this->session->set('types_error', 'Type introuvable ou déjà supprimé.');
            $this->app->redirect('/admin/types');
            return;
        }
        $actor = $this->session->get('user_id');
        $this->audit->log(is_int($actor) ? $actor : null, 'vehicle_type_soft_deleted', 'type_voiture:' . $id);
        $this->session->set('types_success', 'Type déplacé dans la corbeille.');
        $this->app->redirect('/admin/types');
    }

    /** @param array<string,mixed> $params */
    public function restore(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types');
            return;
        }
        $this->session->delete('admin_types_csrf');
        if (!$this->types->restore($id)) {
            $this->session->set('types_error', 'Type introuvable ou déjà restauré.');
        } else {
            $actor = $this->session->get('user_id');
            $this->audit->log(is_int($actor) ? $actor : null, 'vehicle_type_restored', 'type_voiture:' . $id);
            $this->session->set('types_success', 'Type restauré. Les véhicules liés ne sont pas restaurés automatiquement.');
        }
        $this->app->redirect('/admin/types/' . $id);
    }

    /** @param array<string,mixed> $params */
    public function destroyPermanently(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types');
            return;
        }
        if ($this->types->vehicleCount($id) > 0) {
            $this->session->set('types_error', 'Suppression définitive impossible : des véhicules utilisent encore ce type.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $this->session->delete('admin_types_csrf');
        if (!$this->types->deleteType($id)) {
            $this->session->set('types_error', 'Type introuvable.');
        } else {
            $actor = $this->session->get('user_id');
            $this->audit->log(is_int($actor) ? $actor : null, 'vehicle_type_hard_deleted', 'type_voiture:' . $id);
            $this->session->set('types_success', 'Type supprimé définitivement.');
        }
        $this->app->redirect('/admin/types');
    }

    /** @param array<string,string|int> $old */
    private function renderForm(string $view, ?string $error, array $old, int $status): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }
        $csrf = bin2hex(random_bytes(32));
        $this->session->set('admin_types_csrf', $csrf);
        $this->app->render($view, [
            'error' => $error,
            'old' => $old,
            'csrf_token' => $csrf,
            'is_authenticated' => true,
        ]);
    }

    private function validCsrf(mixed $token): bool
    {
        $expected = $this->session->get('admin_types_csrf');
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
