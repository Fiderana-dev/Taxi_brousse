<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Controller\HomeController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
}, [SecurityHeadersMiddleware::class]);

Flight::route('/hello', function () {
    echo 'Hello World!';
});
$router->get('/connexion', [App\Controller\ConnexionController::class, 'index']);
$router->post('/connexion', [App\Controller\ConnexionController::class, 'login']);
$router->get('/deconnexion', [App\Controller\DeconnexionController::class, 'index']);