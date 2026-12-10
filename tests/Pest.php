<?php

declare(strict_types=1);

use App\Domain\ValueObjects\Decimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

pest()->use(RefreshDatabase::class)->in('Feature');

/**
 * Return the domain Decimal instance for a test fixture value.
 */
function decimalFor(string|int $value): Decimal
{
    return Decimal::from(value: $value);
}
