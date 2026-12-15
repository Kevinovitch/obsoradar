<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final readonly class Dependency
{
    private const int POINTS_PER_MAJOR_BEHIND = 5;
    private const int MAX_POINTS_FOR_MAJORS_BEHIND = 20;

    /**
     * @param Version|null        $latestVersion null si elle est inconnue
     * @param SupportStatus|null  $supportStatus null s'il est inconnu
     * @param list<Vulnerability> $vulnerabilities
     */
    public function __construct(
        public InstalledPackage $package,
        public ?Version $latestVersion = null,
        public bool $abandoned = false,
        public ?PackageName $replacement = null,
        public ?SupportStatus $supportStatus = null,
        public array $vulnerabilities = [],
    ) {}

    /** Barème : ADR 0011. */
    public function score(): RiskScore
    {
        $points = array_sum(array_map($this->pointsFor(...), $this->riskReasons()));

        return RiskScore::fromInt(min(RiskScore::MAX, $points));
    }

    /** @return list<RiskReason> */
    public function riskReasons(): array
    {
        $reasons = [];

        // Seule la vulnérabilité la plus grave compte.
        if ($this->hasVulnerabilityOf(Severity::Critical)) {
            $reasons[] = RiskReason::CriticalVulnerability;
        } elseif ($this->hasVulnerabilityOf(Severity::High)) {
            $reasons[] = RiskReason::HighVulnerability;
        }

        if ($this->supportStatus === SupportStatus::EndOfLife) {
            $reasons[] = RiskReason::EndOfLife;
        }

        if ($this->abandoned) {
            $reasons[] = RiskReason::Abandoned;
        }

        if ($this->majorsBehind() > 0) {
            $reasons[] = RiskReason::MajorVersionsBehind;
        }

        return $reasons;
    }

    private function pointsFor(RiskReason $reason): int
    {
        return match ($reason) {
            RiskReason::CriticalVulnerability => 50,
            RiskReason::HighVulnerability, RiskReason::EndOfLife => 30,
            RiskReason::Abandoned => 20,
            RiskReason::MajorVersionsBehind => min(
                self::MAX_POINTS_FOR_MAJORS_BEHIND,
                self::POINTS_PER_MAJOR_BEHIND * $this->majorsBehind(),
            ),
        };
    }

    private function majorsBehind(): int
    {
        return $this->latestVersion === null ? 0 : $this->package->version->majorsBehind($this->latestVersion);
    }

    private function hasVulnerabilityOf(Severity $severity): bool
    {
        return array_any(
            $this->vulnerabilities,
            static fn(Vulnerability $vulnerability): bool => $vulnerability->severity === $severity,
        );
    }
}
