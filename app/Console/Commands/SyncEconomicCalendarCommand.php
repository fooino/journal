<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\News\SyncEconomicEventsAction;
use Illuminate\Console\Command;
use Throwable;

final class SyncEconomicCalendarCommand extends Command
{
    protected $signature = 'news:sync {--force : Ignore the 30-minute cache window}';

    protected $description = 'Fetch high-impact economic events from the configured calendar driver';

    /**
     * Execute the console command.
     */
    public function handle(SyncEconomicEventsAction $syncEconomicEvents): int
    {
        try {
            $count = $syncEconomicEvents->execute(force: (bool) $this->option('force'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($count === 0 ? 'Economic calendar is already fresh.' : sprintf('%d high-impact events synced.', $count));

        return self::SUCCESS;
    }
}
