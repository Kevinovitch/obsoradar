<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Functional;

use Obsoradar\Infrastructure\Auth\JwtAccessTokens;
use Obsoradar\Infrastructure\Http\ApplicationFactory;
use Obsoradar\Tests\FrozenClock;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

/** Appelle l'application avec des secrets générés à chaque exécution, et valide chaque réponse contre le contrat. */
abstract class FunctionalTestCase extends TestCase
{
    use OpenApiAssertions;

    protected const string VERSION = 'abc1234';
    protected const string EMAIL = 'demo@obsoradar.dev';
    protected const string NOW = '2026-12-16T12:00:00+00:00';

    private static ?string $password = null;
    private static ?string $passwordHash = null;
    private static ?string $jwtSecret = null;

    protected static function password(): string
    {
        return self::$password ??= bin2hex(random_bytes(16));
    }

    private static function jwtSecret(): string
    {
        return self::$jwtSecret ??= bin2hex(random_bytes(32));
    }

    /** @return App<ContainerInterface|null> */
    protected static function app(string $version = self::VERSION): App
    {
        return ApplicationFactory::create(
            version: $version,
            demoEmail: self::EMAIL,
            demoPasswordHash: self::$passwordHash ??= password_hash(self::password(), PASSWORD_BCRYPT, ['cost' => 4]),
            jwtSecret: self::jwtSecret(),
            clock: new FrozenClock(new \DateTimeImmutable(self::NOW)),
        );
    }

    /** En-tête d'un jeton signé par l'application, émis il y a $age. */
    protected static function bearer(string $age = '0 minutes'): string
    {
        $issuedAt = new FrozenClock((new \DateTimeImmutable(self::NOW))->modify("-{$age}"));

        return 'Bearer ' . (new JwtAccessTokens(self::jwtSecret(), $issuedAt))->issue(self::EMAIL, 3600);
    }

    /**
     * @param array<string, string>               $headers
     * @param App<ContainerInterface|null>|null $app
     */
    protected static function send(string $method, string $path, array $headers = [], string $body = '', ?App $app = null): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        $request->getBody()->write($body);

        $response = ($app ?? self::app())->handle($request);
        self::assertResponseMatchesContract($request, $response);

        return $response;
    }

    protected static function assertProblem(ResponseInterface $response, int $status, string $title): void
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        $problem = self::decode($response);
        self::assertSame('about:blank', $problem['type'] ?? null);
        self::assertSame($title, $problem['title'] ?? null);
        self::assertSame($status, $problem['status'] ?? null);
        self::assertNotEmpty($problem['detail'] ?? null);
    }

    /** @return array<mixed> */
    protected static function decode(ResponseInterface $response): array
    {
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }
}
