<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Infrastructure\Clock;

use Obsoradar\Infrastructure\Clock\SystemClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SystemClock::class)]
final class SystemClockTest extends TestCase
{
    public function testDonneLHeureCourante(): void
    {
        $before = new \DateTimeImmutable();
        $now = (new SystemClock())->now();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual(new \DateTimeImmutable(), $now);
    }
}
