<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpUnauthorizedException;
use Slim\Handlers\ErrorHandler;

/**
 * Rend toute erreur au format RFC 9457, quel que soit l'en-tête Accept.
 *
 * Le message de l'exception n'est jamais exposé : il ne va que dans le journal.
 */
final class ProblemDetailsErrorHandler extends ErrorHandler
{
    private const string INTERNAL_ERROR_DETAIL = 'An unexpected error occurred.';

    /** Slim répondrait 200 à une requête OPTIONS en erreur : on garde le vrai code. */
    protected function determineStatusCode(): int
    {
        return $this->exception instanceof HttpException ? $this->exception->getCode() : 500;
    }

    protected function respond(): ResponseInterface
    {
        $response = $this->responseFactory
            ->createResponse($this->statusCode)
            ->withHeader('Content-Type', 'application/problem+json');

        if ($this->exception instanceof HttpMethodNotAllowedException) {
            $response = $response->withHeader('Allow', implode(', ', $this->exception->getAllowedMethods()));
        }

        if ($this->exception instanceof HttpUnauthorizedException) {
            $response = $response->withHeader('WWW-Authenticate', 'Bearer');
        }

        $problem = [
            'type' => 'about:blank',
            'title' => $response->getReasonPhrase(),
            'status' => $this->statusCode,
            'detail' => $this->exception instanceof HttpException
                ? $this->exception->getDescription()
                : self::INTERNAL_ERROR_DETAIL,
        ];

        if ($this->exception instanceof UnprocessableRequest) {
            foreach ($this->exception->errors as $field => $detail) {
                $problem['errors'][] = ['pointer' => "#/{$field}", 'detail' => $detail];
            }
        }

        $response->getBody()->write(json_encode($problem, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        return $response;
    }
}
