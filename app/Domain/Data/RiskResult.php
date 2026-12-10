<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Initial risk expressed per price unit, in account currency and as a percent.
 */
final readonly class RiskResult
{
    public function __construct(
        public Decimal $riskPerUnit,
        public Decimal $riskAmount,
        public Decimal $riskPercent,
    ) {}
}
