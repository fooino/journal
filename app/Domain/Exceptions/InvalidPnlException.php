<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class InvalidPnlException extends DomainException
{
    /**
     * Create an exception for an unusable profit and loss input.
     */
    public static function field(string $field, string $reason): self
    {
        return new self(message: sprintf('Invalid P&L input [%s]: %s', $field, $reason));
    }
}
