<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Obsoradar\Application\Auth\IssueAccessToken;
use Obsoradar\Application\Port\Clock;
use Obsoradar\Infrastructure\Auth\JwtAccessTokens;
use Obsoradar\Infrastructure\Clock\SystemClock;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Interfaces\RouteCollectorProxyInterface;

final class ApplicationFactory
{
    /**
     * Sans secrets, l'API démarre et répond au healthcheck, mais la connexion échoue en 500.
     *
     * @param string $version SHA git court du code déployé, ou « dev »
     *
     * @return App<ContainerInterface|null>
     */
    public static function create(
        string $version,
        string $demoEmail = '',
        #[\SensitiveParameter]
        string $demoPasswordHash = '',
        #[\SensitiveParameter]
        string $jwtSecret = '',
        Clock $clock = new SystemClock(),
    ): App {
        $app = AppFactory::create();
        $tokens = new JwtAccessTokens($jwtSecret, $clock);
        $issueAccessToken = new IssueAccessToken($demoEmail, $demoPasswordHash, $tokens);

        $app->group('/v1', static function (RouteCollectorProxyInterface $v1) use ($version, $issueAccessToken): void {
            $v1->get('/health', new HealthController($version))->setName('health');
            $v1->post('/auth/token', new TokenController($issueAccessToken));
        });

        // Le dernier ajouté s'exécute en premier : erreurs, puis authentification, puis routage.
        $app->add(new AuthenticationMiddleware($tokens, ['/v1/health', '/v1/auth/token']));
        $app->addErrorMiddleware(displayErrorDetails: false, logErrors: true, logErrorDetails: true)
            ->setDefaultErrorHandler(
                new ProblemDetailsErrorHandler($app->getCallableResolver(), $app->getResponseFactory()),
            );

        return $app;
    }
}
