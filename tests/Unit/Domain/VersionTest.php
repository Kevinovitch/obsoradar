<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\InvalidVersion;
use Obsoradar\Domain\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Version::class)]
#[CoversClass(InvalidVersion::class)]
final class VersionTest extends TestCase
{
    #[TestWith(['8.2.14', '20.3.0', 12])]
    #[TestWith(['v8.2.14', '20.3.0', 12])]
    #[TestWith(['2.7.15', '2.9.0', 0])]
    #[TestWith(['3.0.0', '2.9.0', 0])]
    public function testEcartDeVersionsMajeures(string $installed, string $latest, int $expected): void
    {
        self::assertSame($expected, Version::fromString($installed)->majorsBehind(Version::fromString($latest)));
    }

    #[TestWith(['pas-une-version'])]
    #[TestWith([''])]
    #[TestWith(['dev-main'])]
    #[TestWith(['1.0.0-next.3'])]
    #[TestWith(['1.0.0-canary.20'])]
    public function testUneVersionNonComparableEstRefusee(string $value): void
    {
        $this->expectException(InvalidVersion::class);
        $this->expectExceptionMessage(sprintf('« %s »', $value));

        Version::fromString($value);
    }

    #[TestWith(['1.9.0', '1.10.0'])]
    #[TestWith(['2.0.0-beta.1', '2.0.0'])]
    public function testComparaisonSemantique(string $lower, string $higher): void
    {
        self::assertTrue(Version::fromString($lower)->isLessThan(Version::fromString($higher)));
        self::assertFalse(Version::fromString($higher)->isLessThan(Version::fromString($lower)));
    }

    public function testEgaliteParValeur(): void
    {
        self::assertTrue(Version::fromString('v1.2')->equals(Version::fromString('1.2.0')));
        self::assertFalse(Version::fromString('1.2.0')->equals(Version::fromString('1.2.1')));
    }

    public function testConserveLaVersionDOrigine(): void
    {
        self::assertSame('v1.2', Version::fromString('v1.2')->value);
    }
}
