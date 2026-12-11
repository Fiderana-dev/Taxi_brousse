<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Trajet;
use App\Utils\Flash;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Catalogue public des trajets (« produits ») et de leurs catégories de
 * véhicules. Lecture ouverte à tous, écriture réservée au gestionnaire via
 * les écrans /admin/trajets et /admin/types.
 */
class CatalogueController
{
    /** @var Engine */
    private $app;

    /** @var Trajet */
    private $trajets;

    /** @var Session */
    private $session;

    /** @var Flash */
    private $flash;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Flash $flash)
    {
        $this->app = $app;
        $this->trajets = new Trajet($db);
        $this->session = $session;
        $this->flash = $flash;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $categories = $this->trajets->categories();
        $regions = $this->trajets->getDepartureRegions();

        $search = $this->stringValue($query['q'] ?? null);
        if (strlen($search) > 80) {
            $search = substr($search, 0, 80);
        }

        $categoryId = $this->parseOptionalId($query['categorie'] ?? null);
        if ($categoryId !== null) {
            $known = false;
            foreach ($categories as $category) {
                if ((int) $category['id_type_voiture'] === $categoryId) {
                    $known = true;
                    break;
                }
            }
            if (!$known) {
                $categoryId = null;
            }
        }

        $region = $this->stringValue($query['region'] ?? null);
        if ($region !== '' && !in_array($region, $regions, true)) {
            $region = '';
        }

        $rawSort = $query['tri'] ?? null;
        $sort = is_string($rawSort) && in_array($rawSort, ['distance', 'prix', 'nom'], true)
            ? $rawSort
            : 'distance';

        $this->app->render('catalogue/index', [
            'trajets' => $this->trajets->catalogRows($search, $categoryId ?? 0, $region, $sort),
            'categories' => $categories,
            'regions' => $regions,
            'search' => $search,
            'category_id' => $categoryId ?? 0,
            'region' => $region,
            'sort' => $sort,
            'success' => $this->flash->get('catalogue_success'),
            'error' => $this->flash->get('catalogue_error'),
            'is_authenticated' => $this->isAuthenticated(),
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Nos trajets'],
            ],
        ]);
    }

    /** @param mixed $params */
    public function show($params): void
    {
        $id = $this->parseOptionalId(is_array($params) ? ($params['id'] ?? null) : $params);
        $trajet = $id !== null ? $this->trajets->catalogDetail($id) : null;
        if ($trajet === null) {
            $this->app->halt(404, 'Trajet introuvable');
            return;
        }

        $this->app->render('catalogue/show', [
            'trajet' => $trajet,
            'is_authenticated' => $this->isAuthenticated(),
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Nos trajets', 'url' => '/trajets'],
                ['label' => self::city((string) $trajet['gare_arrivee'])],
            ],
        ]);
    }

    public static function city(string $station): string
    {
        return Trajet::cityName($station);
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

    private function isAuthenticated(): bool
    {
        $userId = $this->session->get('user_id');
        return is_int($userId) && $userId > 0;
    }
}
