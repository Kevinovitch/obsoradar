<?php

declare(strict_types=1);

use Obsoradar\Infrastructure\Http\ApplicationFactory;

require __DIR__ . '/../vendor/autoload.php';

ApplicationFactory::create()->run();
