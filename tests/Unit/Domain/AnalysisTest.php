<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Analysis;
use Obsoradar\Domain\AnalysisCompleted;
use Obsoradar\Domain\Dependency;
use Obsoradar\Domain\Ecosystem;
use Obsoradar\Domain\InstalledPackage;
use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\Severity;
use Obsoradar\Domain\SupportStatus;
use Obsoradar\Domain\Version;
use Obsoradar\Domain\Vulnerability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Analysis::class)]
#[CoversClass(AnalysisCompleted::class)]
final class AnalysisTest extends TestCase
{
    public function testLePlanEstTrieParScoreDecroissant(): void
    {
        $analysis = self::analysisOf(self::score20('acme/vingt'), self::score80('acme/quatre-vingts'), self::score50('acme/cinquante'));

        self::assertSame([80, 50, 20], array_map(
            static fn(Dependency $dependency): int => $dependency->score()->value,
            $analysis->migrationPlan(),
        ));
    }

    public function testAScoreEgalLePlanSuitLOrdreAlphabetique(): void
    {
        $analysis = self::analysisOf(self::score20('acme/b'), self::score20('acme/c'), self::score20('acme/a'));

        self::assertSame(['acme/a', 'acme/b', 'acme/c'], self::plannedNames($analysis));
    }

    public function testLePlanExclutLesDependancesSansRisque(): void
    {
        $analysis = self::analysisOf(new Dependency(self::package('acme/saine')), self::score20('acme/abandonnee'));

        self::assertSame(['acme/abandonnee'], self::plannedNames($analysis));
        self::assertCount(2, $analysis->dependencies);
    }

    public function testUneAnalyseTermineeEnregistreUnEvenement(): void
    {
        $analysis = self::analysisOf(self::score20('acme/vingt'), self::score80('acme/quatre-vingts'), self::score50('acme/cinquante'));

        self::assertEquals(
            [new AnalysisCompleted('analyse-1', Ecosystem::Composer, 3, 1, 1250)],
            $analysis->releaseEvents(),
        );
    }

    public function testLEvenementNEstLibereQuUneFois(): void
    {
        $analysis = self::analysisOf(self::score20('acme/vingt'));

        self::assertCount(1, $analysis->releaseEvents());
        self::assertSame([], $analysis->releaseEvents());
    }

    public function testUneAnalyseSansDependance(): void
    {
        $analysis = self::analysisOf();

        self::assertSame([], $analysis->migrationPlan());
        self::assertEquals(
            [new AnalysisCompleted('analyse-1', Ecosystem::Composer, 0, 0, 1250)],
            $analysis->releaseEvents(),
        );
    }

    private static function analysisOf(Dependency ...$dependencies): Analysis
    {
        return Analysis::complete(
            'analyse-1',
            'demo@obsoradar.dev',
            Ecosystem::Composer,
            array_values($dependencies),
            new \DateTimeImmutable('2026-12-15T10:00:00.900+00:00'),
            new \DateTimeImmutable('2026-12-15T10:00:02.150+00:00'),
        );
    }

    /** @return list<string> */
    private static function plannedNames(Analysis $analysis): array
    {
        return array_map(
            static fn(Dependency $dependency): string => $dependency->package->name->value,
            $analysis->migrationPlan(),
        );
    }

    private static function score20(string $name): Dependency
    {
        return new Dependency(self::package($name), abandoned: true);
    }

    private static function score50(string $name): Dependency
    {
        return new Dependency(self::package($name), vulnerabilities: [new Vulnerability('GHSA-critique', Severity::Critical)]);
    }

    private static function score80(string $name): Dependency
    {
        return new Dependency(
            self::package($name),
            supportStatus: SupportStatus::EndOfLife,
            vulnerabilities: [new Vulnerability('GHSA-critique', Severity::Critical)],
        );
    }

    private static function package(string $name): InstalledPackage
    {
        return new InstalledPackage(PackageName::fromString(Ecosystem::Composer, $name), Version::fromString('1.0.0'));
    }
}
