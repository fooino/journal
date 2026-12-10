<?php

declare(strict_types=1);

namespace App\Domain\Data;

use App\Domain\ValueObjects\Decimal;

/**
 * Exit efficiency summary for trades where MFE was recorded.
 */
final readonly class ExitEfficiencyReport
{
    /**
     * @param  list<ExitEfficiencyPoint>  $points
     */
    public function __construct(
        public array $points,
        public int $total,
        public int $earlyExits,
        public ?Decimal $averageCapturePercent,
        public ?Decimal $totalLeftR,
    ) {}

    /**
     * Whether any trade has usable MFE data.
     */
    public function hasData(): bool
    {
        return $this->points !== [];
    }
}
