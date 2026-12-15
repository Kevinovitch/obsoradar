<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Interfaces\RouteCollectorProxyInterface;

final class ApplicationFactory
{
    /** @return App<ContainerInterface|null> */
    public static function create(): App
    {
        $app = AppFactory::create();

        $app->group('/v1', static function (RouteCollectorProxyInterface $v1): void {
            $v1->get('/health', HealthController::class)->setName('health');
        });

        $app->addErrorMiddleware(displayErrorDetails: false, logErrors: true, logErrorDetails: true)
            ->setDefaultErrorHandler(
                new ProblemDetailsErrorHandler($app->getCallableResolver(), $app->getResponseFactory()),
            );

        return $app;
    }
}
