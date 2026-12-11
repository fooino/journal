<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\TradeClosed;
use App\Listeners\RecalculateAccountBalanceListener;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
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
            concrete: static fn(): TimezoneContext => new TimezoneContext,
        );

        $this->app->scoped(
            abstract: SelectedAccount::class,
            concrete: static fn(): SelectedAccount => new SelectedAccount,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Event::listen(TradeClosed::class, RecalculateAccountBalanceListener::class);
    }

    /**
     * Configure default behaviors for a predictable local application.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(!app()->isProduction());

        Password::defaults(fn(): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
