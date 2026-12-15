<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return (new Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS' => true,
        '@PER-CS:risky' => true,
        'declare_strict_types' => true,
    ])
    ->setCacheFile(__DIR__ . '/.cache/php-cs-fixer.json')
    ->setFinder((new Finder())->in([__DIR__ . '/public', __DIR__ . '/src', __DIR__ . '/tests'])->append([__FILE__]));
