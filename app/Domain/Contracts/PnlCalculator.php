<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use App\Domain\Data\PnlInput;
use App\Domain\Data\PnlResult;

interface PnlCalculator
{
    /**
     * Calculate gross and net profit from the exits of a position.
     */
    public function calculate(PnlInput $input): PnlResult;
}
