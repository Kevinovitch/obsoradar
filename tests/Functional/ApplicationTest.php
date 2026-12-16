<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Functional;

use Obsoradar\Infrastructure\Http\ApplicationFactory;
use Obsoradar\Infrastructure\Http\HealthController;
use Obsoradar\Infrastructure\Http\ProblemDetailsErrorHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\AssertionFailedError;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Response;

#[CoversClass(ApplicationFactory::class)]
#[CoversClass(HealthController::class)]
#[CoversClass(ProblemDetailsErrorHandler::class)]
final class ApplicationTest extends FunctionalTestCase
{
    public function testLeHealthcheckRepond200(): void
    {
        $response = self::send('GET', '/v1/health');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['status' => 'ok', 'version' => self::VERSION], self::decode($response));
    }

    public function testLeHealthcheckAccepteLaVersionDev(): void
    {
        $response = self::send('GET', '/v1/health', app: self::app('dev'));

        self::assertSame(['status' => 'ok', 'version' => 'dev'], self::decode($response));
    }

    public function testUneRouteInconnueRenvoie404(): void
    {
        $response = self::send('GET', '/v1/inconnue', ['Authorization' => self::bearer()]);

        self::assertProblem($response, 404, 'Not Found');
    }

    public function testUneRouteSansPrefixeRenvoie404(): void
    {
        $response = self::send('GET', '/health', ['Authorization' => self::bearer()]);

        self::assertProblem($response, 404, 'Not Found');
    }

    /** @return iterable<string, array{string}> */
    public static function methodesNonAutorisees(): iterable
    {
        yield 'DELETE' => ['DELETE'];
        yield 'OPTIONS, que Slim passerait en 200' => ['OPTIONS'];
    }

    #[DataProvider('methodesNonAutorisees')]
    public function testUneMethodeNonAutoriseeRenvoie405(string $method): void
    {
        $response = self::send($method, '/v1/health');

        self::assertProblem($response, 405, 'Method Not Allowed');
        self::assertSame('GET', $response->getHeaderLine('Allow'));
    }

    public function testUneErreurInterneNeFuitPas(): void
    {
        $app = self::app();
        // Remplace le contrôleur d'une route du contrat par une panne imprévue.
        $app->getRouteCollector()->getNamedRoute('health')->setCallable(
            static fn(): never => throw new RuntimeException('mot de passe secret'),
        );

        $response = self::send('GET', '/v1/health', app: $app);

        self::assertProblem($response, 500, 'Internal Server Error');
        // Corps exact : ni message, ni trace, ni champ supplémentaire.
        self::assertSame([
            'type' => 'about:blank',
            'title' => 'Internal Server Error',
            'status' => 500,
            'detail' => 'An unexpected error occurred.',
        ], self::decode($response));
    }

    public function testLeFormatNeDependPasDeLEnTeteAccept(): void
    {
        $response = self::send('GET', '/v1/inconnue', ['Authorization' => self::bearer(), 'Accept' => 'text/html']);

        self::assertProblem($response, 404, 'Not Found');
    }

    /** @return iterable<string, array{string, ResponseInterface, string}> */
    public static function reponsesHorsContrat(): iterable
    {
        yield 'corps non conforme' => ['/v1/health', self::json(200, 'application/json', '{"status":"ko","version":"abc1234"}'), 'Réponse non conforme au contrat'];
        yield 'version absente' => ['/v1/health', self::json(200, 'application/json', '{"status":"ok"}'), 'Réponse non conforme au contrat'];
        yield 'version mal formée' => ['/v1/health', self::json(200, 'application/json', '{"status":"ok","version":"1.0"}'), 'Réponse non conforme au contrat'];
        yield 'succès absent du contrat' => ['/v1/inconnue', self::json(200, 'application/json', '{}'), 'Opération absente du contrat'];
        yield 'erreur incomplète' => ['/v1/inconnue', self::json(404, 'application/problem+json', '{"status":404}'), 'Erreur non conforme au schéma Problem'];
        yield 'erreur au mauvais format' => ['/v1/inconnue', self::json(404, 'application/json', '{}'), 'Content-Type d\'erreur inattendu'];
    }

    #[DataProvider('reponsesHorsContrat')]
    public function testLeContratRejetteUneReponseNonConforme(string $path, ResponseInterface $response, string $reason): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', $path);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage($reason);

        self::assertResponseMatchesContract($request, $response);
    }

    private static function json(int $status, string $contentType, string $body): ResponseInterface
    {
        $response = (new Response($status))->withHeader('Content-Type', $contentType);
        $response->getBody()->write($body);

        return $response;
    }
}
