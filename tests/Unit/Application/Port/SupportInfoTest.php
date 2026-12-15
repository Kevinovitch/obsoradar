<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Application\Port;

use Obsoradar\Application\Port\SupportInfo;
use Obsoradar\Domain\SupportStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SupportInfo::class)]
final class SupportInfoTest extends TestCase
{
    public function testStatutConnu(): void
    {
        $endOfSupport = new \DateTimeImmutable('2022-11-28');
        $info = SupportInfo::known(SupportStatus::EndOfLife, $endOfSupport);

        self::assertSame(SupportStatus::EndOfLife, $info->status);
        self::assertSame($endOfSupport, $info->endOfSupport);
        self::assertTrue($info->sourceAvailable);
    }

    public function testInconnuEtIndisponibleSontDistincts(): void
    {
        self::assertNull(SupportInfo::unknown()->status);
        self::assertTrue(SupportInfo::unknown()->sourceAvailable);
        self::assertNull(SupportInfo::unavailable()->status);
        self::assertFalse(SupportInfo::unavailable()->sourceAvailable);
    }
}
