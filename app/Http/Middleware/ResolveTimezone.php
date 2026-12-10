<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Timezone\TimezoneContext;
use Closure;
use Fooino\Core\Facades\Date;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the browser timezone from the X-Timezone header with a cookie fallback.
 */
final readonly class ResolveTimezone
{
    public function __construct(private TimezoneContext $timezoneContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('X-Timezone');
        $cookie = $request->cookie('journal_timezone');

        $timezone = $this->resolve(
            header: is_string($header) ? $header : '',
            cookie: is_string($cookie) ? $cookie : '',
        );

        $this->timezoneContext->set(timezone: $timezone);

        $response = $next($request);

        $response->headers->setCookie(new Cookie(
            name: 'journal_timezone',
            value: $timezone,
            expire: now()->addYear()->getTimestamp(),
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: Cookie::SAMESITE_LAX,
        ));

        return $response;
    }

    /**
     * Pick the first valid timezone from the header, cookie and config fallback.
     */
    private function resolve(string $header, string $cookie): string
    {
        $fallback = (string) config('app.display_timezone', 'UTC');

        foreach ([$header, $cookie, $fallback, 'UTC'] as $candidate) {
            if ($candidate !== '' && Date::validateTimezone(timezone: $candidate)) {
                return $candidate;
            }
        }

        return 'UTC';
    }
}
