<?php

/**
 * Application services and Dice dependency injection.
 *
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 * @var string $projectRoot
 * @var string $ds
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\Engine;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

// Runway loads config.php and services.php without an Engine instance.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    $app->map('db', function () use ($db) {
        return $db;
    });
}

$viewsPath = $projectRoot . $ds . 'app' . $ds . 'views';
$twigCache = $projectRoot . $ds . 'app' . $ds . 'cache' . $ds . 'twig';
if (!is_dir($twigCache)) {
    mkdir($twigCache, 0775, true);
}

$loader = new FilesystemLoader($viewsPath);
$twig = new Environment($loader, [
    'cache' => $config->isDebug() ? false : $twigCache,
    'debug' => $config->isDebug(),
    'auto_reload' => $config->isDebug(),
]);
$twig->addGlobal('app_env', $config->env());
$twig->addGlobal('base_url', $config->baseUrl());

$app->map('render', function (string $template, array $data = []) use ($app, $twig) {
    if (substr($template, -5) !== '.twig') {
        $template .= '.twig';
    }
    $app->response()->write($twig->render($template, $data));
});

$container = new Dice();
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Environment::class => $twig,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Environment::class, ['shared' => true]);

if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
