<?php

declare(strict_types=1);

namespace App\Services\News;

use App\Domain\Contracts\EconomicCalendarProvider;
use App\Domain\Data\EconomicEventData;
use App\Domain\Exceptions\EconomicCalendarUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

final readonly class FinnhubEconomicCalendarProvider implements EconomicCalendarProvider
{
    /**
     * Fetch high-impact events from Finnhub's economic calendar API.
     */
    public function fetch(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $key = (string) config('news.drivers.finnhub.key');

        if ($key === '') {
            throw new EconomicCalendarUnavailableException(message: 'FINNHUB_API_KEY is not configured.');
        }

        try {
            $response = Http::timeout(20)
                ->withToken($key)
                ->acceptJson()
                ->get((string) config('news.drivers.finnhub.base_url') . '/calendar/economic', [
                    'from' => $from->toDateString(),
                    'to'   => $to->toDateString(),
                ]);
        } catch (ConnectionException $exception) {
            throw new EconomicCalendarUnavailableException(message: 'Finnhub could not be reached.', previous: $exception);
        }

        if ($response->status() === 403) {
            throw new EconomicCalendarUnavailableException(message: 'Your Finnhub key does not have economic-calendar access. Use the forexfactory driver or upgrade the Finnhub plan.');
        }

        if (!$response->successful()) {
            throw new EconomicCalendarUnavailableException(message: 'Finnhub returned an error while fetching the calendar.');
        }

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new EconomicCalendarUnavailableException(message: 'Finnhub returned an unexpected payload.');
        }

        $rows = $payload['economicCalendar'] ?? [];
        $events = [];

        if (!is_array($rows)) {
            return [];
        }

        foreach ($rows as $row) {
            if (!is_array($row) || strtolower((string) ($row['impact'] ?? '')) !== 'high') {
                continue;
            }

            try {
                $time = $row['time'] ?? null;
                $scheduledAt = is_numeric($time)
                    ? CarbonImmutable::createFromTimestampUTC((int) $time)
                    : CarbonImmutable::parse((string) $time)->utc();
            } catch (Throwable) {
                continue;
            }

            if ($scheduledAt->lessThan($from) || $scheduledAt->greaterThan($to)) {
                continue;
            }

            $title = trim((string) ($row['event'] ?? $row['title'] ?? ''));
            $currency = strtoupper(trim((string) ($row['country'] ?? $row['currency'] ?? '')));

            if ($title === '' || $currency === '') {
                continue;
            }

            $events[] = new EconomicEventData(
                source: 'finnhub',
                externalId: sha1($scheduledAt->format('Y-m-d H:i:s') . '|' . $currency . '|' . $title),
                title: $title,
                currency: $currency,
                scheduledAt: $scheduledAt,
                actual: $this->stringValue($row['actual'] ?? null),
                forecast: $this->stringValue($row['estimate'] ?? $row['forecast'] ?? null),
                previous: $this->stringValue($row['prev'] ?? $row['previous'] ?? null),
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
