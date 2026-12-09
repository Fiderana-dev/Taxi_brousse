<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Controller\HomeController;
use App\Controller\ConnexionController;
use App\Controller\InscriptionController;
use App\Controller\ReservationController;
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
}, [SecurityHeadersMiddleware::class]);