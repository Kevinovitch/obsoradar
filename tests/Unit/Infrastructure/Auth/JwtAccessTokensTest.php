<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Infrastructure\Auth;

use Lcobucci\JWT\Signer\InvalidKeyProvided;
use Obsoradar\Infrastructure\Auth\JwtAccessTokens;
use Obsoradar\Tests\FrozenClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(JwtAccessTokens::class)]
final class JwtAccessTokensTest extends TestCase
{
    private const int NOW = 1_797_422_400;

    private string $secret;

    protected function setUp(): void
    {
        $this->secret = random_bytes(32);
    }

    public function testEmetUnJwtHs256(): void
    {
        [$header, $claims] = explode('.', $this->tokens()->issue('demo', 3600));

        self::assertEquals(['typ' => 'JWT', 'alg' => 'HS256'], self::decode($header));
        self::assertEquals(
            ['sub' => 'demo', 'iat' => self::NOW, 'nbf' => self::NOW, 'exp' => self::NOW + 3600],
            self::decode($claims),
        );
    }

    /** @return iterable<string, array{int, bool}> */
    public static function ages(): iterable
    {
        yield 'à l\'émission' => [0, true];
        yield 'une seconde avant la fin' => [3599, true];
        yield 'à la fin' => [3600, false];
        yield '61 minutes' => [3660, false];
        yield 'émis dans le futur' => [-60, false];
    }

    #[DataProvider('ages')]
    public function testLaValiditeDureUneHeure(int $age, bool $valid): void
    {
        $token = $this->tokens()->issue('demo', 3600);

        self::assertSame($valid, $this->tokens(self::NOW + $age)->isValid($token));
    }

    public function testRefuseUneAutreCle(): void
    {
        $other = new JwtAccessTokens(random_bytes(32), self::clock());

        self::assertFalse($this->tokens()->isValid($other->issue('demo', 3600)));
    }

    public function testRefuseUnContenuModifie(): void
    {
        [$header, , $signature] = explode('.', $this->tokens()->issue('demo', 3600));
        $claims = self::encode(['sub' => 'admin', 'iat' => self::NOW, 'nbf' => self::NOW, 'exp' => self::NOW + 999_999]);

        self::assertFalse($this->tokens()->isValid("{$header}.{$claims}.{$signature}"));
    }

    public function testRefuseLAlgorithmeNone(): void
    {
        [, $claims, $signature] = explode('.', $this->tokens()->issue('demo', 3600));
        $header = self::encode(['typ' => 'JWT', 'alg' => 'none']);

        self::assertFalse($this->tokens()->isValid("{$header}.{$claims}."));
        self::assertFalse($this->tokens()->isValid("{$header}.{$claims}.{$signature}"));
    }

    public function testRefuseUnJetonSigneSansExpiration(): void
    {
        $content = self::encode(['typ' => 'JWT', 'alg' => 'HS256']) . '.' . self::encode(['sub' => 'demo']);
        $signature = self::base64Url(hash_hmac('sha256', $content, $this->secret, true));

        self::assertFalse($this->tokens()->isValid("{$content}.{$signature}"));
    }

    /** @return iterable<string, array{string}> */
    public static function jetonsIllisibles(): iterable
    {
        yield 'vide' => [''];
        yield 'sans structure' => ['abc'];
        yield 'base64 invalide' => ['@@.@@.@@'];
        yield 'JSON invalide' => ['YWJj.YWJj.YWJj'];
        yield 'en-tête sans alg' => ['e30.e30.YWJj'];
        yield 'en-tête scalaire' => ['MQ.e30.YWJj'];
        yield 'contenu scalaire' => [self::encode(['typ' => 'JWT', 'alg' => 'HS256']) . '.MQ.YWJj'];
        yield 'date illisible' => [self::encode(['typ' => 'JWT', 'alg' => 'HS256']) . '.' . self::encode(['exp' => 'demain']) . '.YWJj'];
        yield 'date non scalaire' => [self::encode(['typ' => 'JWT', 'alg' => 'HS256']) . '.' . self::encode(['exp' => [1]]) . '.YWJj'];
        yield 'jeton chiffré' => [self::encode(['typ' => 'JWT', 'alg' => 'HS256', 'enc' => 'x']) . '.e30.YWJj'];
    }

    #[DataProvider('jetonsIllisibles')]
    public function testRefuseUnJetonIllisible(string $token): void
    {
        self::assertFalse($this->tokens()->isValid($token));
    }

    public function testUnSecretAbsentEstUnePanne(): void
    {
        $this->expectException(\LogicException::class);

        (new JwtAccessTokens('', self::clock()))->isValid('');
    }

    public function testUnSecretTropCourtEstUnePanne(): void
    {
        $this->expectException(InvalidKeyProvided::class);

        (new JwtAccessTokens('court', self::clock()))->issue('demo', 3600);
    }

    public function testRefuseUnSujetVide(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->tokens()->issue('', 3600);
    }

    private function tokens(int $now = self::NOW): JwtAccessTokens
    {
        return new JwtAccessTokens($this->secret, self::clock($now));
    }

    private static function clock(int $now = self::NOW): FrozenClock
    {
        return new FrozenClock(new \DateTimeImmutable("@{$now}"));
    }

    /** @param array<string, mixed> $data */
    private static function encode(array $data): string
    {
        return self::base64Url(json_encode($data, JSON_THROW_ON_ERROR));
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function decode(string $part): mixed
    {
        return json_decode((string) base64_decode(strtr($part, '-_', '+/'), true), true, flags: JSON_THROW_ON_ERROR);
    }
}
