<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

/**
 * Base exception for violations of trading journal domain rules.
 */
class DomainException extends RuntimeException {}
