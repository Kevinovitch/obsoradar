<?php

declare(strict_types=1);

use Obsoradar\Infrastructure\Http\ApplicationFactory;

require __DIR__ . '/../vendor/autoload.php';

$env = static function (string $name, string $default = ''): string {
    $value = getenv($name);

    return is_string($value) && $value !== '' ? $value : $default;
};

ApplicationFactory::create(
    version: $env('APP_VERSION', 'dev'),
    demoEmail: $env('DEMO_EMAIL'),
    demoPasswordHash: $env('DEMO_PASSWORD_HASH'),
    jwtSecret: $env('JWT_SECRET'),
)->run();
