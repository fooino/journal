<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidTradeException extends DomainException
{
    /**
     * Create an exception tied to a form field or trade action.
     */
    public static function field(string $field, string $message): self
    {
        return new self(message: sprintf('%s (%s)', $message, $field));
    }
}
