<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

enum RiskReason: string
{
    case CriticalVulnerability = 'CRITICAL_VULNERABILITY';
    case HighVulnerability = 'HIGH_VULNERABILITY';
    case EndOfLife = 'END_OF_LIFE';
    case Abandoned = 'ABANDONED';
    case MajorVersionsBehind = 'MAJOR_VERSIONS_BEHIND';
}
