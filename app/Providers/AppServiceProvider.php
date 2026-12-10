<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(
            abstract: TimezoneContext::class,
            concrete: static fn (): TimezoneContext => new TimezoneContext,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for a predictable local application.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            $this->shouldProhibitDestructiveCommands(),
        );

        Model::shouldBeStrict(! app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Protect the real Taursa database (legacy MySQL name `journal`) from migrate:fresh and db:wipe.
     */
    private function shouldProhibitDestructiveCommands(): bool
    {
        if (app()->isProduction()) {
            return true;
        }

        if (app()->runningUnitTests()) {
            return false;
        }

        $connection = (string) config('database.default');
        $database = config("database.connections.{$connection}.database");

        return $connection === 'mysql' && $database === 'journal';
    }
}
