<?php

namespace App\Domain\Data;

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
        public string|null $averageCapturePercent,
        public string|null $totalLeftR,
    ) {}

    /**
     * Whether any trade has usable MFE data.
     */
    public function hasData(): bool
    {
        return $this->points !== [];
    }
}
