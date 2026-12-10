<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidTradePlanException extends DomainException
{
    private function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct(message: $message);
    }

    /**
     * Create an exception tied to a form field.
     */
    public static function field(string $field, string $message): self
    {
        return new self(field: $field, message: $message);
    }
}
