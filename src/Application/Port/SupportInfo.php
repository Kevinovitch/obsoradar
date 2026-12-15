<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

use Obsoradar\Domain\SupportStatus;

final readonly class SupportInfo
{
    private function __construct(
        public ?SupportStatus $status,
        public ?\DateTimeImmutable $endOfSupport,
        public bool $sourceAvailable,
    ) {}

    /** @param \DateTimeImmutable|null $endOfSupport dernier jour de support, null si aucune fin n'est annoncée */
    public static function known(SupportStatus $status, ?\DateTimeImmutable $endOfSupport): self
    {
        return new self($status, $endOfSupport, true);
    }

    public static function unknown(): self
    {
        return new self(null, null, true);
    }

    public static function unavailable(): self
    {
        return new self(null, null, false);
    }
}
