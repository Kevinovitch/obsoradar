<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

use Composer\Semver\Comparator;
use Composer\Semver\VersionParser;

final readonly class Version
{
    private function __construct(
        public string $value,
        private string $normalized,
    ) {}

    public static function fromString(string $value): self
    {
        try {
            $normalized = (new VersionParser())->normalize($value);
        } catch (\UnexpectedValueException $exception) {
            throw InvalidVersion::from($value, $exception);
        }

        // Une branche (« dev-main ») est acceptée par composer/semver, mais n'a pas de version majeure.
        if (!ctype_digit($normalized[0])) {
            throw InvalidVersion::from($value);
        }

        return new self($value, $normalized);
    }

    public function major(): int
    {
        return (int) $this->normalized;
    }

    /** Nombre de versions majeures de retard sur $latest, 0 si cette version est en avance. */
    public function majorsBehind(self $latest): int
    {
        return max(0, $latest->major() - $this->major());
    }

    public function isLessThan(self $other): bool
    {
        return Comparator::lessThan($this->normalized, $other->normalized);
    }

    public function equals(self $other): bool
    {
        return Comparator::equalTo($this->normalized, $other->normalized);
    }
}
