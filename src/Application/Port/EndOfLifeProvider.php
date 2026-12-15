<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\Version;

interface EndOfLifeProvider
{
    /** Ne lève pas d'erreur si la source est en panne : le résultat le signale. */
    public function supportOf(PackageName $name, Version $version): SupportInfo;
}
