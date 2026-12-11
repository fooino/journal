<?php

namespace App\Domain\Contracts;

use App\Domain\Data\RiskInput;
use App\Domain\Data\RiskResult;

interface RiskCalculator
{
    /**
     * Calculate the initial risk of a position from its plan and account balance.
     */
    public function calculate(RiskInput $input): RiskResult;
}
