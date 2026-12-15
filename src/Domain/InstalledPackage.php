<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final readonly class InstalledPackage
{
    public function __construct(
        public PackageName $name,
        public Version $version,
    ) {}

    /** Un lockfile npm peut contenir plusieurs versions d'un même paquet : le nom seul ne suffit pas. */
    public function id(): string
    {
        return sprintf('%s:%s@%s', $this->name->ecosystem->value, $this->name->value, $this->version->value);
    }
}
