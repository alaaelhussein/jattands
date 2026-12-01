<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Erreur métier ou d'accès, convertie en réponse HTTP (JSON pour l'API, page pour le site).
 */
final class HttpException extends \RuntimeException
{
    /** @param array<string, string> $errors erreurs par champ (422) */
    public function __construct(int $status, string $message, public readonly array $errors = [])
    {
        parent::__construct($message, $status);
    }

    public function status(): int
    {
        return $this->getCode();
    }
}
