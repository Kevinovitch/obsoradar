<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\InvalidRiskScore;
use Obsoradar\Domain\RiskScore;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RiskScore::class)]
#[CoversClass(InvalidRiskScore::class)]
final class RiskScoreTest extends TestCase
{
    #[TestWith([85, 'E'])]
    #[TestWith([10, 'A'])]
    #[TestWith([0, 'A'])]
    #[TestWith([19, 'A'])]
    #[TestWith([20, 'B'])]
    #[TestWith([39, 'B'])]
    #[TestWith([40, 'C'])]
    #[TestWith([59, 'C'])]
    #[TestWith([60, 'D'])]
    #[TestWith([79, 'D'])]
    #[TestWith([80, 'E'])]
    #[TestWith([100, 'E'])]
    public function testNoteDuScore(int $value, string $grade): void
    {
        $score = RiskScore::fromInt($value);

        self::assertSame($value, $score->value);
        self::assertSame($grade, $score->grade());
    }

    #[TestWith([-1])]
    #[TestWith([101])]
    public function testUnScoreHorsBornesEstRefuse(int $value): void
    {
        $this->expectException(InvalidRiskScore::class);

        RiskScore::fromInt($value);
    }
}
