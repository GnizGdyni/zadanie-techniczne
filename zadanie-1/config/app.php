<?php

declare(strict_types=1);

use App\Http\HttpErrorHandler;
use DI\Bridge\Slim\Bridge;
use Slim\App;

/**
 * @return App<\Psr\Container\ContainerInterface>
 */
return static function (): App {
    $container = (require __DIR__ . '/container.php')();
    $app = Bridge::create($container);

    $settings = $container->get('settings');
    $displayErrorDetails = (bool) $settings['displayErrorDetails'];

    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();

    $errorMiddleware = $app->addErrorMiddleware($displayErrorDetails, true, true);
    $errorMiddleware->setDefaultErrorHandler($container->get(HttpErrorHandler::class));

    (require __DIR__ . '/routes.php')($app);

    return $app;
};
