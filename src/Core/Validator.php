<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Collecte les erreurs de validation par champ puis lève une 422.
 */
final class Validator
{
    private array $errors = [];

    public function add(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function check(bool $condition, string $field, string $message): self
    {
        if (!$condition) {
            $this->add($field, $message);
        }
        return $this;
    }

    public function required(string $field, string $value, string $message): self
    {
        return $this->check($value !== '', $field, $message);
    }

    public function maxLength(string $field, string $value, int $max): self
    {
        return $this->check(mb_strlen($value) <= $max, $field, "$max caractères au maximum.");
    }

    public function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function throwIfFails(string $message = 'Quelques champs sont à corriger.'): void
    {
        if ($this->errors !== []) {
            throw new HttpException(422, $message, $this->errors);
        }
    }
}
