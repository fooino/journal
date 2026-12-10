<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value can not be represented as a precise decimal number.
 */
final class InvalidDecimalException extends InvalidArgumentException {}
