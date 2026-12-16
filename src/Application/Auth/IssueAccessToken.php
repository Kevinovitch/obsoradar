<?php

declare(strict_types=1);

namespace Obsoradar\Application\Auth;

use Obsoradar\Application\Port\AccessTokens;

/** Échange les identifiants du compte de démo contre un jeton d'accès. */
final readonly class IssueAccessToken
{
    public const int LIFETIME_IN_SECONDS = 3600;

    public function __construct(
        private string $accountEmail,
        #[\SensitiveParameter]
        private string $accountPasswordHash,
        private AccessTokens $tokens,
    ) {}

    /** @throws InvalidCredentials */
    public function __invoke(string $email, #[\SensitiveParameter] string $password): string
    {
        if ($this->accountEmail === '' || $this->accountPasswordHash === '') {
            throw new \LogicException('Le compte de démo n\'est pas configuré.');
        }

        // Le hash est vérifié même si l'e-mail est faux : le temps de réponse ne révèle rien.
        $passwordMatches = password_verify($password, $this->accountPasswordHash);

        if (!$passwordMatches || $email !== $this->accountEmail) {
            throw new InvalidCredentials();
        }

        return $this->tokens->issue($this->accountEmail, self::LIFETIME_IN_SECONDS);
    }
}
