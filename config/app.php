<?php

declare(strict_types=1);

use Ecommerce\Ecommerce\Database;
use Ecommerce\Ecommerce\UserRepository;
use Slim\App;
use Slim\Factory\AppFactory;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

return function (): App {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $basePath = dirname(__DIR__);
    $loader = new FilesystemLoader($basePath . '/templates');
    $twig = new Environment($loader, [
        'cache' => false,
        'debug' => true,
        'auto_reload' => true,
    ]);

    $userRepo = new UserRepository(Database::getConnection());

    $app = AppFactory::create();

    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '' && $scriptDir !== '/') {
        $app->setBasePath($scriptDir);
    }

    $app->addRoutingMiddleware();
    $app->addErrorMiddleware(true, true, true);
    $app->add(function ($request, $handler) use ($twig, $userRepo) {
        $request = $request
            ->withAttribute('twig', $twig)
            ->withAttribute('userRepo', $userRepo);

        return $handler->handle($request);
    });

    
    $routes = require $basePath . '/routes/web.php';
    $routes($app);

    $adminRoutes = require $basePath . '/routes/admin.php';
    $adminRoutes($app);   

    return $app;
};