<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Contracts\PnlCalculator;
use App\Domain\Contracts\RiskCalculator;
use App\Domain\Contracts\StatementParser;
use App\Domain\Services\DefaultPnlCalculator;
use App\Domain\Services\DefaultRiskCalculator;
use App\Domain\Services\ExcursionCalculator;
use App\Domain\Services\PlannedRewardRiskCalculator;
use App\Domain\Services\RMultipleCalculator;
use App\Domain\Services\TradeResultCalculator;
use App\Services\Imports\Mt5\Mt5HtmlStatementParser;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    /**
     * Register the domain contracts with their concrete implementations.
     */
    public function register(): void
    {
        $this->app->singleton(abstract: RiskCalculator::class, concrete: DefaultRiskCalculator::class);
        $this->app->singleton(abstract: PnlCalculator::class, concrete: DefaultPnlCalculator::class);
        $this->app->singleton(abstract: RMultipleCalculator::class, concrete: RMultipleCalculator::class);
        $this->app->singleton(abstract: ExcursionCalculator::class, concrete: ExcursionCalculator::class);
        $this->app->singleton(abstract: PlannedRewardRiskCalculator::class, concrete: PlannedRewardRiskCalculator::class);
        $this->app->singleton(abstract: TradeResultCalculator::class, concrete: TradeResultCalculator::class);
        $this->app->singleton(abstract: StatementParser::class, concrete: Mt5HtmlStatementParser::class);
    }
}
