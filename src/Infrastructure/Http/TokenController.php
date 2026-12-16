<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Obsoradar\Application\Auth\InvalidCredentials;
use Obsoradar\Application\Auth\IssueAccessToken;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpUnauthorizedException;

final readonly class TokenController
{
    public function __construct(private IssueAccessToken $issueAccessToken) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        [$email, $password] = self::credentials($request);

        try {
            $token = ($this->issueAccessToken)($email, $password);
        } catch (InvalidCredentials $exception) {
            throw (new HttpUnauthorizedException($request, previous: $exception))->setDescription('Invalid credentials.');
        }

        $response->getBody()->write(json_encode([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => IssueAccessToken::LIFETIME_IN_SECONDS,
        ], JSON_THROW_ON_ERROR));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Cache-Control', 'no-store');
    }

    /** @return array{string, string} */
    private static function credentials(ServerRequestInterface $request): array
    {
        $body = json_decode((string) $request->getBody(), true);
        if (!is_array($body)) {
            throw (new HttpBadRequestException($request))->setDescription('The request body must be a JSON object.');
        }

        $email = self::text($body, 'email');
        $password = self::text($body, 'password');

        $missing = array_keys(['email' => $email, 'password' => $password], '', true);
        if ($missing !== []) {
            throw new UnprocessableRequest($request, array_fill_keys($missing, 'This field must be a non-empty string.'));
        }

        return [$email, $password];
    }

    /** @param array<mixed> $body */
    private static function text(array $body, string $field): string
    {
        $value = $body[$field] ?? null;

        return is_string($value) ? $value : '';
    }
}
