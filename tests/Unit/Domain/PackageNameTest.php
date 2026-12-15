<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Ecosystem;
use Obsoradar\Domain\InvalidPackageName;
use Obsoradar\Domain\PackageName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(PackageName::class)]
#[CoversClass(InvalidPackageName::class)]
final class PackageNameTest extends TestCase
{
    #[TestWith([Ecosystem::Composer, 'zendframework/zend-mvc'])]
    #[TestWith([Ecosystem::Npm, 'rxjs'])]
    #[TestWith([Ecosystem::Npm, '@angular/core'])]
    #[TestWith([Ecosystem::Npm, 'JSONStream'])]
    public function testUnNomValideEstConserve(Ecosystem $ecosystem, string $value): void
    {
        $name = PackageName::fromString($ecosystem, $value);

        self::assertSame($ecosystem, $name->ecosystem);
        self::assertSame($value, $name->value);
    }

    #[TestWith([Ecosystem::Composer, 'zend-mvc'])]
    #[TestWith([Ecosystem::Composer, 'Zendframework/zend-mvc'])]
    #[TestWith([Ecosystem::Composer, '@angular/core'])]
    #[TestWith([Ecosystem::Composer, "zendframework/zend-mvc\n"])]
    #[TestWith([Ecosystem::Npm, ''])]
    #[TestWith([Ecosystem::Npm, 'angular/core'])]
    #[TestWith([Ecosystem::Npm, '../rxjs'])]
    #[TestWith([Ecosystem::Npm, 'nom avec espaces'])]
    public function testUnNomInvalideEstRefuse(Ecosystem $ecosystem, string $value): void
    {
        $this->expectException(InvalidPackageName::class);
        $this->expectExceptionMessage($ecosystem->value);

        PackageName::fromString($ecosystem, $value);
    }

    public function testEgaliteParValeur(): void
    {
        $rxjs = PackageName::fromString(Ecosystem::Npm, 'rxjs');

        self::assertTrue($rxjs->equals(PackageName::fromString(Ecosystem::Npm, 'rxjs')));
        self::assertFalse($rxjs->equals(PackageName::fromString(Ecosystem::Npm, 'zone.js')));
    }
}
