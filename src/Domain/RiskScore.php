<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final readonly class RiskScore
{
    public const int MIN = 0;
    public const int MAX = 100;

    private function __construct(public int $value) {}

    public static function fromInt(int $value): self
    {
        if ($value < self::MIN || $value > self::MAX) {
            throw InvalidRiskScore::from($value);
        }

        return new self($value);
    }

    public function grade(): string
    {
        return match (true) {
            $this->value >= 80 => 'E',
            $this->value >= 60 => 'D',
            $this->value >= 40 => 'C',
            $this->value >= 20 => 'B',
            default => 'A',
        };
    }
}
