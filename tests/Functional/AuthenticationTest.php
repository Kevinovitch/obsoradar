<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Functional;

use Obsoradar\Infrastructure\Http\ApplicationFactory;
use Obsoradar\Infrastructure\Http\AuthenticationMiddleware;
use Obsoradar\Infrastructure\Http\ProblemDetailsErrorHandler;
use Obsoradar\Infrastructure\Http\TokenController;
use Obsoradar\Infrastructure\Http\UnprocessableRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

#[CoversClass(ApplicationFactory::class)]
#[CoversClass(AuthenticationMiddleware::class)]
#[CoversClass(ProblemDetailsErrorHandler::class)]
#[CoversClass(TokenController::class)]
#[CoversClass(UnprocessableRequest::class)]
final class AuthenticationTest extends FunctionalTestCase
{
    public function testConnexionReussie(): void
    {
        $response = self::login(['email' => self::EMAIL, 'password' => self::password()]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        $body = self::decode($response);
        self::assertSame('Bearer', $body['token_type'] ?? null);
        self::assertSame(3600, $body['expires_in'] ?? null);

        // Le jeton reçu ouvre une route protégée : 404 tant que la route n'existe pas (OBSO-27).
        self::assertIsString($body['access_token'] ?? null);
        $response = self::send('GET', '/v1/analyses', ['Authorization' => "Bearer {$body['access_token']}"]);
        self::assertNotSame(401, $response->getStatusCode());
    }

    public function testMauvaisIdentifiantsSansPreciserLeChampFaux(): void
    {
        $wrongPassword = self::login(['email' => self::EMAIL, 'password' => 'faux']);
        $wrongEmail = self::login(['email' => 'autre@obsoradar.dev', 'password' => self::password()]);

        self::assertProblem($wrongPassword, 401, 'Unauthorized');
        self::assertSame('Bearer', $wrongPassword->getHeaderLine('WWW-Authenticate'));
        self::assertSame(self::decode($wrongPassword), self::decode($wrongEmail));
        self::assertSame('Invalid credentials.', self::decode($wrongPassword)['detail'] ?? null);
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> */
    public static function champsInvalides(): iterable
    {
        yield 'password absent' => [['email' => self::EMAIL], ['#/password']];
        yield 'password vide' => [['email' => self::EMAIL, 'password' => ''], ['#/password']];
        yield 'password non textuel' => [['email' => self::EMAIL, 'password' => 123], ['#/password']];
        yield 'email absent' => [['password' => 'x'], ['#/email']];
        yield 'aucun champ' => [[], ['#/email', '#/password']];
    }

    /**
     * @param array<string, mixed> $body
     * @param list<string>         $pointers
     */
    #[DataProvider('champsInvalides')]
    public function testUnChampInvalideRenvoie422(array $body, array $pointers): void
    {
        $response = self::login($body);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));
        $errors = self::decode($response)['errors'] ?? null;
        self::assertIsArray($errors);
        self::assertSame($pointers, array_column($errors, 'pointer'));
    }

    /** @return iterable<string, array{string}> */
    public static function corpsIllisibles(): iterable
    {
        yield 'vide' => [''];
        yield 'JSON invalide' => ['{"email":'];
        yield 'JSON sans objet' => ['"texte"'];
    }

    #[DataProvider('corpsIllisibles')]
    public function testUnCorpsIllisibleRenvoie400(string $body): void
    {
        self::assertProblem(self::send('POST', '/v1/auth/token', body: $body), 400, 'Bad Request');
    }

    public function testUneRouteProtegeeSansJetonRenvoie401(): void
    {
        $response = self::send('GET', '/v1/analyses');

        self::assertProblem($response, 401, 'Unauthorized');
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testUnJetonDe61MinutesEstExpire(): void
    {
        $response = self::send('GET', '/v1/analyses', ['Authorization' => self::bearer('61 minutes')]);

        self::assertProblem($response, 401, 'Unauthorized');
    }

    /** Témoin du test précédent : la route n'existe pas encore (OBSO-27), donc un jeton valide donne 404. */
    public function testUnJetonDe59MinutesEstAccepte(): void
    {
        $response = self::send('GET', '/v1/analyses', ['Authorization' => self::bearer('59 minutes')]);

        self::assertNotSame(401, $response->getStatusCode());
    }

    /** @return iterable<string, array{string}> */
    public static function entetesInvalides(): iterable
    {
        yield 'vide' => [''];
        yield 'schéma seul' => ['Bearer'];
        yield 'autre schéma' => ['Basic ZGVtbzpkZW1v'];
        yield 'jeton illisible' => ['Bearer abc'];
        yield 'deux jetons' => ['Bearer abc, Bearer def'];
    }

    #[DataProvider('entetesInvalides')]
    public function testUnEnTeteInvalideRenvoie401(string $authorization): void
    {
        $response = self::send('GET', '/v1/analyses', ['Authorization' => $authorization]);

        self::assertProblem($response, 401, 'Unauthorized');
    }

    /** @return iterable<string, array{string}> */
    public static function variantesDUnCheminPublic(): iterable
    {
        yield 'barre finale' => ['/v1/health/'];
        yield 'majuscules' => ['/v1/Health'];
        yield 'sous-chemin' => ['/v1/auth/token/x'];
    }

    #[DataProvider('variantesDUnCheminPublic')]
    public function testSeulsLesCheminsPublicsExactsSontOuverts(string $path): void
    {
        self::assertProblem(self::send('GET', $path), 401, 'Unauthorized');
    }

    public function testSansSecretsLeHealthcheckRepondMaisPasLaConnexion(): void
    {
        $app = ApplicationFactory::create(self::VERSION);
        $body = json_encode(['email' => self::EMAIL, 'password' => 'x'], JSON_THROW_ON_ERROR);

        self::assertSame(200, self::send('GET', '/v1/health', app: $app)->getStatusCode());
        self::assertProblem(self::send('POST', '/v1/auth/token', body: $body, app: $app), 500, 'Internal Server Error');
    }

    public function testLeMotDePasseNApparaitPasDansLeJournal(): void
    {
        $log = tempnam(sys_get_temp_dir(), 'obso');
        self::assertIsString($log);
        $previousLog = ini_set('error_log', $log);
        $previousIgnoreArgs = ini_set('zend.exception_ignore_args', '0');

        try {
            self::login(['email' => self::EMAIL, 'password' => 'motfaux']);
            $content = (string) file_get_contents($log);
        } finally {
            ini_set('error_log', (string) $previousLog);
            ini_set('zend.exception_ignore_args', (string) $previousIgnoreArgs);
            unlink($log);
        }

        self::assertStringContainsString('IssueAccessToken', $content);
        self::assertStringNotContainsString('motfaux', $content);
    }

    /** @param array<string, mixed> $body */
    private static function login(array $body): ResponseInterface
    {
        return self::send('POST', '/v1/auth/token', ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
