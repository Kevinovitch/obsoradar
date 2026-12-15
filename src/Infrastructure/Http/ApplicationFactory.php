<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;

final class ApplicationFactory
{
    /** @return App<ContainerInterface|null> */
    public static function create(): App
    {
        $app = AppFactory::create();
        $app->addErrorMiddleware(displayErrorDetails: false, logErrors: true, logErrorDetails: true);

        return $app;
    }
}
