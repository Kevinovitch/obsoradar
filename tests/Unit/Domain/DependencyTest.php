<?php

declare(strict_types=1);

namespace Obsoradar\Tests\Unit\Domain;

use Obsoradar\Domain\Dependency;
use Obsoradar\Domain\Ecosystem;
use Obsoradar\Domain\InstalledPackage;
use Obsoradar\Domain\PackageName;
use Obsoradar\Domain\RiskReason;
use Obsoradar\Domain\Severity;
use Obsoradar\Domain\SupportStatus;
use Obsoradar\Domain\Version;
use Obsoradar\Domain\Vulnerability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Dependency::class)]
#[CoversClass(Vulnerability::class)]
final class DependencyTest extends TestCase
{
    #[TestWith(['2.7.15', 50])]
    #[TestWith(['3.1.0', 55])]
    public function testScoreDUneDependanceARisque(string $latestVersion, int $expected): void
    {
        $dependency = new Dependency(
            self::zendMvc(),
            latestVersion: Version::fromString($latestVersion),
            abandoned: true,
            replacement: PackageName::fromString(Ecosystem::Composer, 'laminas/laminas-mvc'),
            vulnerabilities: [new Vulnerability('GHSA-haute', Severity::High)],
        );

        self::assertSame($expected, $dependency->score()->value);
    }

    /** @param list<RiskReason> $reasons */
    #[DataProvider('bareme')]
    public function testBareme(Dependency $dependency, int $score, array $reasons): void
    {
        self::assertSame($score, $dependency->score()->value);
        self::assertSame($reasons, $dependency->riskReasons());
    }

    /** @return iterable<string, array{Dependency, int, list<RiskReason>}> */
    public static function bareme(): iterable
    {
        $package = self::zendMvc();
        $critical = new Vulnerability('GHSA-critique', Severity::Critical);
        $high = new Vulnerability('GHSA-haute', Severity::High);
        $medium = new Vulnerability('GHSA-moyenne', Severity::Medium);
        $low = new Vulnerability('GHSA-basse', Severity::Low);

        yield 'données inconnues' => [new Dependency($package), 0, []];
        yield 'vulnérabilité critique' => [
            new Dependency($package, vulnerabilities: [$critical]), 50, [RiskReason::CriticalVulnerability],
        ];
        yield 'vulnérabilité haute' => [
            new Dependency($package, vulnerabilities: [$high]), 30, [RiskReason::HighVulnerability],
        ];
        yield 'vulnérabilités moyenne et basse' => [new Dependency($package, vulnerabilities: [$medium, $low]), 0, []];
        yield 'seule la plus grave compte' => [
            new Dependency($package, vulnerabilities: [$high, $critical, $critical]),
            50,
            [RiskReason::CriticalVulnerability],
        ];
        yield 'deux vulnérabilités hautes' => [
            new Dependency($package, vulnerabilities: [$high, $high]), 30, [RiskReason::HighVulnerability],
        ];
        yield 'fin de support' => [
            new Dependency($package, supportStatus: SupportStatus::EndOfLife), 30, [RiskReason::EndOfLife],
        ];
        yield 'fin de support proche' => [new Dependency($package, supportStatus: SupportStatus::EndingSoon), 0, []];
        yield 'paquet abandonné' => [new Dependency($package, abandoned: true), 20, [RiskReason::Abandoned]];
        yield 'version installée en avance' => [
            new Dependency($package, latestVersion: Version::fromString('1.0.0')), 0, [],
        ];
        yield 'trois versions majeures de retard' => [
            new Dependency($package, latestVersion: Version::fromString('5.0.0')), 15, [RiskReason::MajorVersionsBehind],
        ];
        yield 'retard plafonné à 20' => [
            new Dependency($package, latestVersion: Version::fromString('12.0.0')), 20, [RiskReason::MajorVersionsBehind],
        ];
        yield 'score plafonné à 100' => [
            new Dependency(
                $package,
                latestVersion: Version::fromString('12.0.0'),
                abandoned: true,
                supportStatus: SupportStatus::EndOfLife,
                vulnerabilities: [$critical],
            ),
            100,
            [
                RiskReason::CriticalVulnerability,
                RiskReason::EndOfLife,
                RiskReason::Abandoned,
                RiskReason::MajorVersionsBehind,
            ],
        ];
    }

    private static function zendMvc(): InstalledPackage
    {
        return new InstalledPackage(
            PackageName::fromString(Ecosystem::Composer, 'zendframework/zend-mvc'),
            Version::fromString('2.7.15'),
        );
    }
}
