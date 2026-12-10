<?php

declare(strict_types=1);

namespace App\Support\Timezone;

use Fooino\Core\Facades\Date;
use InvalidArgumentException;

/**
 * Request-scoped timezone supplied by the browser, never persisted to MySQL.
 */
final class TimezoneContext
{
    private ?string $timezone = null;

    /**
     * Set the validated timezone for the current request.
     */
    public function set(string $timezone): void
    {
        if (! Date::validateTimezone(timezone: $timezone)) {
            throw new InvalidArgumentException(message: sprintf('The timezone [%s] is not valid.', $timezone));
        }

        $this->timezone = $timezone;
    }

    /**
     * Return the browser timezone or the configured fallback.
     */
    public function get(): string
    {
        if ($this->timezone !== null) {
            return $this->timezone;
        }

        $fallback = (string) config('app.display_timezone', 'UTC');

        return Date::validateTimezone(timezone: $fallback) ? $fallback : 'UTC';
    }
}
