<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final class InvalidVersion extends \InvalidArgumentException
{
    public static function from(string $value, ?\Throwable $previous = null): self
    {
        return new self(sprintf('« %s » n\'est pas une version comparable.', $value), previous: $previous);
    }
}
