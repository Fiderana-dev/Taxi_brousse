<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\Audit;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Flash;
use App\Utils\Mailer;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// Jeton CSRF du formulaire de déconnexion : valable pour toute la session,
// régénéré à la déconnexion. Partagé avec le layout via les variables de vue.
$logoutToken = $session->get('logout_csrf_token');
if (!is_string($logoutToken) || $logoutToken === '') {
    $logoutToken = bin2hex(random_bytes(32));
    $session->set('logout_csrf_token', $logoutToken);
}
$userRole = $session->get('role');
if (!is_string($userRole)) {
    $userRole = '';
}
$preferredLanguage = 'fr';
$notificationsEnabled = true;
$userId = $session->get('user_id');
if (is_int($userId) && $userId > 0 && $db instanceof SimplePdo) {
    $ownerType = in_array($userRole, ['admin', 'gestionnaire'], true) ? 'admin' : 'user';
    try {
        $preference = $db->runQuery(
            'SELECT langue, notifications FROM user_preference WHERE owner_type=? AND owner_id=?',
            [$ownerType, $userId]
        )->fetch();
        if (is_array($preference)) {
            if (in_array($preference['langue'], ['fr', 'en'], true)) {
                $preferredLanguage = (string) $preference['langue'];
            }
            $notificationsEnabled = (int) $preference['notifications'] === 1;
        }
    } catch (\PDOException $exception) {
        // Avant migration, les préférences restent sur les valeurs par défaut.
    }
}

// Native Flight PHP views receive these shared, non-sensitive values.
$app->view()->set([
    'csp_nonce' => $nonce,
    'base_url' => $config->baseUrl(),
    'logout_csrf_token' => $logoutToken,
    'user_role' => $userRole,
    'email_verified' => $session->get('email_verified') === true,
    'preferred_language' => $preferredLanguage,
    'notifications_enabled' => $notificationsEnabled,
]);

$flash = new Flash($session);
// Simulated e-mail transport: links are written outside the public web root.
$mailer = new Mailer($projectRoot . $ds . 'app' . $ds . 'log' . $ds . 'mail.log');

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
    Flash::class => $flash,
    Mailer::class => $mailer,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
    $substitutions[Audit::class] = new Audit($db);
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
$container = $container->addRule(Flash::class, ['shared' => true]);
$container = $container->addRule(Mailer::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
    $container = $container->addRule(Audit::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
