<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final readonly class PackageName
{
    private const string COMPOSER_PATTERN = '#^[a-z0-9]([_.-]?[a-z0-9]++)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]++)*$#D';

    // Les majuscules restent permises : d'anciens paquets npm en contiennent (« JSONStream »).
    private const string NPM_PATTERN = '#^(@[a-z0-9~-][a-z0-9._~-]*/)?[a-z0-9~-][a-z0-9._~-]*$#Di';

    private function __construct(
        public Ecosystem $ecosystem,
        public string $value,
    ) {}

    public static function fromString(Ecosystem $ecosystem, string $value): self
    {
        $pattern = match ($ecosystem) {
            Ecosystem::Composer => self::COMPOSER_PATTERN,
            Ecosystem::Npm => self::NPM_PATTERN,
        };

        if (preg_match($pattern, $value) !== 1) {
            throw InvalidPackageName::from($ecosystem, $value);
        }

        return new self($ecosystem, $value);
    }

    public function equals(self $other): bool
    {
        return $this->ecosystem === $other->ecosystem && $this->value === $other->value;
    }
}
