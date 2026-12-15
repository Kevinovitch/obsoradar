<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

enum Ecosystem: string
{
    case Composer = 'composer';
    case Npm = 'npm';
}
