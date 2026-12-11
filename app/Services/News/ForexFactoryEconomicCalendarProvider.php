<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Domain\Contracts\EconomicCalendarProvider;
use App\Domain\Data\EconomicEventData;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

final readonly class ForexFactoryEconomicCalendarProvider implements EconomicCalendarProvider
{
    /**
     * Fetch the free Forex Factory weekly JSON feed.
     */
    public function fetch(CarbonImmutable $from, CarbonImmutable $to): array
    {
        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->get((string) config('news.drivers.forexfactory.url'))
                ->throw();
        } catch (Throwable $exception) {
            throw new EconomicCalendarUnavailableException(
                message: 'The free Forex Factory calendar feed is unavailable right now.',
                previous: $exception,
            );
        }

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new EconomicCalendarUnavailableException(message: 'The economic calendar feed returned an unexpected payload.');
        }

        $events = [];

        foreach ($payload as $row) {
            if (!is_array($row) || strtolower((string) ($row['impact'] ?? '')) !== 'high') {
                continue;
            }

            try {
                $scheduledAt = CarbonImmutable::parse((string) ($row['date'] ?? ''))->utc();
            } catch (Throwable) {
                continue;
            }

            if ($scheduledAt->lessThan($from) || $scheduledAt->greaterThan($to)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $currency = strtoupper(trim((string) ($row['country'] ?? '')));

            if ($title === '' || $currency === '') {
                continue;
            }

            $events[] = new EconomicEventData(
                source: 'forexfactory',
                externalId: sha1($scheduledAt->format('Y-m-d H:i:s') . '|' . $currency . '|' . $title),
                title: $title,
                currency: $currency,
                scheduledAt: $scheduledAt,
                actual: $this->stringValue($row['actual'] ?? null),
                forecast: $this->stringValue($row['forecast'] ?? null),
                previous: $this->stringValue($row['previous'] ?? null),
                unit: $this->stringValue($row['unit'] ?? null),
                raw: $row,
            );
        }

        return $events;
    }

    private function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
