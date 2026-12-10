<?php

declare(strict_types=1);

namespace App\Support\Timezone;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Translate between UTC storage and the browser-local wall clock used by forms.
 */
final readonly class LocalDateTime
{
    public function __construct(private TimezoneContext $timezoneContext) {}

    /**
     * Return the current local wall-clock time formatted for a datetime input.
     */
    public function nowForInput(): string
    {
        return CarbonImmutable::now($this->timezoneContext->get())->format('Y-m-d\TH:i');
    }

    /**
     * Parse a local wall-clock input and convert it to UTC.
     */
    public function toUtc(string $value): CarbonImmutable
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException(message: 'A date and time value is required.');
        }

        foreach (['Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat($format, $value, $this->timezoneContext->get());
            } catch (\Throwable) {
                continue;
            }

            if ($date instanceof CarbonImmutable) {
                return $date->utc();
            }
        }

        throw new InvalidArgumentException(message: sprintf('The date and time [%s] is not valid.', $value));
    }

    /**
     * Format a UTC instant for a local datetime input.
     */
    public function toInput(CarbonInterface $value): string
    {
        return CarbonImmutable::instance($value)->setTimezone($this->timezoneContext->get())->format('Y-m-d\TH:i');
    }

    /**
     * Convert a UTC instant to the browser timezone.
     */
    public function toLocal(CarbonInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value)->setTimezone($this->timezoneContext->get());
    }
}
