<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\Version;

final readonly class PackageInfo
{
    private function __construct(
        public ?Version $latestVersion,
        public bool $abandoned,
        public ?PackageName $replacement,
        public bool $sourceAvailable,
    ) {}

    /** @param Version|null $latestVersion dernière version stable, null s'il n'y en a pas */
    public static function known(?Version $latestVersion, bool $abandoned = false, ?PackageName $replacement = null): self
    {
        return new self($latestVersion, $abandoned, $replacement, true);
    }

    public static function unknown(): self
    {
        return new self(null, false, null, true);
    }

    public static function unavailable(): self
    {
        return new self(null, false, null, false);
    }
}
