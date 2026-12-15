<?php

declare(strict_types=1);

namespace Obsoradar\Domain;

enum SupportStatus: string
{
    case Supported = 'SUPPORTED';
    case EndingSoon = 'ENDING_SOON';
    case EndOfLife = 'END_OF_LIFE';

    /**
     * Compare des jours, sans tenir compte de l'heure : le dernier jour de support est encore couvert.
     *
     * @param \DateTimeImmutable|null $endOfSupport dernier jour de support, null si aucune fin n'est annoncée
     */
    public static function fromEndOfSupport(?\DateTimeImmutable $endOfSupport, \DateTimeImmutable $today): self
    {
        if ($endOfSupport === null) {
            return self::Supported;
        }

        $lastDay = $endOfSupport->format('Y-m-d');

        return match (true) {
            $lastDay < $today->format('Y-m-d') => self::EndOfLife,
            $lastDay < $today->modify('+6 months')->format('Y-m-d') => self::EndingSoon,
            default => self::Supported,
        };
    }
}
