<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidRiskException extends DomainException
{
    /**
     * Create an exception for an unusable risk input field.
     */
    public static function field(string $field, string $reason): self
    {
        return new self(message: sprintf('Invalid risk input [%s]: %s', $field, $reason));
    }
}
