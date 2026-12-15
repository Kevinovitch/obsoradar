<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

interface Cache
{
    /** @return string|null null si la clé est absente ou expirée */
    public function get(string $key): ?string;

    public function set(string $key, string $value, int $ttlInSeconds): void;
}
