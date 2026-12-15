<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Interfaces\RouteCollectorProxyInterface;

final class ApplicationFactory
{
    /**
     * @param string $version SHA git court du code déployé, ou « dev »
     *
     * @return App<ContainerInterface|null>
     */
    public static function create(string $version): App
    {
        $app = AppFactory::create();

        $app->group('/v1', static function (RouteCollectorProxyInterface $v1) use ($version): void {
            $v1->get('/health', new HealthController($version))->setName('health');
        });

        $app->addErrorMiddleware(displayErrorDetails: false, logErrors: true, logErrorDetails: true)
            ->setDefaultErrorHandler(
                new ProblemDetailsErrorHandler($app->getCallableResolver(), $app->getResponseFactory()),
            );

        return $app;
    }
}
