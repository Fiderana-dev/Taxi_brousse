<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Controller\AdminReservationController;
use App\Controller\CatalogueController;
use App\Controller\ConnexionController;
use App\Controller\DashboardController;
use App\Controller\DestinationController;
use App\Controller\HomeController;
use App\Controller\InscriptionController;
use App\Controller\MesReservationsController;
use App\Controller\ProfilController;
use App\Controller\ReservationController;
use App\Controller\TrajetController;
use App\Controller\TypeVoitureController;
use App\Middleware\AdminAuthMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/connexion', [ConnexionController::class, 'index']);
    $router->post('/connexion', [ConnexionController::class, 'login']);
    $router->post('/deconnexion', [ConnexionController::class, 'logout']);
    $router->get('/inscription', [InscriptionController::class, 'index']);
    $router->post('/inscription', [InscriptionController::class, 'register']);
    $router->get('/reservation', [ReservationController::class, 'index']);
    $router->post('/reservation/places', [ReservationController::class, 'selectSeats']);
    $router->get('/destinations', [DestinationController::class, 'index']);

    // Catalogue public (lecture seule) — « produits et catégories » du taxi-brousse.
    $router->get('/trajets', [CatalogueController::class, 'index']);
    $router->get('/trajets/@id', [CatalogueController::class, 'show']);

    // Espace client — « commandes et lignes de commande » = réservations et places.
    $router->get('/mes-reservations', [MesReservationsController::class, 'index']);
    $router->get('/mes-reservations/@id', [MesReservationsController::class, 'show']);
    $router->post('/mes-reservations/@id/annuler', [MesReservationsController::class, 'cancel']);
    $router->post('/mes-reservations/@id/supprimer', [MesReservationsController::class, 'softDelete']);

    // Profil et paramètres du compte.
    $router->get('/profil', [ProfilController::class, 'index']);
    $router->post('/profil', [ProfilController::class, 'update']);
    $router->get('/profil/mot-de-passe', [ProfilController::class, 'passwordForm']);
    $router->post('/profil/mot-de-passe', [ProfilController::class, 'changePassword']);
}, [SecurityHeadersMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $router->get('/dashboard', [DashboardController::class, 'index']);

    $router->get('/trajets', [TrajetController::class, 'index']);
    $router->get('/trajets/nouveau', [TrajetController::class, 'create']);
    $router->post('/trajets', [TrajetController::class, 'store']);
    $router->get('/trajets/@id', [TrajetController::class, 'show']);
    $router->get('/trajets/@id/modifier', [TrajetController::class, 'edit']);
    $router->post('/trajets/@id/modifier', [TrajetController::class, 'update']);
    $router->post('/trajets/@id/supprimer', [TrajetController::class, 'destroy']);
    $router->post('/trajets/@id/restaurer', [TrajetController::class, 'restore']);
    $router->post('/trajets/@id/supprimer-definitif', [TrajetController::class, 'destroyPermanently']);

    $router->get('/types', [TypeVoitureController::class, 'index']);
    $router->get('/types/nouveau', [TypeVoitureController::class, 'create']);
    $router->post('/types', [TypeVoitureController::class, 'store']);
    $router->get('/types/@id', [TypeVoitureController::class, 'show']);
    $router->get('/types/@id/modifier', [TypeVoitureController::class, 'edit']);
    $router->post('/types/@id/modifier', [TypeVoitureController::class, 'update']);
    $router->post('/types/@id/supprimer', [TypeVoitureController::class, 'destroy']);
    $router->post('/types/@id/restaurer', [TypeVoitureController::class, 'restore']);
    $router->post('/types/@id/supprimer-definitif', [TypeVoitureController::class, 'destroyPermanently']);

    // Tableau de bord et suivi des réservations (gestionnaire/admin uniquement).
    $router->get('/reservations', [AdminReservationController::class, 'index']);
    $router->get('/reservations/@id', [AdminReservationController::class, 'show']);
    $router->post('/reservations/@id/confirmer', [AdminReservationController::class, 'confirm']);
    $router->post('/reservations/@id/annuler', [AdminReservationController::class, 'cancel']);
    $router->post('/reservations/@id/supprimer', [AdminReservationController::class, 'softDelete']);
    $router->post('/reservations/@id/supprimer-definitif', [AdminReservationController::class, 'destroyPermanently']);
}, [AdminAuthMiddleware::class, SecurityHeadersMiddleware::class]);
