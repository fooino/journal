<?php

declare(strict_types=1);

namespace App\Services\Trades;

use App\Domain\Data\TimelineEvent;
use App\Domain\ValueObjects\Decimal;
use App\Enums\TradeStatus;
use App\Models\Trade;

final readonly class TradeTimeline
{
    /**
     * Build the chronological story of a trade from its plan, adjustments and exits.
     *
     * @return list<TimelineEvent>
     */
    public function build(Trade $trade): array
    {
        $events = [];

        if ($trade->opened_at !== null) {
            $events[] = new TimelineEvent(
                type: 'entry',
                title: 'Position opened',
                occurredAt: $trade->opened_at,
                detail: sprintf('%s · %s', $trade->direction->label(), $trade->order_type->label()),
                price: $trade->entry_price->value(),
                lots: $trade->lot_size->value(),
            );
        }

        foreach ($trade->adjustments as $adjustment) {
            $events[] = new TimelineEvent(
                type: $adjustment->type->value,
                title: $adjustment->type->label(),
                occurredAt: $adjustment->occurred_at,
                detail: $adjustment->from_price === null
                    ? null
                    : $adjustment->from_price->formatTrimmed(precision: 6) . ' → ' . $adjustment->to_price->formatTrimmed(precision: 6),
                price: $adjustment->to_price->value(),
                note: $adjustment->note,
            );
        }

        if ($trade->became_risk_free_at !== null) {
            $events[] = new TimelineEvent(
                type: 'risk_free',
                title: 'Position became risk-free',
                occurredAt: $trade->became_risk_free_at,
                detail: 'Stop crossed the entry price',
                marker: true,
            );
        }

        $cumulativeLots = Decimal::zero();

        foreach ($trade->exits as $exit) {
            $cumulativeLots = $cumulativeLots->add($exit->lot_size);
            $isFullExit = $cumulativeLots->greaterThanOrEqual($trade->lot_size);

            $events[] = new TimelineEvent(
                type: 'exit',
                title: $isFullExit ? 'Position closed' : 'Partial exit',
                occurredAt: $exit->exited_at,
                detail: sprintf('%s lots%s', $exit->lot_size->formatTrimmed(precision: 4), $isFullExit ? '' : ' · partial'),
                price: $exit->price->value(),
                lots: $exit->lot_size->value(),
                note: $exit->note,
                marker: $isFullExit,
            );
        }

        if ($trade->closed_at !== null && $trade->status->isUnfilled()) {
            $events[] = new TimelineEvent(
                type: 'order_closed',
                title: $trade->status === TradeStatus::Cancelled ? 'Order canceled' : 'Order not filled',
                occurredAt: $trade->closed_at,
                marker: true,
            );
        }

        usort(
            array: $events,
            callback: static fn(TimelineEvent $left, TimelineEvent $right): int => $left->occurredAt <=> $right->occurredAt,
        );

        return $events;
    }

    /**
     * Calculate a human-readable hold duration.
     */
    public function holdDuration(Trade $trade): ?string
    {
        if ($trade->opened_at === null || $trade->closed_at === null) {
            return null;
        }

        $seconds = (int) $trade->opened_at->diffInSeconds($trade->closed_at, true);

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return sprintf('%dd %dh', $days, $hours);
        }

        if ($hours > 0) {
            return sprintf('%dh %dm', $hours, $minutes);
        }

        return sprintf('%dm', max(1, $minutes));
    }
}
