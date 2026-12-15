<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

use Obsoradar\Domain\PackageName;

interface PackageRegistry
{
    /** Ne lève pas d'erreur si la source est en panne : le résultat le signale. */
    public function infoOf(PackageName $name): PackageInfo;
}
