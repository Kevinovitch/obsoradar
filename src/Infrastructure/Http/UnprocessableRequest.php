<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Http;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;

/** Requête lisible dont certains champs sont invalides. */
final class UnprocessableRequest extends HttpException
{
    protected string $title = '422 Unprocessable Content';

    protected string $description = 'Some fields are missing or invalid.';

    /** @param non-empty-array<string, string> $errors explication par nom de champ */
    public function __construct(ServerRequestInterface $request, public readonly array $errors)
    {
        parent::__construct($request, 'Unprocessable Content.', 422);
    }
}
