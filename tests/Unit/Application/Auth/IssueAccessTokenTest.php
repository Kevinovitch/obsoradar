<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Application\Auth;

use Obsoradar\Application\Auth\InvalidCredentials;
use Obsoradar\Application\Auth\IssueAccessToken;
use Obsoradar\Application\Port\AccessTokens;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IssueAccessToken::class)]
#[CoversClass(InvalidCredentials::class)]
final class IssueAccessTokenTest extends TestCase
{
    private const string EMAIL = 'demo@obsoradar.dev';

    public function testEmetUnJetonDUneHeurePourLeCompte(): void
    {
        self::assertSame('demo@obsoradar.dev pendant 3600 s', $this->useCase()(self::EMAIL, 'correct'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function mauvaisIdentifiants(): iterable
    {
        yield 'mot de passe faux' => [self::EMAIL, 'faux'];
        yield 'e-mail faux' => ['autre@obsoradar.dev', 'correct'];
        yield 'tout est faux' => ['autre@obsoradar.dev', 'faux'];
        yield 'vides' => ['', ''];
    }

    #[DataProvider('mauvaisIdentifiants')]
    public function testRefuseDeMauvaisIdentifiants(string $email, string $password): void
    {
        $this->expectException(InvalidCredentials::class);

        $this->useCase()($email, $password);
    }

    /** @return iterable<string, array{string, string}> */
    public static function configurationsIncompletes(): iterable
    {
        yield 'sans e-mail' => ['', 'hash'];
        yield 'sans hash' => [self::EMAIL, ''];
    }

    #[DataProvider('configurationsIncompletes')]
    public function testUnCompteNonConfigureEstUnePanne(string $email, string $hash): void
    {
        $this->expectException(\LogicException::class);

        (new IssueAccessToken($email, $hash, $this->tokens()))($email, '');
    }

    private function useCase(): IssueAccessToken
    {
        return new IssueAccessToken(self::EMAIL, password_hash('correct', PASSWORD_BCRYPT, ['cost' => 4]), $this->tokens());
    }

    private function tokens(): AccessTokens
    {
        return new class implements AccessTokens {
            public function issue(string $subject, int $lifetimeInSeconds): string
            {
                return "{$subject} pendant {$lifetimeInSeconds} s";
            }

            public function isValid(string $token): bool
            {
                return false;
            }
        };
    }
}
