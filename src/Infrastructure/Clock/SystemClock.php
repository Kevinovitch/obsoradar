<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Clock;

use Obsoradar\Application\Port\Clock;

final readonly class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
