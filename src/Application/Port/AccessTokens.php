<?php

declare(strict_types=1);

namespace Obsoradar\Application\Port;

interface AccessTokens
{
    /** Émet un jeton signé, valable à partir de maintenant. */
    public function issue(string $subject, int $lifetimeInSeconds): string;

    /** Faux si le jeton est illisible, falsifié ou expiré. */
    public function isValid(#[\SensitiveParameter] string $token): bool;
}
