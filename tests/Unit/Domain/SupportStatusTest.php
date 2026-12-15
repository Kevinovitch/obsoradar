<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\SupportStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(SupportStatus::class)]
final class SupportStatusTest extends TestCase
{
    #[TestWith(['2026-12-14', SupportStatus::EndOfLife])]
    #[TestWith(['2026-12-15', SupportStatus::EndingSoon])]
    #[TestWith(['2027-06-14', SupportStatus::EndingSoon])]
    #[TestWith(['2027-06-15', SupportStatus::Supported])]
    public function testStatutSelonLaFinDeSupport(string $endOfSupport, SupportStatus $expected): void
    {
        $today = new \DateTimeImmutable('2026-12-15 14:30:00');

        self::assertSame($expected, SupportStatus::fromEndOfSupport(new \DateTimeImmutable($endOfSupport), $today));
    }

    public function testSansFinAnnonceeLeSupportContinue(): void
    {
        self::assertSame(
            SupportStatus::Supported,
            SupportStatus::fromEndOfSupport(null, new \DateTimeImmutable('2026-12-15')),
        );
    }
}
