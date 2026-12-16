<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Obsoradar\Application\Port\AccessTokens;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpUnauthorizedException;

/**
 * Exige un jeton valide partout, sauf sur les chemins publics.
 *
 * Placé avant le routage : une route ajoutée plus tard est protégée d'office,
 * et une route inconnue renvoie 401 sans jeton (ADR 0013).
 */
final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    /** @param list<string> $publicPaths chemins exacts */
    public function __construct(private AccessTokens $tokens, private array $publicPaths) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!in_array($request->getUri()->getPath(), $this->publicPaths, true) && !$this->hasValidToken($request)) {
            throw (new HttpUnauthorizedException($request))->setDescription('A valid access token is required.');
        }

        return $handler->handle($request);
    }

    private function hasValidToken(ServerRequestInterface $request): bool
    {
        return preg_match('/^Bearer +(\S+)$/iD', $request->getHeaderLine('Authorization'), $matches) === 1
            && $this->tokens->isValid($matches[1]);
    }
}
