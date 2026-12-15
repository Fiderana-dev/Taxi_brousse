<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Controller\AdminReservationController;
use App\Controller\CorbeilleController;
use App\Controller\CatalogueController;
use App\Controller\DashboardController;
use App\Controller\JournalController;
use App\Controller\MesReservationsController;
use App\Controller\MotDePasseOublieController;
use App\Controller\ProfilController;
use App\Controller\VerificationEmailController;
use App\Features\Admin\Controller\AdminController;
use App\Features\Admin\Middleware\AdminAuthMiddleware;
use App\Features\Authentication\Controller\ConnexionController;
use App\Features\Authentication\Controller\InscriptionController;
use App\Features\Destination\Controller\DestinationController;
use App\Features\Home\Controller\HomeController;
use App\Features\Payment\Controller\PaiementController;
use App\Features\Reservation\Controller\ReservationController;
use App\Features\Trips\Controller\TrajetController;
use App\Features\VehicleTypes\Controller\TypeVoitureController;
use App\Middleware\EmailVerifiedMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/connexion', [ConnexionController::class, 'index']);
    $router->post('/connexion', [ConnexionController::class, 'login']);
    $router->post('/deconnexion', [ConnexionController::class, 'logout']);
    $router->get('/inscription', [InscriptionController::class, 'index']);
    $router->post('/inscription', [InscriptionController::class, 'register']);

    // Niveau 3 — mot de passe oublié et vérification de l'e-mail
    $router->get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'index']);
    $router->post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'request']);
    $router->get('/mot-de-passe-reinitialiser/@token', [MotDePasseOublieController::class, 'resetForm']);
    $router->post('/mot-de-passe-reinitialiser/@token', [MotDePasseOublieController::class, 'reset']);
    $router->get('/verification-email', [VerificationEmailController::class, 'index']);
    $router->post('/verification-email/renvoyer', [VerificationEmailController::class, 'resend']);
    $router->get('/email/verifier/@token', [VerificationEmailController::class, 'verify']);

    // Réservation et paiement : e-mail vérifié obligatoire pour les comptes clients.
    $router->group('', function (Router $router) {
        $router->get('/reservation', [ReservationController::class, 'index']);
        $router->post('/reservation/places', [ReservationController::class, 'selectSeats']);
        $router->get('/paiement', [PaiementController::class, 'index']);
        $router->post('/paiement', [PaiementController::class, 'submit']);
    }, [EmailVerifiedMiddleware::class]);

    $router->get('/destinations', [DestinationController::class, 'index']);

    $router->get('/trajets', [CatalogueController::class, 'index']);
    $router->get('/trajets/@id', [CatalogueController::class, 'show']);

    $router->get('/mes-reservations', [MesReservationsController::class, 'index']);
    $router->get('/mes-reservations/@id', [MesReservationsController::class, 'show']);
    $router->post('/mes-reservations/@id/annuler', [MesReservationsController::class, 'cancel']);
    $router->post('/mes-reservations/@id/supprimer', [MesReservationsController::class, 'softDelete']);

    $router->get('/profil', [ProfilController::class, 'index']);
    $router->post('/profil', [ProfilController::class, 'update']);
    $router->post('/profil/preferences', [ProfilController::class, 'updatePreferences']);
    $router->get('/profil/mot-de-passe', [ProfilController::class, 'passwordForm']);
    $router->post('/profil/mot-de-passe', [ProfilController::class, 'changePassword']);

    $router->get('/admin/connexion', [AdminController::class, 'loginPage']);
    $router->post('/admin/connexion', [AdminController::class, 'login']);
    $router->post('/admin/deconnexion', [AdminController::class, 'logout']);
    $router->get('/admin/paiements', [AdminController::class, 'payments']);
    $router->post('/admin/paiements/valider', [AdminController::class, 'validatePayment']);
    $router->post('/admin/paiements/refuser', [AdminController::class, 'refusePayment']);
    $router->post('/admin/paiements/rembourser', [AdminController::class, 'refundPayment']);
}, [SecurityHeadersMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $router->get('/dashboard', [DashboardController::class, 'index']);
    $router->get('/journal', [JournalController::class, 'index']);
    $router->get('/corbeille', [CorbeilleController::class, 'index']);
    $router->post('/corbeille/restaurer', [CorbeilleController::class, 'restore']);
    $router->post('/corbeille/supprimer-definitif', [CorbeilleController::class, 'destroy']);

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

    $router->get('/reservations', [AdminReservationController::class, 'index']);
    $router->get('/reservations/@id', [AdminReservationController::class, 'show']);
    $router->post('/reservations/@id/confirmer', [AdminReservationController::class, 'confirm']);
    $router->post('/reservations/@id/annuler', [AdminReservationController::class, 'cancel']);
    $router->post('/reservations/@id/supprimer', [AdminReservationController::class, 'softDelete']);
    $router->post('/reservations/@id/restaurer', [AdminReservationController::class, 'restore']);
    $router->post('/reservations/@id/supprimer-definitif', [AdminReservationController::class, 'destroyPermanently']);
}, [AdminAuthMiddleware::class, SecurityHeadersMiddleware::class]);
