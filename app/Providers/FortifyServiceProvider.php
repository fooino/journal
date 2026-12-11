<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

final class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the single-user authentication experience.
     */
    public function boot(): void
    {
        Fortify::loginView(fn() => view('pages::auth.login'));

        $this->configureRateLimiting();
    }

    /**
     * Throttle login attempts by email and IP.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $throttleKey = Str::transliterate(
                Str::lower((string) $request->input(Fortify::username())) . '|' . $request->ip(),
            );

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
