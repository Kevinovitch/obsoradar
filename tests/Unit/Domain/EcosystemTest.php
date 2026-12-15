<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Ecosystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Ecosystem::class)]
final class EcosystemTest extends TestCase
{
    #[TestWith(['composer', Ecosystem::Composer])]
    #[TestWith(['npm', Ecosystem::Npm])]
    #[TestWith(['pypi', null])]
    public function testSeulsComposerEtNpmSontConnus(string $value, ?Ecosystem $expected): void
    {
        self::assertSame($expected, Ecosystem::tryFrom($value));
    }
}
