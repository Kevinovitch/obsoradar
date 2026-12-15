<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final class InvalidRiskScore extends \InvalidArgumentException
{
    public static function from(int $value): self
    {
        return new self(sprintf('Un score de risque va de %d à %d, %d reçu.', RiskScore::MIN, RiskScore::MAX, $value));
    }
}
