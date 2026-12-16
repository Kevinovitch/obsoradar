<?php

declare(strict_types=1);

namespace Obsoradar\Infrastructure\Auth;

use Lcobucci\JWT\Builder;
use Lcobucci\JWT\Encoding\CannotDecodeContent;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\InvalidTokenStructure;
use Lcobucci\JWT\Token\UnsupportedHeaderFound;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use Obsoradar\Application\Port\AccessTokens;
use Obsoradar\Application\Port\Clock;
use Psr\Clock\ClockInterface;

/** Jetons JWT signés en HS256. */
final readonly class JwtAccessTokens implements AccessTokens
{
    private ClockInterface $clock;

    /** @param string $secret au moins 32 octets, vérifié à l'usage pour que l'API démarre sans secret */
    public function __construct(#[\SensitiveParameter] private string $secret, Clock $clock)
    {
        $this->clock = new readonly class ($clock) implements ClockInterface {
            public function __construct(private Clock $clock) {}

            public function now(): \DateTimeImmutable
            {
                return $this->clock->now();
            }
        };
    }

    public function issue(string $subject, int $lifetimeInSeconds): string
    {
        if ($subject === '') {
            throw new \InvalidArgumentException('Le sujet du jeton est vide.');
        }

        return (new JwtFacade(clock: $this->clock))->issue(
            new Sha256(),
            $this->key(),
            static fn(Builder $builder, \DateTimeImmutable $now): Builder => $builder
                ->relatedTo($subject)
                ->expiresAt($now->modify("+{$lifetimeInSeconds} seconds")),
        )->toString();
    }

    public function isValid(#[\SensitiveParameter] string $token): bool
    {
        $key = $this->key();

        if ($token === '') {
            return false;
        }

        try {
            (new JwtFacade())->parse($token, new SignedWith(new Sha256(), $key), new StrictValidAt($this->clock));
        } catch (CannotDecodeContent|InvalidTokenStructure|UnsupportedHeaderFound|RequiredConstraintsViolated) {
            return false;
        }

        return true;
    }

    private function key(): InMemory
    {
        if ($this->secret === '') {
            throw new \LogicException('Le secret de signature des jetons n\'est pas configuré.');
        }

        return InMemory::plainText($this->secret);
    }
}
