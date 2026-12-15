<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Application\Port;

use Obsoradar\Application\Port\PackageInfo;
use Obsoradar\Domain\Ecosystem;
use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\Version;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PackageInfo::class)]
final class PackageInfoTest extends TestCase
{
    public function testPaquetAbandonneAvecRemplacant(): void
    {
        $latestVersion = Version::fromString('3.1.1');
        $replacement = PackageName::fromString(Ecosystem::Composer, 'laminas/laminas-mvc');
        $info = PackageInfo::known($latestVersion, abandoned: true, replacement: $replacement);

        self::assertSame($latestVersion, $info->latestVersion);
        self::assertTrue($info->abandoned);
        self::assertSame($replacement, $info->replacement);
        self::assertTrue($info->sourceAvailable);
    }

    public function testInconnuEtIndisponibleSontDistincts(): void
    {
        self::assertNull(PackageInfo::unknown()->latestVersion);
        self::assertTrue(PackageInfo::unknown()->sourceAvailable);
        self::assertNull(PackageInfo::unavailable()->latestVersion);
        self::assertFalse(PackageInfo::unavailable()->sourceAvailable);
    }
}
