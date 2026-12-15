<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Severity;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Severity::class)]
final class SeverityTest extends TestCase
{
    #[TestWith([Severity::Medium, Severity::Low])]
    #[TestWith([Severity::High, Severity::Medium])]
    #[TestWith([Severity::Critical, Severity::High])]
    public function testOrdreDeGravite(Severity $higher, Severity $lower): void
    {
        self::assertTrue($higher->isHigherThan($lower));
        self::assertFalse($lower->isHigherThan($higher));
        self::assertFalse($higher->isHigherThan($higher));
    }
}
