<?php

namespace App\Domain\Data;

/**
 * Initial risk expressed per price unit, in account currency and as a percent.
 */
final readonly class RiskResult
{
    public function __construct(
        public string $riskPerUnit,
        public string $riskAmount,
        public string $riskPercent,
    ) {}
}
