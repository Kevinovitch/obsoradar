<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final readonly class AnalysisCompleted
{
    public function __construct(
        public string $analysisId,
        public Ecosystem $ecosystem,
        public int $dependencyCount,
        public int $criticalRiskCount,
        public int $durationMs,
    ) {}
}
