<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\TypeVoiture;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TypeVoitureController
{
    private Engine $app;
    private TypeVoiture $types;
    private Session $session;
    private Flash $flashService;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Flash $flash = null)
    {
        $this->app = $app;
        $this->types = new TypeVoiture($db);
        $this->session = $session;
        $this->flashService = $flash ?? new Flash($session);
    }

    public function index(): void
    {
        $archives = $this->app->request()->query['archives'] ?? null;
        $showArchived = is_string($archives) && $archives === '1';
        $this->app->render('admin/types/index', [
            'types' => $this->types->listWithVehicleCount($showArchived),
            'archives' => $showArchived,
            'success' => $this->flash('types_success'),
            'error' => $this->flash('types_error'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Types de voiture'],
            ],
        ]);
    }

    public function create(): void
    {
        $this->renderForm('admin/types/create', null, [], 200);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $old = [
            'libele' => $this->stringValue($data['libele'] ?? null),
            'nombre_place' => $this->stringValue($data['nombre_place'] ?? null),
        ];
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->renderForm('admin/types/create', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $name = trim($old['libele']);
        $capacity = filter_var($old['nombre_place'], FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name) > 100) {
            $this->renderForm('admin/types/create', 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.', $old, 422);
            return;
        }
        if ($capacity === false || $capacity <= 0) {
            $this->renderForm('admin/types/create', 'Le nombre de places doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->types->typeExists($name)) {
            $this->renderForm('admin/types/create', 'Ce type de voiture existe déjà.', $old, 422);
            return;
        }
        $this->session->delete('admin_types_csrf');
        $id = $this->types->createType($name, (int) $capacity);
        $this->session->set('types_success', 'Type de voiture créé avec succès.');
        $this->app->redirect('/admin/types/' . $id);
    }

    /** @param mixed $params */
    public function show($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $details = $this->types->details($id, true);
        if ($details === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $this->app->render('admin/types/show', [
            'type' => $details,
            'voitures' => $this->types->vehicles($id),
            'error' => $this->flash('types_error'),
            'success' => $this->flash('types_success'),
            'csrf_token' => $this->csrfToken(),
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Types de voiture', 'url' => '/admin/types'],
                ['label' => (string) $details['libele']],
            ],
        ]);
    }

    /** @param mixed $params */
    public function edit($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $details = $this->types->details($id);
        if ($details === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $this->renderForm('admin/types/edit', null, [
            'id' => (string) $id,
            'libele' => (string) $details['libele'],
            'nombre_place' => (string) $details['nombre_place_voiture'],
        ], 200);
    }

    /** @param mixed $params */
    public function update($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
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
            $this->renderForm('admin/types/edit', 'La session du formulaire a expiré. Veuillez réessayer.', $old, 400);
            return;
        }
        $name = trim($old['libele']);
        $capacity = filter_var($old['nombre_place'], FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name) > 100) {
            $this->renderForm('admin/types/edit', 'Le nom est obligatoire et ne doit pas dépasser 100 caractères.', $old, 422);
            return;
        }
        if ($capacity === false || $capacity <= 0) {
            $this->renderForm('admin/types/edit', 'Le nombre de places doit être strictement positif.', $old, 422);
            return;
        }
        if ($this->types->typeExists($name, $id)) {
            $this->renderForm('admin/types/edit', 'Ce type de voiture existe déjà.', $old, 422);
            return;
        }
        $this->session->delete('admin_types_csrf');
        $this->types->updateType($id, $name, (int) $capacity);
        $this->session->set('types_success', 'Type de voiture modifié avec succès. Les réservations existantes ne sont pas modifiées.');
        $this->app->redirect('/admin/types/' . $id);
    }

    /**
     * Suppression normale : la catégorie est archivée, ses véhicules restent.
     *
     * @param mixed $params
     */
    public function destroy($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $this->session->delete('admin_types_csrf');
        if (!$this->types->softDelete($id)) {
            $this->session->set('types_error', 'Cette catégorie est déjà archivée ou introuvable.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $this->session->set('types_success', 'Catégorie archivée. Elle n’apparaît plus dans les listes ni dans le catalogue.');
        $this->app->redirect('/admin/types');
    }

    /** @param mixed $params */
    public function restore($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types?archives=1');
            return;
        }
        $this->types->restore($id);
        $this->session->set('types_success', 'Catégorie restaurée.');
        $this->app->redirect('/admin/types/' . $id);
    }

    /** @param mixed $params */
    public function destroyPermanently($params): void
    {
        $id = (int) (is_array($params) ? ($params['id'] ?? 0) : $params);
        $data = $this->app->request()->data;
        if (!$this->validCsrf($data['csrf_token'] ?? null)) {
            $this->session->set('types_error', 'La session du formulaire a expiré.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        if ($this->types->details($id, true) === null) {
            $this->app->halt(404, 'Type de voiture introuvable');
            return;
        }
        $vehicleCount = $this->types->vehicleCount($id);
        if ($vehicleCount > 0) {
            $this->session->set('types_error', 'Suppression définitive impossible : ' . $vehicleCount . ' véhicule(s) utilisent encore ce type.');
            $this->app->redirect('/admin/types/' . $id);
            return;
        }
        $this->session->delete('admin_types_csrf');
        $this->types->deleteType($id);
        $this->session->set('types_success', 'Type de voiture supprimé définitivement.');
        $this->app->redirect('/admin/types');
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
            'csrf_token' => $csrf,
            'is_authenticated' => true,
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Types de voiture', 'url' => '/admin/types'],
                ['label' => isset($old['id']) && (int) $old['id'] > 0 ? 'Modifier' : 'Nouveau type'],
            ],
        ]);
    }

    private function csrfToken(): string
    {
        $csrf = bin2hex(random_bytes(32));
        $this->session->set('admin_types_csrf', $csrf);
        return $csrf;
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
        return $this->flashService->get($key);
    }
}
