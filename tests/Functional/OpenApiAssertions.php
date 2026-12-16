<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Functional;

use cebe\openapi\spec\Schema;
use League\OpenAPIValidation\PSR7\Exception\NoOperation;
use League\OpenAPIValidation\PSR7\Exception\NoPath;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\ResponseValidator;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use League\OpenAPIValidation\Schema\Exception\SchemaMismatch;
use League\OpenAPIValidation\Schema\SchemaValidator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** Valide les réponses de l'API contre openapi.yaml. */
trait OpenApiAssertions
{
    private static ?ResponseValidator $contract = null;

    protected static function assertResponseMatchesContract(ServerRequestInterface $request, ResponseInterface $response): void
    {
        $contract = self::$contract ??= (new ValidatorBuilder())
            ->fromYamlFile(__DIR__ . '/../../openapi.yaml')
            ->getResponseValidator();
        $operation = new OperationAddress($request->getUri()->getPath(), strtolower($request->getMethod()));

        try {
            $contract->validate($operation, $response);
        } catch (NoPath|NoOperation) {
            // Route ou méthode absente du contrat : seule une erreur 401, 404 ou 405 est acceptable.
            self::assertContains($response->getStatusCode(), [401, 404, 405], "Opération absente du contrat : {$operation}");
            self::assertIsProblem($contract, $response);
        } catch (ValidationFailed $exception) {
            $cause = $exception->getPrevious()?->getMessage() ?? '';
            self::fail("Réponse non conforme au contrat : {$exception->getMessage()} {$cause}");
        }
    }

    private static function assertIsProblem(ResponseValidator $contract, ResponseInterface $response): void
    {
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'), 'Content-Type d\'erreur inattendu');

        $schema = $contract->getSchema()->components->schemas['Problem'] ?? null;
        self::assertInstanceOf(Schema::class, $schema);

        try {
            (new SchemaValidator())->validate(
                json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR),
                $schema,
            );
        } catch (SchemaMismatch $exception) {
            self::fail("Erreur non conforme au schéma Problem : {$exception->getMessage()}");
        }
    }
}
