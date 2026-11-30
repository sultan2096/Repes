<?php

namespace App\Services\Ai;

use DomainException;

class NullProvider implements AiProvider
{
    public function complete(string $prompt, array $context = []): string
    {
        throw new DomainException('Aucun fournisseur IA n’est configuré.');
    }
}
