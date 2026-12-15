<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Ecosystem;
use Obsoradar\Domain\InstalledPackage;
use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InstalledPackage::class)]
final class InstalledPackageTest extends TestCase
{
    public function testDeuxVersionsDuMemePaquetOntDesIdentifiantsDistincts(): void
    {
        $name = PackageName::fromString(Ecosystem::Npm, '@angular/core');

        self::assertSame('npm:@angular/core@8.2.14', new InstalledPackage($name, Version::fromString('8.2.14'))->id());
        self::assertSame('npm:@angular/core@9.0.0', new InstalledPackage($name, Version::fromString('9.0.0'))->id());
    }
}
