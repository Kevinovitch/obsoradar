<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

use Obsoradar\Domain\Analysis;

interface AnalysisRepository
{
    public function save(Analysis $analysis): void;

    /** @return Analysis|null null si elle n'existe pas ou appartient à un autre utilisateur */
    public function find(string $userId, string $analysisId): ?Analysis;
}
