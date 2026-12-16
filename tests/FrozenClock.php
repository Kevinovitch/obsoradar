<?php

declare(strict_types=1);

namespace Obsoradar\Tests;

use Obsoradar\Application\Port\Clock;

final readonly class FrozenClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now) {}

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
