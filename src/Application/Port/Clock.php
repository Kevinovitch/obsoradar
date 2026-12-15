<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

interface Clock
{
    public function now(): \DateTimeImmutable;
}
