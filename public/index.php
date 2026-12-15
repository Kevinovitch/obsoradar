<?php

declare(strict_types=1);

use Obsoradar\Infrastructure\Http\ApplicationFactory;

require __DIR__ . '/../vendor/autoload.php';

$version = getenv('APP_VERSION');

ApplicationFactory::create(is_string($version) && $version !== '' ? $version : 'dev')->run();
