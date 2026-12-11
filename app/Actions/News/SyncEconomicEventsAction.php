<?php

declare(strict_types=1);

namespace App\Actions\News;

use App\Models\EconomicEvent;
use App\Services\News\EconomicCalendarManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Throwable;

final readonly class SyncEconomicEventsAction
{
    public function __construct(private EconomicCalendarManager $calendarManager) {}

    /**
     * Fetch and upsert high-impact events, at most once per configured TTL.
     */
    public function execute(bool $force = false): int
    {
        $ttlMinutes = max(1, (int) config('news.sync_ttl_minutes', 30));
        $lastSync = Cache::get('economic-calendar:last-sync');

        if (!$force && is_string($lastSync)) {
            try {
                if (CarbonImmutable::parse($lastSync)->greaterThan(now()->subMinutes($ttlMinutes))) {
                    return 0;
                }
            } catch (Throwable) {
                Cache::forget(key: 'economic-calendar:last-sync');
            }
        }

        $lock = Cache::lock(name: 'economic-calendar:sync', seconds: 60);

        if (!$lock->get()) {
            return 0;
        }

        try {
            $from = CarbonImmutable::now()->subDays(7)->startOfDay();
            $to = CarbonImmutable::now()->addDays(7)->endOfDay();
            $events = $this->calendarManager->fetch(from: $from, to: $to);

            foreach ($events as $event) {
                EconomicEvent::query()->updateOrCreate(
                    attributes: [
                        'source'      => $event->source,
                        'external_id' => $event->externalId,
                    ],
                    values: [
                        'title'        => $event->title,
                        'currency'     => $event->currency,
                        'impact'       => 'high',
                        'scheduled_at' => $event->scheduledAt,
                        'actual'       => $event->actual,
                        'forecast'     => $event->forecast,
                        'previous'     => $event->previous,
                        'unit'         => $event->unit,
                        'raw'          => $event->raw,
                    ],
                );
            }

            Cache::put(
                key: 'economic-calendar:last-sync',
                value: CarbonImmutable::now()->toIso8601String(),
                ttl: now()->addDays(2),
            );

            return count($events);
        } finally {
            $lock->release();
        }
    }

    /**
     * Return when the calendar was last refreshed.
     */
    public function lastSyncedAt(): ?CarbonImmutable
    {
        $value = Cache::get('economic-calendar:last-sync');

        if (!is_string($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
