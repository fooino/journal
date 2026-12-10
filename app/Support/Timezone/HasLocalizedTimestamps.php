<?php

declare(strict_types=1);

namespace App\Support\Timezone;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Fooino\Core\Facades\Date;

/**
 * Provide model accessors for browser-local and calendar-aware timestamps.
 */
trait HasLocalizedTimestamps
{
    /**
     * Convert a UTC timestamp to the browser timezone, calendar-aware.
     *
     * The Fooino date facade uses the Jalali calendar for official Iranian
     * timezones and Gregorian elsewhere.
     */
    protected function toCalendarLocal(?DateTimeInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $utc = $this->asCarbon(value: $value)->utc();

        return Date::convert(
            date: $utc->format('Y-m-d H:i:s'),
            format: 'Y-m-d H:i:s',
            from: 'UTC',
            to: app(TimezoneContext::class)->get(),
            fallback: '—',
        );
    }

    /**
     * Convert a UTC timestamp to a Gregorian wall clock in the browser timezone.
     */
    protected function toLocalTime(?DateTimeInterface $value, string $format = 'Y-m-d H:i:s'): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->asCarbon(value: $value)
            ->setTimezone(app(TimezoneContext::class)->get())
            ->format($format);
    }

    /**
     * Convert a UTC timestamp to an ISO 8601 UTC string for data attributes.
     */
    protected function toUtcIso(?DateTimeInterface $value): ?string
    {
        return $value === null ? null : $this->asCarbon(value: $value)->utc()->toIso8601String();
    }

    /**
     * Normalize a date value to an immutable Carbon instance.
     */
    private function asCarbon(DateTimeInterface $value): CarbonImmutable
    {
        return $value instanceof CarbonInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::createFromInterface($value);
    }
}
