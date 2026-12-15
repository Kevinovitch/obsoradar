<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final class InvalidPackageName extends \InvalidArgumentException
{
    public static function from(Ecosystem $ecosystem, string $value): self
    {
        return new self(sprintf('« %s » n\'est pas un nom de paquet %s valide.', $value, $ecosystem->value));
    }
}
