<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Features\Home\Controller\HomeController;
use App\Features\Authentication\Controller\ConnexionController;
use App\Features\Authentication\Controller\InscriptionController;
use App\Features\Admin\Controller\AdminController;
use App\Features\Payment\Controller\PaiementController;
use App\Features\Reservation\Controller\ReservationController;
use App\Features\Destination\Controller\DestinationController;
use App\Features\Trips\Controller\TrajetController;
use App\Features\VehicleTypes\Controller\TypeVoitureController;
use App\Features\Admin\Middleware\AdminAuthMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/connexion', [ConnexionController::class, 'index']);
    $router->post('/connexion', [ConnexionController::class, 'login']);
    $router->get('/inscription', [InscriptionController::class, 'index']);
    $router->post('/inscription', [InscriptionController::class, 'register']);
    $router->get('/reservation', [ReservationController::class, 'index']);
    $router->post('/reservation/places', [ReservationController::class, 'selectSeats']);
    $router->get('/destinations', [DestinationController::class, 'index']);
    $router->get('/paiement', [PaiementController::class, 'index']);
    $router->post('/paiement', [PaiementController::class, 'submit']);
    $router->get('/admin/connexion', [AdminController::class, 'loginPage']);
    $router->post('/admin/connexion', [AdminController::class, 'login']);
    $router->post('/admin/deconnexion', [AdminController::class, 'logout']);
    $router->get('/admin/paiements', [AdminController::class, 'payments']);
    $router->post('/admin/paiements/valider', [AdminController::class, 'validatePayment']);
    $router->post('/admin/paiements/refuser', [AdminController::class, 'refusePayment']);
    $router->post('/admin/paiements/rembourser', [AdminController::class, 'refundPayment']);
}, [SecurityHeadersMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $router->get('/trajets', [TrajetController::class, 'index']);
    $router->get('/trajets/nouveau', [TrajetController::class, 'create']);
    $router->post('/trajets', [TrajetController::class, 'store']);
    $router->get('/trajets/{id}', [TrajetController::class, 'show']);
    $router->get('/trajets/{id}/modifier', [TrajetController::class, 'edit']);
    $router->post('/trajets/{id}/modifier', [TrajetController::class, 'update']);
    $router->post('/trajets/{id}/supprimer', [TrajetController::class, 'destroy']);

    $router->get('/types', [TypeVoitureController::class, 'index']);
    $router->get('/types/nouveau', [TypeVoitureController::class, 'create']);
    $router->post('/types', [TypeVoitureController::class, 'store']);
    $router->get('/types/{id}', [TypeVoitureController::class, 'show']);
    $router->get('/types/{id}/modifier', [TypeVoitureController::class, 'edit']);
    $router->post('/types/{id}/modifier', [TypeVoitureController::class, 'update']);
    $router->post('/types/{id}/supprimer', [TypeVoitureController::class, 'destroy']);
}, [AdminAuthMiddleware::class, SecurityHeadersMiddleware::class]);
