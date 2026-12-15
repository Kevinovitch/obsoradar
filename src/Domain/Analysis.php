<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

final class Analysis
{
    private const string CRITICAL_GRADE = 'E';

    /** @var list<AnalysisCompleted> */
    private array $events = [];

    /** @param list<Dependency> $dependencies */
    private function __construct(
        public readonly string $id,
        public readonly string $userId,
        public readonly Ecosystem $ecosystem,
        public readonly array $dependencies,
        public readonly \DateTimeImmutable $startedAt,
        public readonly \DateTimeImmutable $completedAt,
    ) {}

    /** @param list<Dependency> $dependencies */
    public static function complete(
        string $id,
        string $userId,
        Ecosystem $ecosystem,
        array $dependencies,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $completedAt,
    ): self {
        $analysis = new self($id, $userId, $ecosystem, $dependencies, $startedAt, $completedAt);
        $analysis->events[] = new AnalysisCompleted(
            $id,
            $ecosystem,
            count($dependencies),
            $analysis->criticalRiskCount(),
            (int) $completedAt->format('Uv') - (int) $startedAt->format('Uv'),
        );

        return $analysis;
    }

    /**
     * Dépendances à traiter, de la plus risquée à la moins risquée, puis par nom. Celles sans risque sont exclues.
     *
     * @return list<Dependency>
     */
    public function migrationPlan(): array
    {
        $plan = array_filter(
            $this->dependencies,
            static fn(Dependency $dependency): bool => $dependency->score()->value > RiskScore::MIN,
        );

        usort($plan, static fn(Dependency $a, Dependency $b): int => [$b->score()->value, $a->package->name->value]
            <=> [$a->score()->value, $b->package->name->value]);

        return $plan;
    }

    /**
     * Rend les événements enregistrés et les oublie, pour qu'ils ne soient distribués qu'une fois.
     *
     * @return list<AnalysisCompleted>
     */
    public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    private function criticalRiskCount(): int
    {
        return count(array_filter(
            $this->dependencies,
            static fn(Dependency $dependency): bool => $dependency->score()->grade() === self::CRITICAL_GRADE,
        ));
    }
}
